import React from "react";
import { render, screen, fireEvent } from "@testing-library/react-native";
import { Recorder } from "../src/features/Recorder";
import { speech } from "../src/lib/speech";
const sample = {
  version: "local-speech-1",
  engine: "apple-analyzer",
  transcript: "Um, see you soon.",
  duration: 4,
  speakingSeconds: 2,
  wordCount: 4,
  wpm: 60,
  pauseDurations: [0.5],
  longestPause: 0.5,
  speechToSilence: 1,
  confidence: 0.7,
  fillers: { um: 1 },
  repetitions: {},
  segments: [{ text: "Um", start: 0.2, end: 0.4 }],
};
const tap = async (name) =>
  fireEvent.press(await screen.findByRole("button", { name }));
beforeEach(() => jest.clearAllMocks());
async function record(value = sample) {
  speech.begin.mockResolvedValueOnce("file:///private/review/take.m4a");
  speech.finish.mockResolvedValueOnce(JSON.stringify(value));
  await tap("Record a response");
  await tap("Finish recording and analyze locally");
  await screen.findByRole("button", { name: "Replay my recording" });
}
test("finishing offline review allows a second independent recording", async () => {
  await render(
    <Recorder enabled offline owner="offline-device" onUse={jest.fn()} />,
  );
  await record();
  await tap("Finish local review");
  expect(await screen.findByText("Local review finished.")).toBeOnTheScreen();
  speech.begin.mockResolvedValueOnce("file:///private/review/second.m4a");
  await fireEvent.press(screen.getByTestId("speech-record"));
  expect(await screen.findByTestId("speech-finish")).toBeEnabled();
  expect(screen.queryByText("Local review finished.")).toBeNull();
  expect(speech.begin).toHaveBeenCalledTimes(2);
});
test("review reveals derived details, deletes by default and hands only observations to the caller", async () => {
  const send = jest.fn();
  await render(<Recorder enabled owner="learner-a" onUse={send} />);
  await record();
  expect(send).not.toHaveBeenCalled();
  await tap("Show timing details");
  expect(screen.getByText(/0.20–0.40 s/)).toBeOnTheScreen();
  await tap("Use transcript and measurements");
  expect(speech.retain).toHaveBeenCalledWith(
    "learner-a",
    expect.any(String),
    "review",
  );
  expect(send).toHaveBeenCalledWith(sample);
});
test("retention requires a per-take choice and leaving a review discards the temporary file", async () => {
  const view = await render(
    <Recorder enabled owner="learner-b" onUse={jest.fn()} />,
  );
  await record();
  await tap("Keep locally for seven days");
  await tap("Use transcript and measurements");
  expect(speech.retain).toHaveBeenCalledWith(
    "learner-b",
    expect.any(String),
    "week",
  );
  await record();
  await view.unmount();
  expect(speech.discard).toHaveBeenCalledWith("learner-b", expect.any(String));
});
test("unrecognized speech permits local replay and cleanup without submitting fabricated text", async () => {
  const send = jest.fn();
  await render(<Recorder enabled owner="learner-c" onUse={send} />);
  await record({
    ...sample,
    engine: "unavailable",
    transcript: "",
    segments: [],
    wordCount: undefined,
    wpm: undefined,
  });
  expect(
    await screen.findByText("No transcript available for this recording."),
  ).toBeOnTheScreen();
  await tap("Finish local review");
  expect(send).not.toHaveBeenCalled();
  expect(speech.retain).toHaveBeenCalledWith(
    "learner-c",
    expect.any(String),
    "review",
  );
});
test("offline guests review without a saved library, while the current local account can keep a take", async () => {
  const onUse = jest.fn();
  const view = await render(
    <Recorder enabled offline owner="temporary" onUse={onUse} />,
  );
  await record();
  expect(
    screen.queryByRole("button", { name: "Keep this recording locally" }),
  ).toBeNull();
  await tap("Finish local review");
  await view.unmount();
  await render(
    <Recorder enabled offline canSave owner="current" onUse={onUse} />,
  );
  await record();
  await tap("Keep this recording locally");
  await tap("Finish local review");
  expect(speech.retain).toHaveBeenLastCalledWith(
    "current",
    expect.any(String),
    "keep",
  );
});
test("an offline library reopens only with its matching device session", async () => {
  const storage = require("expo-secure-store"),
    { sessionKey } = require("../src/lib/api");
  const {
    rememberLocalOwner,
    localOwner,
    forgetLocalOwner,
  } = require("../src/lib/local-owner");
  const values = new Map([[sessionKey, "first-session"]]);
  storage.setItemAsync.mockImplementation(async (k, v) => {
    values.set(k, v);
  });
  storage.getItemAsync.mockImplementation(async (k) => values.get(k) ?? null);
  storage.deleteItemAsync.mockImplementation(async (k) => {
    values.delete(k);
  });
  await rememberLocalOwner("first-session", "first-owner");
  expect(await localOwner()).toBe("first-owner");
  values.set(sessionKey, "new-session");
  expect(await localOwner()).toBeNull();
  await rememberLocalOwner("new-session", "second-owner");
  expect(await localOwner()).toBe("second-owner");
  await forgetLocalOwner();
  expect(await localOwner()).toBeNull();
});

test("a locked file is retried on foreground and another account's cleanup is preserved", async () => {
  const store = require("expo-secure-store");
  const { retryAudioErasure } = require("../src/lib/audio-erasure");
  let pending = "earlier-owner";
  store.getItemAsync.mockImplementation(async () => pending);
  store.setItemAsync.mockImplementation(async (_, value) => {
    pending = value;
  });
  store.deleteItemAsync.mockImplementation(async () => {
    pending = null;
  });
  speech.erase.mockRejectedValueOnce(
    Error("protected file temporarily unavailable"),
  );
  await retryAudioErasure("second-owner");
  expect(JSON.parse(pending)).toEqual(["earlier-owner"]);
  expect(speech.erase).toHaveBeenCalledWith("second-owner", null);
  await retryAudioErasure();
  expect(speech.erase).toHaveBeenLastCalledWith("earlier-owner", null);
  expect(pending).toBeNull();
});
