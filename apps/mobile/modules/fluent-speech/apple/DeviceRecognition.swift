import AVFoundation
@preconcurrency import Speech

enum DeviceRecognition {
    static let locale = Locale(identifier: "en-US")

    @available(iOS 26, macOS 26, *)
    static func module() async -> SpeechTranscriber? {
        guard SpeechTranscriber.isAvailable,
              let language = await SpeechTranscriber.supportedLocale(equivalentTo: locale) else { return nil }
        return SpeechTranscriber(locale: language, transcriptionOptions: [], reportingOptions: [],
                                 attributeOptions: [.audioTimeRange, .transcriptionConfidence])
    }

    static func capability() async -> [String: String] {
        var model = "unsupported"
        if #available(iOS 26, macOS 26, *), let transcriber = await module() {
            switch await AssetInventory.status(forModules: [transcriber]) {
            case .installed: return ["engine": "apple-analyzer", "model": "installed"]
            case .supported: model = "downloadable"
            case .downloading: model = "downloading"
            default: break
            }
        }
        if let legacy = SFSpeechRecognizer(locale: locale), legacy.supportsOnDeviceRecognition && legacy.isAvailable {
            return ["engine": "apple-legacy", "model": model]
        }
        return ["engine": "unavailable", "model": model]
    }

    static func install() async throws {
        guard #available(iOS 26, macOS 26, *), let transcriber = await module() else { throw LocalSpeechError.unavailable }
        if let request = try await AssetInventory.assetInstallationRequest(supporting: [transcriber]) {
            try await request.downloadAndInstall()
        }
        guard await AssetInventory.status(forModules: [transcriber]) == .installed else { throw LocalSpeechError.unavailable }
    }

    static func analyze(file: URL) async throws -> SpeechObservation {
        let measures = try SpeechMeasures(file: file)
        if measures.energy.allSatisfy({ $0 < -80 }) {
            return measures.observe(text: "", pieces: [], engine: "unavailable")
        }
        do { return try await recognize(file: file, measures: measures) }
        catch {
            try Task.checkCancellation()
            // Preserve replay and acoustic review when a local model cannot decode this take.
            return measures.observe(text: "", pieces: [], engine: "unavailable")
        }
    }

    private static func recognize(file: URL, measures: SpeechMeasures) async throws -> SpeechObservation {
        let caps = await capability()
        if #available(iOS 26, macOS 26, *), caps["engine"] == "apple-analyzer", let transcriber = await module() {
            let analyzer = SpeechAnalyzer(modules: [transcriber])
            let source = try AVAudioFile(forReading: file)
            return try await withTaskCancellationHandler {
                try await analyzer.start(inputAudioFile: source, finishAfterFile: true)
                var pieces: [SpeechPiece] = [], lines: [String] = []
                for try await result in transcriber.results {
                    try Task.checkCancellation()
                    lines.append(String(result.text.characters))
                    for run in result.text.runs {
                        guard let time = run.audioTimeRange else { continue }
                        let text = String(result.text[run.range].characters).trimmingCharacters(in: .whitespacesAndNewlines)
                        guard !text.isEmpty else { continue }
                        pieces.append(SpeechPiece(text: text, start: max(0, time.start.seconds),
                            end: min(measures.duration, time.end.seconds), confidence: run.transcriptionConfidence))
                    }
                }
                return measures.observe(text: lines.joined(separator: " ").trimmingCharacters(in: .whitespacesAndNewlines),
                                        pieces: pieces, engine: "apple-analyzer")
            } onCancel: { Task { await analyzer.cancelAndFinishNow() } }
        }
        guard caps["engine"] == "apple-legacy", let recognizer = SFSpeechRecognizer(locale: locale),
              recognizer.supportsOnDeviceRecognition else {
            return measures.observe(text: "", pieces: [], engine: "unavailable")
        }
        let status = await withCheckedContinuation { continuation in
            SFSpeechRecognizer.requestAuthorization { continuation.resume(returning: $0) }
        }
        guard status == .authorized else { throw LocalSpeechError.permission }
        let request = SFSpeechURLRecognitionRequest(url: file)
        request.requiresOnDeviceRecognition = true
        request.shouldReportPartialResults = false
        let session = LegacyRecognition()
        let result = try await withTaskCancellationHandler {
            try await session.run(recognizer, request: request)
        } onCancel: { session.cancel() }
        let pieces = result.segments.map {
            SpeechPiece(text: $0.substring, start: $0.timestamp, end: min(measures.duration, $0.timestamp + $0.duration),
                        confidence: $0.confidence > 0 ? Double($0.confidence) : nil)
        }
        return measures.observe(text: result.formattedString, pieces: pieces, engine: "apple-legacy")
    }
}

// Serialize delegate completion, timeout and cancellation. Resolve the continuation exactly once.
private final class LegacyRecognition: @unchecked Sendable {
    private let queue = DispatchQueue(label: "FluentEra.localRecognition")
    private var task: SFSpeechRecognitionTask?
    private var continuation: CheckedContinuation<SFTranscription, Error>?
    private var cancelled = false

    func run(_ recognizer: SFSpeechRecognizer, request: SFSpeechURLRecognitionRequest) async throws -> SFTranscription {
        try await withCheckedThrowingContinuation { continuation in
            queue.async { [self] in
                guard !self.cancelled else { continuation.resume(throwing: CancellationError()); return }
                self.continuation = continuation
                self.task = recognizer.recognitionTask(with: request) { result, error in
                    if let result, result.isFinal { self.finish(.success(result.bestTranscription)) }
                    else if error != nil { self.finish(.failure(LocalSpeechError.unavailable)) }
                }
                self.queue.asyncAfter(deadline: .now() + 45) { [weak self] in self?.cancel() }
            }
        }
    }
    private func finish(_ result: Result<SFTranscription, Error>) {
        queue.async {
            guard let continuation = self.continuation else { return }
            self.continuation = nil
            self.task = nil
            continuation.resume(with: result)
        }
    }
    func cancel() {
        queue.async {
            self.cancelled = true
            self.task?.cancel()
            self.finish(.failure(LocalSpeechError.interrupted))
        }
    }
}
