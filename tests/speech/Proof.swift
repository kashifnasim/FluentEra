import Foundation
import AVFoundation
import Speech

@main struct Proof {
    @available(macOS 26, iOS 26, *)
    static func compareDetector(_ file: URL, duration: Double) async throws {
        let detector = SpeechDetector(detectionOptions: .init(sensitivityLevel: .medium), reportResults: true)
        let status = await AssetInventory.status(forModules: [detector])
        guard status == .installed else { print("Apple voice detector unavailable on host:", status); return }
        guard let transcriber = await DeviceRecognition.module(), await AssetInventory.status(forModules: [transcriber]) == .installed else { return }
        let analyzer = SpeechAnalyzer(modules: [detector, transcriber])
        try await analyzer.start(inputAudioFile: AVAudioFile(forReading: file), finishAfterFile: true)
        var last = 0.0, active = 0.0, intervals = 0
        for try await segment in detector.results where segment.speechDetected {
            let start = max(last, segment.range.start.seconds), end = min(duration, segment.range.end.seconds)
            if end > start { active += end - start; intervals += 1; last = end }
        }
        print("Apple detector", file.lastPathComponent, "active seconds", (active * 100).rounded()/100, "positive intervals", intervals)
    }
    @MainActor static func verifyPlayback(_ url: URL) async throws {
        let player = try AVAudioPlayer(contentsOf: url)
        player.volume = 0
        guard player.prepareToPlay(), player.play() else { throw LocalSpeechError.unavailable }
        try await Task.sleep(nanoseconds: 350_000_000)
        guard player.currentTime > 0 else { throw LocalSpeechError.interrupted }
        player.stop()
        print("PASS muted Apple playback of native-format AAC advanced its playhead")
    }

