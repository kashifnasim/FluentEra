import Foundation

// Paths never come from JavaScript. Each file belongs to one account and one retention tier.
struct AudioVault {
    let root: URL
    let fm = FileManager.default
    static let tiers = ["review", "week", "keep"]

    init(root: URL) throws {
        self.root = root
        try directory(root)
    }

    func directory(_ url: URL) throws {
        try fm.createDirectory(at: url, withIntermediateDirectories: true)
        var values = URLResourceValues()
        values.isExcludedFromBackup = true
        var destination = url
        try destination.setResourceValues(values)
        #if os(iOS)
        try fm.setAttributes([.protectionKey: FileProtectionType.complete], ofItemAtPath: url.path)
        #endif
    }
    func account(_ owner: String) throws -> URL {
        guard let id = UUID(uuidString: owner) else { throw LocalSpeechError.invalid }
        return root.appendingPathComponent(id.uuidString, isDirectory: true)
    }
    func path(_ owner: String, _ id: String, _ tier: String) throws -> URL {
        guard let uuid = UUID(uuidString: id), Self.tiers.contains(tier) else { throw LocalSpeechError.invalid }
        return try account(owner).appendingPathComponent(tier, isDirectory: true).appendingPathComponent(uuid.uuidString + ".m4a")
    }
    func prepare(_ owner: String, _ id: String) throws -> URL {
        let url = try path(owner, id, "review")
        try directory(url.deletingLastPathComponent())
        return url
    }
    func contents(_ dir: URL) throws -> [URL] {
        guard fm.fileExists(atPath: dir.path) else { return [] }
        return try fm.contentsOfDirectory(at: dir, includingPropertiesForKeys: [.contentModificationDateKey])
    }
    func sweep(restart: Bool, now: Date = Date()) throws {
        for owner in try contents(root) {
            let review = owner.appendingPathComponent("review")
            if restart && fm.fileExists(atPath: review.path) { try fm.removeItem(at: review) }
            for file in try contents(owner.appendingPathComponent("week")) {
                let date = try file.resourceValues(forKeys: [.contentModificationDateKey]).contentModificationDate ?? .distantPast
                if now.timeIntervalSince(date) >= 7 * 86400 { try fm.removeItem(at: file) }
            }
        }
    }
    func save(_ owner: String, _ id: String, _ tier: String) throws {
        let source = try path(owner, id, "review")
        if tier == "review" { try fm.removeItem(at: source); return }
        let target = try path(owner, id, tier)
        try directory(target.deletingLastPathComponent())
        try fm.moveItem(at: source, to: target)
    }
    func remove(_ owner: String, _ id: String?) throws {
        let targets = try id.map { id in try Self.tiers.map { try path(owner, id, $0) } } ?? [account(owner)]
        for url in targets where fm.fileExists(atPath: url.path) { try fm.removeItem(at: url) }
    }
    func saved(_ owner: String) throws -> [[String: String]] {
        try sweep(restart: false)
        var rows: [[String: String]] = []
        for tier in ["week", "keep"] {
            for url in try contents(account(owner).appendingPathComponent(tier)) {
                let date = try url.resourceValues(forKeys: [.contentModificationDateKey]).contentModificationDate ?? .distantPast
                rows.append(["id": url.deletingPathExtension().lastPathComponent, "tier": tier,
                             "uri": url.absoluteString, "date": ISO8601DateFormatter().string(from: date)])
            }
        }
        return rows.sorted { $0["date"]! > $1["date"]! }
    }
}
