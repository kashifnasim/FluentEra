import type { SpeechObservation } from "../lib/speech";
import { useEffect, useState } from "react";
import { randomUUID } from "expo-crypto";
import {
  Page,
  Body,
  Button,
  Field,
  Card,
  Heading,
  useAction,
} from "../components/UI";
import { Playback } from "../components/Playback";
import { Recorder, Measures, Speak } from "./Recorder";
import { api, base } from "../lib/api";
import { Image } from "react-native";
import type { Item } from "./Diagnostic";
type Feedback = {
  provider?: string;
  explanation?: string;
  strengths: string[];
  issues: { excerpt: string; correction: string; explanation: string }[];
  corrected_text?: string;
  natural_text?: string;
  articulate_text?: string;
  framework?: string | null;
  retry_prompt: string;
  transfer_prompt: string;
  evidence_limitations: string[];
  transcript?: string;
  transcript_source?: string;
  transcript_flagged_at?: string;
};
export type Sample = {
  id: string;
  state: string;
  parent_id: string | null;
  recording_id: string | null;
  speech?: SpeechObservation | null;
  task: string;
  skill: string;
  prompt?: string;
  phase: string;
  response: string | null;
  feedback: Feedback | null;
  created_at: string;
};
export type Task = Omit<Item, "level"> & {
  level: string | null;
  transfer: string;
  transfer_item?: Item & { caption?: string };
  model_audio?: string;
  example?: string;
  picture?: string;
  latest_attempt?: string;
  caption?: string;
};
export function Session({
  task,
  plan,
  processingEnabled,
  consentHint = "Enable AI processing of your responses in learning preferences.",
  recordingEnabled,
  owner,
  back,
}: {
  task: Task;
  plan: string;
  processingEnabled: boolean;
  consentHint?: string;
  recordingEnabled: boolean;
  owner: string;
  back: () => void;
}) {
  const [sample, setSample] = useState<Sample | null>(null),
    [root, setRoot] = useState(""),
    [phase, setPhase] = useState("initial"),
    [targetPrompt, setTargetPrompt] = useState(task.transfer),
    [retryCue, setRetryCue] = useState(""),
    [text, write] = useState(""),
    [observation, observe] = useState<SpeechObservation | null>(null),
    [recording, attach] = useState(""),
    [key, newKey] = useState(randomUUID),
    [message, setMessage] = useState(""),
    [caption, showCaption] = useState(false);
  const { run, status, busy } = useAction();
  const [restoring, setRestoring] = useState(Boolean(task.latest_attempt)),
    [resumeError, setResumeError] = useState(""),
    [reload, resume] = useState(0);
  useEffect(() => {
    if (!task.latest_attempt) return;
    let alive = true;
    api<Sample>("/attempts/" + task.latest_attempt)
      .then((v) => {
        if (alive) {
          setSample(v);
          setRoot(v.parent_id ?? v.id);
          setPhase(v.phase);
          setResumeError("");
        }
      })
      .catch((e) => {
        if (alive) setResumeError(e.message);
      })
      .finally(() => {
        if (alive) setRestoring(false);
      });
    return () => {
      alive = false;
    };
  }, [task.latest_attempt, reload]);
  const pending = sample?.state === "queued" ? sample.id : null;
  useEffect(() => {
    if (!pending) return;
    let alive = true,
      delay = 750,
      timer: ReturnType<typeof setTimeout>;
    async function poll() {
      try {
        const current = await api<Sample>("/attempts/" + pending);
        if (!alive) return;
        setSample(current);
        setMessage("");
        if (current.state !== "queued") return;
      } catch {
        if (!alive) return;
        setMessage("Waiting for a connection. Checking again…");
      }
      delay = Math.min(delay * 2, 8000);
      timer = setTimeout(poll, delay);
    }
    timer = setTimeout(poll, delay);
    return () => {
      alive = false;
      clearTimeout(timer);
    };
  }, [pending]);
  const item =
    phase === "transfer" && task.transfer_item ? task.transfer_item : task;
  async function submit(answer = text) {
    const a = await api<Sample>("/attempts", "POST", {
      task: task.id,
      plan_id: plan,
      phase,
      parent_id: root || null,
      request_id: key,
      answer,
      recording_id: recording || null,
      speech: observation,
    });
    setSample(a);
    if (phase === "initial") setRoot(a.id);
  }
  async function again(p: "retry" | "transfer") {
    if (!sample?.feedback) return;
    if (p === "transfer") {
      setTargetPrompt(sample.feedback.transfer_prompt);
    } else {
      const original = sample.parent_id
        ? await api<Sample>("/attempts/" + sample.parent_id)
        : sample;
      setTargetPrompt(original.prompt ?? task.prompt);
      setRetryCue(
        original.feedback?.transcript_flagged_at ||
          sample.feedback.transcript_flagged_at
          ? ""
          : (original.feedback?.retry_prompt ?? ""),
      );
    }
    setPhase(p);
    setSample(null);
    write("");
    attach("");
    observe(null);
    newKey(randomUUID());
    showCaption(false);
  }
  const f = sample?.feedback;
  if (restoring || resumeError)
    return (
      <Page title="Resuming practice">
        <Body>{resumeError || "Loading your saved response…"}</Body>
        {resumeError && (
          <Button
            label="Try again"
            onPress={() => {
              setRestoring(true);
              resume(reload + 1);
            }}
          />
        )}
        <Button secondary label="Return to Today" onPress={back} />
      </Page>
    );
  if (sample && f?.transcript_flagged_at)
    return (
      <Page title="Transcript flagged">
        <Body>{f.transcript}</Body>
        <Body>This sample has been removed from pattern review.</Body>
        {processingEnabled ? (
          <Button
            label="Correct my transcript"
            onPress={() =>
              run(async () => {
                await again(sample.phase === "transfer" ? "transfer" : "retry");
                write(f.transcript ?? "");
                if (recordingEnabled) attach(sample.recording_id ?? "");
              })
            }
          />
        ) : (
          <Body>
            Enable AI processing in learning preferences to get feedback on a
            correction.
          </Body>
        )}
        {status}
        <Button secondary label="Return to Today" onPress={back} />
      </Page>
    );
  if (sample)
    return (
      <Page
        key="feedback"
        title={f ? "Your feedback" : "Coaching your response"}
      >
        {f ? (
          <>
            <Card>
              <Body>
                {f.transcript_source
                  ? "Transcript · " + f.transcript_source
                  : "Your response"}
              </Body>
              <Body>
                {f.transcript || sample.response || "Recording saved."}
              </Body>
              {["synthetic audio fixture", "on-device recognition"].includes(
                f.transcript_source ?? "",
              ) && (
                <Button
                  secondary
                  label="Flag inaccurate transcript"
                  disabled={busy}
                  onPress={() =>
                    run(async () => {
                      setSample(
                        await api<Sample>(
                          "/attempts/" + sample.id + "/flag-transcript",
                          "POST",
                        ),
                      );
                    })
                  }
                />
              )}
              {f.provider && (
                <Body>
                  {f.provider === "fixture-1"
                    ? "Fixture practice for device testing. Feedback covers a limited set of language patterns."
                    : f.provider === "keyed-1"
                      ? "Passage-based feedback"
                      : "AI coach · " + f.provider}
                </Body>
              )}
              {f.strengths.length > 0 && <Heading>What worked</Heading>}
              {f.strengths.map((v) => (
                <Body key={v}>{v}</Body>
              ))}
            </Card>
            {sample.speech && <Measures value={sample.speech} />}
            {f.corrected_text && (
              <Speak text={f.corrected_text} label="Hear corrected sentence" />
            )}
            {f.explanation && <Body>{f.explanation}</Body>}
            {f.issues.length > 0 && <Heading>What to change</Heading>}
            {f.issues.map((i) => (
              <Card key={i.excerpt}>
                <Body>
                  {i.excerpt} → {i.correction}
                </Body>
                <Body>{i.explanation}</Body>
              </Card>
            ))}
            {f.corrected_text && <Body>Correction · {f.corrected_text}</Body>}
            {f.natural_text && (
              <Body>Optional natural phrasing · {f.natural_text}</Body>
            )}
            {f.articulate_text && (
              <Body>Optional structured phrasing · {f.articulate_text}</Body>
            )}
            {f.framework && <Body>Try this structure · {f.framework}</Body>}
            {f.evidence_limitations.map((v) => (
              <Body key={v}>{v}</Body>
            ))}
            <Heading>Try it again</Heading>
            <Body>{f.retry_prompt}</Body>
            <Button
              id="practice-retry"
              label="Retry this pattern"
              onPress={() => run(() => again("retry"))}
            />
            <Body>{f.transfer_prompt}</Body>
            <Button
              secondary
              label="Apply it in a new situation"
              onPress={() => run(() => again("transfer"))}
            />
          </>
        ) : sample.state === "failed" ? (
          <>
            <Body>
              Feedback could not be completed. Check your permissions and try
              again.
            </Body>
            <Button
              label="Retry processing"
              onPress={() =>
                run(async () =>
                  setSample(
                    await api<Sample>(
                      "/attempts/" + sample.id + "/recover",
                      "POST",
                    ),
                  ),
                )
              }
            />
          </>
        ) : (
          <Body>
            {message || "Your response is saved. Preparing your feedback…"}
          </Body>
        )}
        {status}
        <Button secondary label="Return to Today" onPress={back} />
      </Page>
    );
  if (
    !processingEnabled &&
    (item.skill === "speaking" || item.skill === "writing")
  )
    return (
      <Page title={item.skill + " practice"}>
        <Body>{consentHint}</Body>
        <Button secondary label="Return to Today" onPress={back} />
      </Page>
    );
  return (
    <Page key={phase} title={item.skill + " practice"}>
      <Card>
        <Body>{item.descriptor}</Body>
        <Body>{phase === "initial" ? item.prompt : targetPrompt}</Body>
        {phase === "retry" && !!retryCue && <Body>{retryCue}</Body>}
      </Card>
      {task.picture && phase !== "transfer" && (
        <Image
          accessible
          accessibilityLabel="Illustration of a park bench with a yellow bag and a bicycle beside it"
          style={{ width: "100%", aspectRatio: 800 / 440 }}
          source={{ uri: base.replace(/\/api\/v1\/?$/, "") + task.picture }}
        />
      )}
      {phase !== "transfer" && (task.example || task.model_audio) && (
        <>
          {task.example ? (
            <Speak text={task.example} label="Listen to a model answer" />
          ) : task.model_audio ? (
            <Playback url={task.model_audio} label="Listen to a model answer" />
          ) : null}
          <Button
            secondary
            label="Show or hide model transcript"
            onPress={() => showCaption(!caption)}
          />
          {caption && <Body>{task.example}</Body>}
        </>
      )}
      {item.passage && <Body>{item.passage}</Body>}
      {(item.audio || item.caption) &&
        (item.caption ? (
          <Speak text={item.caption} label="Play passage" />
        ) : item.audio ? (
          <Playback url={item.audio} />
        ) : null)}
      {item.caption && (
        <>
          <Button
            secondary
            label="Practice captions"
            onPress={() => showCaption(!caption)}
          />
          {caption && <Body>{item.caption}</Body>}
        </>
      )}
      {item.skill === "speaking" && (
        <>
          {recording || observation ? (
            <>
              <Body>{observation?.transcript ?? "Recording ready."}</Body>
              <Button
                secondary
                label="Use a new recording"
                onPress={() => {
                  attach("");
                  observe(null);
                }}
              />
            </>
          ) : recordingEnabled ? (
            <Recorder enabled owner={owner} onUse={observe} />
          ) : (
            <Body>
              Enter what you would say, or enable recording in learning
              preferences.
            </Body>
          )}
          <Field
            label="Your transcript (optional)"
            value={text}
            onChange={write}
            multiline
          />
        </>
      )}
      {item.skill === "writing" && (
        <Field
          id="writing-response"
          label="Your response"
          value={text}
          onChange={write}
          multiline
        />
      )}
      {status}
      {item.options ? (
        item.options.map((x) => (
          <Button
            key={x}
            label={x}
            disabled={busy}
            onPress={() => run(() => submit(x))}
          />
        ))
      ) : (
        <Button
          id="practice-submit"
          label="Get feedback"
          disabled={
            busy ||
            (item.skill === "speaking"
              ? !recording && !observation && !text.trim()
              : !text.trim())
          }
          onPress={() => run(() => submit())}
        />
      )}
      <Button secondary label="Leave this task" onPress={back} />
    </Page>
  );
}
