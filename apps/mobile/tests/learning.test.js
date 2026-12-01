import React from "react";
import { render, screen, fireEvent } from "@testing-library/react-native";
import { Diagnostic } from "../src/features/Diagnostic";
import { Session } from "../src/features/Practice";
import { Today } from "../src/features/Today";
import { SignIn } from "../src/features/Account";
import { api } from "../src/lib/api";
jest.mock("../src/lib/api", () => ({
  api: jest.fn(),
  base: "http://127.0.0.1:8187/api/v1",
  sessionKey: "test",
}));
beforeEach(() => jest.clearAllMocks());
const reading = {
  id: "practice.reading.B1",
  skill: "reading",
  prompt: "Where will the class meet?",
  descriptor: "Find a detail",
  passage: "Join us in the hall.",
  options: ["Hall", "Garden", "Shop"],
  transfer: "Where will the new group meet?",
};

test("denied microphone permits skipping and preserves the assessment hub", async () => {
  const run = {
    id: "run",
    next: {
      speaking: { id: "speech", skill: "speaking", prompt: "Tell a story." },
    },
    results: null,
  };
  api.mockResolvedValue({ ...run, next: { speaking: null } });
  await render(
    <Diagnostic
      owner="synthetic"
      recordingEnabled
      processingEnabled
      initial={run}
      back={jest.fn()}
    />,
  );
  await fireEvent.press(screen.getByRole("button", { name: "speaking" }));
  await fireEvent.press(
    screen.getByRole("button", { name: "Record a response" }),
  );
  expect(await screen.findByText(/Microphone access is off/)).toBeOnTheScreen();
  await fireEvent.press(
    screen.getByRole("button", { name: "Skip this skill" }),
  );
  expect(api).toHaveBeenCalledWith(
    "/assessments/run/attempts",
    "POST",
    expect.objectContaining({ skip: true }),
  );
  expect(
    await screen.findByRole("button", { name: "speaking · finished" }),
  ).toBeDisabled();
});
test("writing can dismiss the keyboard and submit the same multiline answer", async () => {
  api.mockResolvedValue({ id: "draft", state: "queued" });
  await render(
    <Session
      processingEnabled
      task={{
        id: "writing.12.B1",
        skill: "writing",
        prompt: "Explain the change.",
      }}
      plan="plan"
      back={jest.fn()}
    />,
  );
  const field = screen.getByTestId("writing-response");
  await fireEvent(field, "focus");
  const answer = "We open earlier tomorrow.\nPlease come before noon.";
  await fireEvent.changeText(field, answer);
  await fireEvent.press(screen.getByRole("button", { name: "Done editing" }));
  expect(screen.queryByRole("button", { name: "Done editing" })).toBeNull();
  expect(screen.getByDisplayValue(answer)).toBeOnTheScreen();
  await fireEvent.press(screen.getByRole("button", { name: "Get feedback" }));
  expect(api).toHaveBeenCalledWith(
    "/attempts",
    "POST",
    expect.objectContaining({ answer }),
  );
});
test("daily comprehension reveals its explanation after submission and supports retry", async () => {
  api.mockResolvedValue({
    id: "sample",
    state: "completed",
    response: "Hall",
    feedback: {
      strengths: [],
      issues: [],
      evidence_limitations: [],
      explanation: "The passage says hall.",
      retry_prompt: "Read again.",
      transfer_prompt: "Try a new place.",
    },
  });
  await render(<Session task={reading} plan="plan" back={jest.fn()} />);
  expect(screen.queryByText("The passage says hall.")).toBeNull();
  await fireEvent.press(screen.getByRole("button", { name: "Hall" }));
  expect(await screen.findByText("The passage says hall.")).toBeOnTheScreen();
  await fireEvent.press(
    screen.getByRole("button", { name: "Retry this pattern" }),
  );
  expect(screen.getByText("Read again.")).toBeOnTheScreen();
  expect(screen.getByRole("button", { name: "Garden" })).toBeOnTheScreen();
});
test("Today recovers from an offline load and opens the persisted plan task", async () => {
  api.mockImplementation(async (route) => {
    if (route === "/reviews") return { reviews: [] };
    throw Error("Offline");
  });
  const openTask = jest.fn();
  await render(
    <Today profile={{ goal: "Give directions" }} openTask={openTask} />,
  );
  expect(await screen.findByText("Offline")).toBeOnTheScreen();
  api.mockImplementation(async (route) =>
    route === "/reviews"
      ? { reviews: [] }
      : {
          id: "p",
          minutes: 20,
          has_baseline: false,
          local_date: "2026-11-28",
          tasks: [{ ...reading, minutes: 5, done: false }],
        },
  );
  await fireEvent.press(screen.getByRole("button", { name: "Reload plan" }));
  await fireEvent.press(
    await screen.findByRole("button", { name: "Start reading" }),
  );
  expect(
    screen.getByRole("button", { name: "Start or resume your baseline" }),
  ).toBeOnTheScreen();
  expect(openTask).toHaveBeenCalledWith(
    expect.objectContaining({ id: reading.id }),
    "p",
  );
});
test("listening transfer reveals its own caption only when requested", async () => {
  const task = {
    ...reading,
    skill: "listening",
    passage: undefined,
    audio: "/first.mp3",
    caption: "Meet in the hall.",
    transfer_item: {
      skill: "listening",
      audio: "/second.mp3",
      caption: "Meet at the gate.",
      descriptor: "Follow an instruction",
      options: ["Gate", "Hall"],
    },
  };
  api.mockResolvedValue({
    id: "original",
    phase: "initial",
    state: "completed",
    feedback: {
      strengths: [],
      issues: [],
      evidence_limitations: [],
      transfer_prompt: "Where now?",
    },
  });
  await render(<Session task={task} plan="plan" back={jest.fn()} />);
  await fireEvent.press(
    screen.getByRole("button", { name: "Practice captions" }),
  );
  expect(screen.getByText(task.caption)).toBeOnTheScreen();
  await fireEvent.press(screen.getByRole("button", { name: "Hall" }));
  await fireEvent.press(
    await screen.findByRole("button", { name: "Apply it in a new situation" }),
  );
  expect(screen.queryByText(task.transfer_item.caption)).toBeNull();
  await fireEvent.press(
    screen.getByRole("button", { name: "Practice captions" }),
  );
  expect(screen.getByText(task.transfer_item.caption)).toBeOnTheScreen();
  expect(screen.queryByText(task.caption)).toBeNull();
});

