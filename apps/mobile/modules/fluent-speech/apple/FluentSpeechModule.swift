import AVFoundation
import ExpoModulesCore
import UIKit

@MainActor
private final class CaptureSession: NSObject, AVAudioRecorderDelegate {
    static let shared = CaptureSession()
    private var storage: AudioVault?
    private var recorder: AVAudioRecorder?
    private var capture: (owner: String, id: String)?
    private var analysis: Task<SpeechObservation, Error>?
    private let synthesizer = AVSpeechSynthesizer()

    override init() {
        super.init()
        NotificationCenter.default.addObserver(self, selector: #selector(interruption(_:)), name: AVAudioSession.interruptionNotification, object: nil)
        NotificationCenter.default.addObserver(self, selector: #selector(background), name: UIApplication.didEnterBackgroundNotification, object: nil)
    }
    func vault() throws -> AudioVault {
        if let storage { return storage }
        let dir = try FileManager.default.url(for: .applicationSupportDirectory, in: .userDomainMask, appropriateFor: nil, create: true)
        let vault = try AudioVault(root: dir.appendingPathComponent("FluentEraSpeech"))
        try vault.sweep(restart: true)
        storage = vault
        return vault
    }
    @objc private func interruption(_ note: Notification) {
        if (note.userInfo?[AVAudioSessionInterruptionTypeKey] as? UInt) == AVAudioSession.InterruptionType.began.rawValue { background() }
    }
    @objc func background() {
        synthesizer.stopSpeaking(at: .immediate)
        if let capture { try? discard(capture.owner, capture.id) }
    }
    nonisolated func audioRecorderEncodeErrorDidOccur(_ recorder: AVAudioRecorder, error: Error?) {
        Task { @MainActor in if self.recorder === recorder { self.background() } }
    }
    nonisolated func audioRecorderDidFinishRecording(_ recorder: AVAudioRecorder, successfully flag: Bool) {
        if !flag { Task { @MainActor in if self.recorder === recorder { self.background() } } }
    }
    func begin(_ owner: String, _ id: String) async throws -> String {
        let vault = try vault()
        let session = AVAudioSession.sharedInstance()
        let allowed = await withCheckedContinuation { completion in
            session.requestRecordPermission { completion.resume(returning: $0) }
        }
        guard allowed else { throw LocalSpeechError.permission }
        guard capture == nil, UIApplication.shared.applicationState == .active else { throw LocalSpeechError.interrupted }
        synthesizer.stopSpeaking(at: .immediate)
        let url = try vault.prepare(owner, id)
        capture = (owner, id)
        do {
            try session.setCategory(.playAndRecord, mode: .default, options: [.defaultToSpeaker])
            try session.setActive(true)
            let input = try AVAudioRecorder(url: url, settings: [AVFormatIDKey: kAudioFormatMPEG4AAC, AVSampleRateKey: 16000, AVNumberOfChannelsKey: 1, AVEncoderBitRateKey: 48000])
            recorder = input
            input.delegate = self
            guard input.prepareToRecord() else { throw LocalSpeechError.interrupted }
            try FileManager.default.setAttributes([.protectionKey: FileProtectionType.complete], ofItemAtPath: url.path)
            guard input.record(forDuration: 90) else { throw LocalSpeechError.interrupted }
            return url.absoluteString
        } catch {
            try? discard(owner, id)
            throw LocalSpeechError.interrupted
        }
    }
    func finish(_ owner: String, _ id: String) async throws -> String {
        guard capture?.owner == owner, capture?.id == id, let recorder else { throw LocalSpeechError.interrupted }
        recorder.stop()
        self.recorder = nil
        try? AVAudioSession.sharedInstance().setActive(false, options: .notifyOthersOnDeactivation)
        let url = recorder.url
        let work = Task.detached { try await DeviceRecognition.analyze(file: url) }
        analysis = work
        let timeout = Task { try await Task.sleep(nanoseconds: 60_000_000_000); work.cancel() }
        defer { timeout.cancel() }
        do {
            let result = try await work.value
            guard capture?.owner == owner, capture?.id == id else { throw LocalSpeechError.interrupted }
            analysis = nil
            return String(decoding: try JSONEncoder().encode(result), as: UTF8.self)
        } catch {
            try? discard(owner, id)
            throw (error as? LocalSpeechError) ?? LocalSpeechError.interrupted
        }
    }
    func retain(_ owner: String, _ id: String, _ tier: String) throws {
        guard capture?.owner == owner, capture?.id == id, recorder == nil, analysis == nil else { throw LocalSpeechError.interrupted }
        try vault().save(owner, id, tier)
        capture = nil
    }
    func discard(_ owner: String, _ id: String) throws {
        if capture?.owner == owner && capture?.id == id {
            analysis?.cancel()
            analysis = nil
            recorder?.stop()
            recorder = nil
            capture = nil
            try? AVAudioSession.sharedInstance().setActive(false, options: .notifyOthersOnDeactivation)
        }
        // An unmount may arrive after retention. Only the temporary copy belongs to this review.
        let url = try vault().path(owner, id, "review")
        if FileManager.default.fileExists(atPath: url.path) { try FileManager.default.removeItem(at: url) }
    }
    func erase(_ owner: String, _ id: String?) throws {
        if let capture, capture.owner == owner && (id == nil || id == capture.id) { try discard(owner, capture.id) }
        try vault().remove(owner, id)
    }
    func speak(_ text: String) throws {
        guard capture == nil, !text.isEmpty, text.count <= 3200,
              let voice = AVSpeechSynthesisVoice(language: "en-US") else { throw LocalSpeechError.unavailable }
        synthesizer.stopSpeaking(at: .immediate)
        let utterance = AVSpeechUtterance(string: text)
        utterance.voice = voice
        synthesizer.speak(utterance)
    }
    func sweep() throws { try vault().sweep(restart: capture == nil) }
    func saved(_ owner: String) throws -> [[String: String]] { try vault().saved(owner) }
    func stopSpeech() { synthesizer.stopSpeaking(at: .immediate) }
}

public final class FluentSpeechModule: Module {
    public func definition() -> ModuleDefinition {
        Name("FluentSpeech")
        AsyncFunction("sweep") { () async throws in try await CaptureSession.shared.sweep() }
        AsyncFunction("capability") { () async -> [String: String] in await DeviceRecognition.capability() }
        AsyncFunction("install") { () async throws in try await DeviceRecognition.install() }
        AsyncFunction("begin") { (owner: String, id: String) async throws -> String in try await CaptureSession.shared.begin(owner, id) }
        AsyncFunction("finish") { (owner: String, id: String) async throws -> String in try await CaptureSession.shared.finish(owner, id) }
        AsyncFunction("retain") { (owner: String, id: String, tier: String) async throws in try await CaptureSession.shared.retain(owner, id, tier) }
        AsyncFunction("discard") { (owner: String, id: String) async throws in try await CaptureSession.shared.discard(owner, id) }
        AsyncFunction("saved") { (owner: String) async throws -> [[String: String]] in try await CaptureSession.shared.saved(owner) }
        AsyncFunction("erase") { (owner: String, id: String?) async throws in try await CaptureSession.shared.erase(owner, id) }
        AsyncFunction("speak") { (text: String) async throws in try await CaptureSession.shared.speak(text) }
        AsyncFunction("stopSpeech") { () async in await CaptureSession.shared.stopSpeech() }
    }
}