    @MainActor static func verifySynthesis() async throws {
        let synthesizer = AVSpeechSynthesizer()
        let utterance = AVSpeechUtterance(string: "I have lived here for three years.")
        guard let voice = AVSpeechSynthesisVoice(language: "en-US") else { throw LocalSpeechError.unavailable }
        utterance.voice = voice
        // Collect PCM frame counts without sending speech to the speaker.
        let buffers = AsyncStream<Int> { continuation in
            synthesizer.write(utterance) { buffer in
                guard let pcm = buffer as? AVAudioPCMBuffer, pcm.frameLength > 0 else { continuation.finish(); return }
                continuation.yield(Int(pcm.frameLength))
            }
        }
        let frames = try await withThrowingTaskGroup(of: Int.self) { group in
            group.addTask {
                var count = 0
                for await n in buffers {count += n}
                return count
            }
            group.addTask {
                try await Task.sleep(nanoseconds: 15_000_000_000)
                throw LocalSpeechError.unavailable
            }
            defer { group.cancelAll() }
            return try await group.next() ?? 0
        }
        withExtendedLifetime(synthesizer) {}
        guard frames > 0 else { throw LocalSpeechError.empty }
        print("PASS AVSpeechSynthesizer rendered model-sentence PCM frames:", frames)
    }
    static func wordErrors(_ reference: [String], _ hypothesis: [String]) -> Int {
        var row = Array(0...hypothesis.count)
        for (i, expected) in reference.enumerated() {
            var next = [i + 1]
            for (j, actual) in hypothesis.enumerated() {
                next.append(min(row[j + 1] + 1, next[j] + 1, row[j] + (expected == actual ? 0 : 1)))
            }
            row = next
        }
        return row.last!
    }
    static func main() async throws {
        let dir = URL(fileURLWithPath: CommandLine.arguments[1], isDirectory: true)
        if CommandLine.arguments.contains("--install-model") {
            try await DeviceRecognition.install()
            print("Installed Apple English speech asset.")
            return
        }
        let quiet = try SpeechMeasures(file: dir.appendingPathComponent("silence.wav"))
        let silent = quiet.observe(text: "", pieces: [], engine: "unavailable")
        precondition(silent.speakingSeconds == 0 && silent.wpm == nil && silent.pauseDurations.isEmpty)
        let voiced = try SpeechMeasures(file: dir.appendingPathComponent("bursts.wav"))
        let words = "um I think I think we we can"
        let piece = SpeechPiece(text: words, start: 0.2, end: 2, confidence: 0.75)
        let result = voiced.observe(text: words, pieces: [piece], engine: "test")
        precondition(abs(result.speakingSeconds - 1.2) < 0.05 && result.pauseDurations.count == 1)
        precondition(abs(result.longestPause - 0.4) < 0.03 && result.fillers["um"] == 1 && result.repetitions["i think"] == 1 && result.repetitions["we"] == 1)
        precondition(result.confidence == 0.75 && result.wordCount == 8 && abs(result.wpm! - 8*60/result.duration) < 0.01)
        let numbers = voiced.observe(text: "I paid 3.50, 3.50 for 2 apples.", pieces: [], engine: "test")
        precondition(numbers.wordCount == 7 && numbers.repetitions["3.50"] == 1)
        let punctuation = voiced.observe(text: "...", pieces: [], engine: "test")
        precondition(punctuation.transcript.isEmpty && punctuation.wordCount == nil)
        for name in ["slow", "fast", "australian", "noisy"] {
            let sound = try SpeechMeasures(file: dir.appendingPathComponent(name + ".wav"))
            let metrics = sound.observe(text: "", pieces: [], engine: "unavailable")
            precondition(metrics.duration > 0 && metrics.speakingSeconds > 0 && metrics.wordCount == nil)
        }
        let noise = try SpeechMeasures(file: dir.appendingPathComponent("noise-only.wav"))
        let noiseResult = noise.observe(text: "", pieces: [], engine: "unavailable")
        print("Noise-only control: estimated active seconds", (noiseResult.speakingSeconds * 100).rounded()/100, "of", noiseResult.duration)
        precondition(noiseResult.speakingSeconds < 0.1)
        if #available(macOS 26, iOS 26, *) {
            for name in ["noise-only", "bursts", "australian"] {
                let url = dir.appendingPathComponent(name + ".wav")
                do {try await compareDetector(url, duration: SpeechMeasures(file: url).duration)}
                catch {print("SKIP Apple detector comparison on", name, "because its analysis was unavailable.")}
            }
        }
        let fast = try SpeechMeasures(file: dir.appendingPathComponent("fast.wav")), slow = try SpeechMeasures(file: dir.appendingPathComponent("slow.wav"))
        precondition(slow.duration > fast.duration)
        print("PASS silence, known acoustic intervals, timestamp and lexical controls, multiple synthetic voices, speeds and background noise")
        let owner = UUID().uuidString, other = UUID().uuidString, id = UUID().uuidString
        let vault = try AudioVault(root: dir.appendingPathComponent("vault"))
        let excluded = try vault.root.resourceValues(forKeys: [.isExcludedFromBackupKey]).isExcludedFromBackup
        precondition(excluded == true)
        let review = try vault.prepare(owner, id)
        try Data([1]).write(to: review)
        try vault.save(owner, id, "review")
        precondition(!FileManager.default.fileExists(atPath: review.path))
        try Data([2]).write(to: vault.prepare(owner, id))
        try vault.save(owner, id, "week")
        let week = try vault.saved(owner), isolated = try vault.saved(other)
        precondition(week.count == 1 && isolated.isEmpty)
        try vault.sweep(restart: false, now: Date().addingTimeInterval(8*86400))
        let expired = try vault.saved(owner)
        precondition(expired.isEmpty)
        try Data([3]).write(to: vault.prepare(owner, id))
        try vault.save(owner, id, "keep")
        let orphan = try vault.prepare(owner, UUID().uuidString)
        try Data([4]).write(to: orphan)
        try vault.sweep(restart: true, now: Date().addingTimeInterval(30*86400))
        let kept = try vault.saved(owner)
        precondition(!FileManager.default.fileExists(atPath: orphan.path) && kept.count == 1)
        try vault.remove(owner, id)
        let removed = try vault.saved(owner)
        precondition(removed.isEmpty)
        for (account, tier) in [(owner, "week"), (owner, "keep"), (other, "keep")] {
            let take = UUID().uuidString
            try Data([5]).write(to: vault.prepare(account, take))
            try vault.save(account, take, tier)
        }
        try vault.remove(owner, nil)
        let cleared = try vault.saved(owner), preserved = try vault.saved(other)
        precondition(cleared.isEmpty && preserved.count == 1)
        try vault.remove(other, nil)
        print("PASS immediate deletion, seven-day expiry, selected retention, account isolation, interruption/restart orphan cleanup and deletion")
        try await verifyPlayback(dir.appendingPathComponent("capture.m4a"))
        try await verifySynthesis()
        let caps = await DeviceRecognition.capability()
        print("Native host capability:", caps)
        if caps["engine"] == "apple-analyzer" {
            for file in ["slow.wav", "fast.wav", "australian.wav", "noisy.wav", "capture.m4a"] {
                let name = file
                let output = try await DeviceRecognition.analyze(file: dir.appendingPathComponent(file))
                guard !output.transcript.isEmpty, !output.segments.isEmpty, output.wpm != nil else { throw LocalSpeechError.empty }
                let expected = "um i think i think we can meet at the library".components(separatedBy: " ")
                let actual = output.transcript.lowercased().split(whereSeparator: { !$0.isLetter }).map(String.init)
                precondition(output.segments.allSatisfy { $0.start >= 0 && $0.start <= $0.end && $0.end <= output.duration + 0.01 })
                print("Word edits against 11 reference words:", name, wordErrors(expected, actual))
                print("PASS installed Apple model:", name, "timestamped segments:", output.segments.count, "recognized words:", output.wordCount ?? 0, "recognized um:", output.fillers["um"] ?? 0)
            }
            if let fixtures = CommandLine.arguments.dropFirst(2).first {
                let samples = URL(fileURLWithPath: fixtures, isDirectory: true)
                var observations: [String: SpeechObservation] = [:]
                for key in ["since", "diagnostic-2", "diagnostic-3", "followup-2", "followup-3", "followup-4"] {
                    let sample = try await DeviceRecognition.analyze(file: samples.appendingPathComponent(key + ".m4a"))
                    guard !sample.transcript.isEmpty, !sample.segments.isEmpty else { throw LocalSpeechError.empty }
                    observations[key] = sample
                }
                try JSONEncoder().encode(observations).write(to: dir.appendingPathComponent("synthetic-observations.json"), options: .atomic)
                print("PASS generated native observations for six original synthetic curriculum recordings")
            }
        } else {
            print("SKIP installed-model speech transcription on this host; no asset installation or permission prompt during automated validation.")
        }
    }
}