test("retrying a saved transfer opens the original personalized prompt", async () => {
  api
    .mockResolvedValueOnce({
      id: "transfer",
      parent_id: "original",
      phase: "transfer",
      state: "completed",
      prompt: "Explain a new example.",
      feedback: {
        strengths: [],
        issues: [],
        evidence_limitations: [],
        transfer_prompt: "Explain a new example.",
      },
    })
    .mockResolvedValueOnce({
      id: "original",
      prompt: "Explain the library trip.",
    });
  await render(
    <Session
      processingEnabled
      task={{
        id: "task",
        skill: "writing",
        latest_attempt: "transfer",
        prompt: "Explain the garden trip.",
      }}
      plan="plan"
      back={jest.fn()}
    />,
  );
  await fireEvent.press(
    await screen.findByRole("button", { name: "Retry this pattern" }),
  );
  expect(
    await screen.findByText("Explain the library trip."),
  ).toBeOnTheScreen();
  expect(screen.queryByText("Explain the garden trip.")).toBeNull();
});
test("practice explains how to enable coaching when response processing is off", async () => {
  await render(
    <Session
      processingEnabled={false}
      recordingEnabled={false}
      task={{ id: "workshop.0", skill: "speaking", prompt: "Tell a story." }}
      plan="plan"
      back={jest.fn()}
    />,
  );
  expect(screen.getByText(/Enable AI processing/)).toBeOnTheScreen();
  expect(screen.queryByRole("button", { name: "Get feedback" })).toBeNull();
  expect(api).not.toHaveBeenCalled();
});

