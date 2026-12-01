import Foundation
import AVFoundation

struct SpeechPiece: Codable {
    let text: String
    let start: Double
    let end: Double
    let confidence: Double?
}

enum LocalSpeechError: String, LocalizedError {
    case unavailable = "On-device recognition is unavailable for this English locale. Check the installed speech model or skip this task."
    case permission = "Microphone or speech access is off. Review permissions in Settings."
    case interrupted = "Recording was interrupted. Please record again."
    case invalid = "This recording is unavailable or exceeds the 90-second limit."
    case empty = "No speech was recognized. Replay or record another response."
    var errorDescription: String? { rawValue }
}

struct SpeechObservation: Encodable {
    let version = "local-speech-2"
    let engine: String
    let transcript: String
    let segments: [SpeechPiece]
    let duration: Double
    let speakingSeconds: Double
    let wordCount: Int?
    let wpm: Double?
    let pauseDurations: [Double]
    let longestPause: Double
    let speechToSilence: Double?
    let confidence: Double?
    let fillers: [String: Int]
    let repetitions: [String: Int]
}

// Frame-level energy is an acoustic proxy. No linguistic or CEFR decisions are made here.
struct SpeechMeasures {
    let frameSeconds: Double
    let energy: [Double]
    let duration: Double

    init(file: URL) throws {
        let input = try AVAudioFile(forReading: file, commonFormat: .pcmFormatFloat32, interleaved: false)
        let rate = input.processingFormat.sampleRate
        guard rate.isFinite, rate > 0, input.length > 0 else { throw LocalSpeechError.invalid }
        duration = Double(input.length) / rate
        guard duration <= 91 else { throw LocalSpeechError.invalid }
        let count = AVAudioFrameCount(max(1, Int(rate * 0.02)))
        frameSeconds = Double(count) / rate
        guard let buffer = AVAudioPCMBuffer(pcmFormat: input.processingFormat, frameCapacity: count) else { throw LocalSpeechError.invalid }
        var levels: [Double] = []
        while input.framePosition < input.length {
            try input.read(into: buffer, frameCount: count)
            let n = Int(buffer.frameLength)
            guard n > 0, let first = buffer.floatChannelData?[0] else { throw LocalSpeechError.invalid }
            var sum = 0.0
            for i in 0..<n { sum += Double(first[i]) * Double(first[i]) }
            levels.append(10 * log10(max(1e-12, sum / Double(n))))
        }
        energy = levels
    }

    func observe(text: String, pieces: [SpeechPiece], engine: String) -> SpeechObservation {
        let ordered = energy.sorted()
        let floor = ordered[ordered.count / 10]
        let threshold = max(-48, floor + 10)
        var active = energy.map { $0 > threshold }
        // Suppress isolated clicks shorter than 60 ms and bridge sub-160 ms gaps within a phrase.
        var i = 0
        while i < active.count {
            let start = i, value = active[i]
            while i < active.count && active[i] == value { i += 1 }
            let length = Double(i - start) * frameSeconds
            if value && length < 0.059 || !value && start > 0 && i < active.count && length < 0.159 {
                for j in start..<i { active[j] = !value }
            }
        }
        var voice = 0.0, pauses: [Double] = [], gap = 0.0
        for (index, isActive) in active.enumerated() {
            let width = min(frameSeconds, max(0, duration - Double(index) * frameSeconds))
            if isActive {
                if voice > 0 && gap >= 0.25 { pauses.append(gap) }
                gap = 0
                voice += width
            } else { gap += width }
        }
        let words = text.lowercased().matches(of: #/\p{Nd}+(?:[.,]\p{Nd}+)*|[\p{L}\p{M}]+(?:['’][\p{L}\p{M}]+)*/#).map { String($0.output) }
        var fillers: [String: Int] = [:], repeats: [String: Int] = [:]
        for (index, word) in words.enumerated() {
            if ["um", "uh", "erm", "er"].contains(word) { fillers[word, default: 0] += 1 }
            for length in 1...3 where index >= length && index + length <= words.count {
                let block = words[index..<(index + length)]
                if block.elementsEqual(words[(index - length)..<index]) && (length == 1 || Set(block).count > 1) {
                    repeats[block.joined(separator: " "), default: 0] += 1
                }
            }
        }
        let confidences = pieces.compactMap(\.confidence)
        let hasWords = !words.isEmpty
        return SpeechObservation(engine: engine, transcript: hasWords ? text : "", segments: hasWords ? pieces : [], duration: duration,
            speakingSeconds: min(voice, duration), wordCount: hasWords ? words.count : nil,
            wpm: hasWords ? Double(words.count) * 60 / duration : nil, pauseDurations: pauses,
            longestPause: pauses.max() ?? 0, speechToSilence: duration - voice >= 0.01 ? voice / (duration - voice) : nil,
            confidence: confidences.isEmpty ? nil : confidences.reduce(0, +) / Double(confidences.count),
            fillers: fillers, repetitions: repeats)
    }
}
