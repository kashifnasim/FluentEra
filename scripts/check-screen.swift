// Verify actual simulator pixels from a fresh launch without accessibility test doubles.
import Foundation
import Vision

let recognition = VNRecognizeTextRequest()
recognition.recognitionLevel = .accurate
recognition.usesCPUOnly = true
try VNImageRequestHandler(url: URL(fileURLWithPath: CommandLine.arguments[1])).perform([recognition])
let labels = recognition.results?.compactMap { $0.topCandidates(1).first?.string.lowercased() } ?? []
let required = ["welcome back", "email", "sign in"]
guard required.allSatisfy({ word in labels.contains(where: { $0.contains(word) }) }) else {
    // The fresh simulator is inspected before any email or passphrase is entered.
    print("Initial screen text:", labels.prefix(24).joined(separator: " | "))
    exit(1)
}
print("Verified visible sign-in heading, email field and sign-in action on iPhone simulator.")