test("sign-in failure stays accessible and does not create a local session", async () => {
  api.mockRejectedValue(Error("Check your passphrase."));
  const onLogin = jest.fn();
  await render(<SignIn onLogin={onLogin} />);
  await fireEvent.press(screen.getByRole("button", { name: "Sign in" }));
  expect(await screen.findByRole("alert")).toHaveTextContent(
    "Check your passphrase.",
  );
  expect(onLogin).not.toHaveBeenCalled();
});

test.each([true, false])(
  "a disputed transcript can be corrected with recording permission %s",
  async (recordingEnabled) => {
    const feedback = {
      transcript: "I go to work.",
      transcript_source: "synthetic audio fixture",
      strengths: [],
      issues: [],
      evidence_limitations: [],
      retry_prompt: "Try again.",
      transfer_prompt: "Tell a new story.",
    };
    const sample = {
      id: "sample",
      task: "duration-speaking",
      recording_id: "audio",
      phase: "initial",
      state: "completed",
      feedback,
    };
    api
      .mockResolvedValueOnce(sample)
      .mockResolvedValueOnce({
        ...sample,
        feedback: {
          ...feedback,
          transcript_flagged_at: "2026-11-28T12:00:00Z",
        },
      })
      .mockResolvedValueOnce({
        ...sample,
        feedback: { ...feedback, transcript_source: "learner-entered" },
      });
    await render(
      <Session
        processingEnabled
        recordingEnabled={recordingEnabled}
        task={{
          id: sample.task,
          skill: "speaking",
          prompt: "Tell a story.",
          latest_attempt: sample.id,
        }}
        plan="plan"
        back={jest.fn()}
      />,
    );
    await fireEvent.press(
      await screen.findByRole("button", { name: "Flag inaccurate transcript" }),
    );
    await fireEvent.press(
      await screen.findByRole("button", { name: "Correct my transcript" }),
    );
    const entry = screen.getByLabelText("Your transcript (optional)");
    expect(entry.props.value).toBe(feedback.transcript);
    await fireEvent.changeText(entry, "I went to work.");
    await fireEvent.press(screen.getByRole("button", { name: "Get feedback" }));
    expect(api).toHaveBeenLastCalledWith(
      "/attempts",
      "POST",
      expect.objectContaining({
        phase: "retry",
        parent_id: sample.id,
        recording_id: recordingEnabled ? "audio" : null,
        speech: null,
        answer: "I went to work.",
      }),
    );
  },
);

test("productive assessment can be skipped when external processing is off", async () => {
  await render(
    <Diagnostic
      initial={{
        id: "run",
        next: {
          writing: {
            skill: "writing",
            id: "one",
            prompt: "Describe a change.",
          },
        },
      }}
      owner="synthetic"
      recordingEnabled={false}
      processingEnabled={false}
      consentHint="Allow sending learning data to OpenAI in learning preferences."
      back={jest.fn()}
    />,
  );
  await fireEvent.press(screen.getByRole("button", { name: "writing" }));
  expect(
    screen.getByText(/Allow sending learning data to OpenAI/),
  ).toBeOnTheScreen();
  expect(screen.queryByRole("button", { name: "Submit response" })).toBeNull();
  expect(screen.getByRole("button", { name: "Skip this skill" })).toBeEnabled();
  expect(api).not.toHaveBeenCalled();
});

test("the fixture profile explains what its ranges can establish", async () => {
  const results = Object.fromEntries(
    ["speaking", "writing", "reading", "listening"].map((s) => [
      s, { range: ["A2", "B1"], observations: [], limitations: [], reason: "Synthetic evidence", next: "Try another task" },
    ]),
  );
  await render(
    <Diagnostic
      owner="synthetic" initial={{ id: "fixture", learning_provider: "fixture", results, next: {} }}
      back={jest.fn()}
    />,
  );
  expect(screen.getByText(/ranges cannot establish your English proficiency/)).toBeOnTheScreen();
  expect(screen.getByText(/speaking · A2–B1/)).toBeOnTheScreen();
});
