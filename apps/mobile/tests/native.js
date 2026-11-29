jest.mock("react-native-safe-area-context", () => ({
  SafeAreaView: require("react-native").View,
}));
jest.mock("expo-secure-store", () => ({
  getItemAsync: jest.fn(),
  setItemAsync: jest.fn(),
  deleteItemAsync: jest.fn(),
}));
jest.mock("expo-crypto", () => ({
  randomUUID: () => require("node:crypto").randomUUID(),
  CryptoDigestAlgorithm: { SHA256: "SHA-256" },
  digestStringAsync: jest.fn(async (_, v) =>
    require("node:crypto").createHash("sha256").update(v).digest("hex"),
  ),
}));
jest.mock("expo-file-system", () => ({ File: jest.fn() }));
jest.mock("expo-audio", () => ({
  useAudioPlayer: () => ({ seekTo: jest.fn(), play: jest.fn() }),
  useAudioRecorder: () => ({ uri: null, isRecording: false }),
  useAudioRecorderState: () => ({ isRecording: false }),
  requestRecordingPermissionsAsync: jest.fn(async () => ({ granted: false })),
  setAudioModeAsync: jest.fn(async () => {}),
  RecordingPresets: { HIGH_QUALITY: {} },
}));

jest.mock("../src/lib/speech", () => ({
  speech: {
    begin: jest.fn(async () => {
      throw Error("Microphone access is off. Review permissions in Settings.");
    }),
    capability: jest.fn(async () => ({
      engine: "apple-analyzer",
      model: "installed",
    })),
    install: jest.fn(),
    finish: jest.fn(),
    retain: jest.fn(async () => {}),
    discard: jest.fn(async () => {}),
    saved: jest.fn(async () => []),
    erase: jest.fn(async () => {}),
    speak: jest.fn(async () => {}),
    stopSpeech: jest.fn(async () => {}),
  },
}));

jest.mock("expo-router", () => ({
  useRouter: () => ({ push: jest.fn(), back: jest.fn(), replace: jest.fn() }),
}));
