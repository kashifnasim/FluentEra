import Foundation
import AVFoundation

@main struct Proof {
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
        for name in ["slow", "fast", "australian", "noisy"] {
            let sound = try SpeechMeasures(file: dir.appendingPathComponent(name + ".wav"))
            let metrics = sound.observe(text: "", pieces: [], engine: "unavailable")
            precondition(metrics.duration > 0 && metrics.speakingSeconds > 0 && metrics.wordCount == nil)
        }
        print("PASS silence, known acoustic intervals, timestamp and lexical controls, multiple synthetic voices, speeds and background noise")
        let owner = UUID().uuidString, other = UUID().uuidString, id = UUID().uuidString
        let vault = try AudioVault(root: dir.appendingPathComponent("vault"))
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
        print("PASS immediate deletion, seven-day expiry, selected retention, account isolation, interruption/restart orphan cleanup and deletion")
        let caps = await DeviceRecognition.capability()
        print("Native host capability:", caps)
        if caps["engine"] == "apple-analyzer" {
            for name in ["slow", "fast", "australian", "noisy"] {
                let output = try await DeviceRecognition.analyze(file: dir.appendingPathComponent(name + ".wav"))
                guard !output.transcript.isEmpty, !output.segments.isEmpty, output.wpm != nil else { throw LocalSpeechError.empty }
                print("PASS installed Apple model:", name, "timestamped segments:", output.segments.count, "recognized words:", output.wordCount ?? 0, "recognized um:", output.fillers["um"] ?? 0)
            }
        } else {
            print("SKIP installed-model speech transcription on this host; no asset installation or permission prompt during automated validation.")
        }
    }
}
