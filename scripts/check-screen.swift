// Verify actual simulator pixels from a fresh launch without accessibility test doubles.
import Foundation
import Vision

let recognition = VNRecognizeTextRequest()
recognition.recognitionLevel = .accurate
try VNImageRequestHandler(url: URL(fileURLWithPath: CommandLine.arguments[1])).perform([recognition])
let labels = recognition.results?.compactMap { $0.topCandidates(1).first?.string.lowercased() } ?? []
let required = ["welcome back", "email", "sign in"]
guard required.allSatisfy({ word in labels.contains(where: { $0.contains(word) }) }) else { exit(1) }
print("Verified visible sign-in heading, email field and sign-in action on iPhone simulator.")
