import type { SpeechObservation } from "../lib/speech";
import { useState } from "react";
import { Playback } from "../components/Playback";
import { Recorder } from "./Recorder";
import { Alert } from "react-native";
import { Page, Card, Body, Field, Button, useAction } from "../components/UI";
import { api } from "../lib/api";
export type Skill = "speaking" | "writing" | "reading" | "listening";
export type Item = {
  id: string;
  skill: Skill;
  level: string;
  prompt: string;
  descriptor: string;
  options?: string[];
  passage?: string;
  audio?: string;
};
type Result = {
  range: string[] | null;
  reason: string;
  next: string;
  observations: { task: string; observed: string; excerpt: string }[];
  limitations: string[];
};
export type Run = {
  id: string;
  pool: string;
  learning_provider?: "fixture" | "openai";
  finished_at: string | null;
  next: Record<Skill, Item | null>;
  results: Record<Skill, Result> | null;
};
export const fixtureAssessmentNotice =
  "Fixture assessment for device testing. These ranges cannot establish your English proficiency.";
export const skills: Skill[] = ["speaking", "writing", "listening", "reading"];
export function Diagnostic({
  initial,
  recordingEnabled,
  processingEnabled,
  consentHint,
  owner,
  back,
}: {
  initial: Run;
  recordingEnabled: boolean;
  processingEnabled: boolean;
  consentHint: string;
  owner: string;
  back: () => void;
}) {
  const [r, set] = useState(initial),
    [chosen, choose] = useState<Skill | null>(null),
    [answer, write] = useState("");
  const { run, status, busy } = useAction();
  const item = chosen ? r.next[chosen] : null;
  async function submit(
    skip = false,
    value = answer,
    speech?: SpeechObservation,
  ) {
    if (!item) return;
    set(
      await api<Run>("/assessments/" + r.id + "/attempts", "POST", {
        skill: chosen,
        item: item.id,
        answer: value,
        skip,
        speech,
      }),
    );
    write("");
    choose(null);
  }
  if (item)
    return (
      <Page title={item.skill + " assessment"}>
        <Body>{item.prompt}</Body>
        {item.passage && (
          <Card>
            <Body>{item.passage}</Body>
          </Card>
        )}
        {item.audio && <Playback url={item.audio} />}
        {item.options?.map((x) => (
          <Button
            key={x}
            disabled={busy}
            label={x}
            onPress={() => run(() => submit(false, x))}
          />
        ))}
        {!processingEnabled && !item.options && <Body>{consentHint}</Body>}
        {processingEnabled && item.skill === "writing" && (
          <>
            <Field
              label="Your independent response"
              value={answer}
              onChange={write}
              multiline
            />
            <Button
              label="Submit response"
              onPress={() => run(() => submit())}
              disabled={busy}
            />
          </>
        )}
        {processingEnabled && item.skill === "speaking" && (
          <Recorder
            enabled={recordingEnabled}
            owner={owner}
            onUse={(value) => submit(false, "", value)}
          />
        )}
        {status}
        <Button
          secondary
          label="Skip this skill"
          onPress={() => run(() => submit(true))}
        />
        <Button secondary label="Save and leave" onPress={back} />
      </Page>
    );
  if (r.results)
    return (
      <Page title="Your skill profile">
        <Body>
          {r.learning_provider === "fixture"
            ? fixtureAssessmentNotice
            : "Estimated CEFR ranges for learning. This assessment has limited evidence and has not been calibrated."}
        </Body>
        {skills.map((s) => {
          const v = r.results![s];
          return (
            <Card key={s}>
              <Body>
                {s} · {v.range?.join("–") ?? "Unassessed"}
              </Body>
              <Body>{v.reason}</Body>
              {v.observations.map((o) => (
                <Body key={o.task}>
                  {o.observed} {o.excerpt}
                </Body>
              ))}
              <Body>Next ability · {v.next}</Body>
              {v.limitations.map((l) => (
                <Body key={l}>{l}</Body>
              ))}
            </Card>
          );
        })}
        {status}
        <Button label="Return to Today" onPress={back} />
        {r.pool !== "checkpoint" && (
          <Button
            secondary
            label="Begin fresh reassessment"
            onPress={() =>
              run(async () =>
                set(
                  await api<Run>("/assessments", "POST", {
                    followup: true,
                    after: r.id,
                  }),
                ),
              )
            }
          />
        )}
      </Page>
    );
  return (
    <Page title="Your diagnostic">
      {r.learning_provider === "fixture" && <Body>{fixtureAssessmentNotice}</Body>}
      <Body>
        Work independently. Your place is saved after each response. You can
        practice with any skill left unassessed.
      </Body>
      {skills.map((s) => (
        <Button
          key={s}
          secondary
          disabled={!r.next[s] || busy}
          label={s + (r.next[s] ? "" : " · finished")}
          onPress={() => choose(s)}
        />
      ))}
      {status}
      <Button
        label="Finish and view evidence"
        onPress={() =>
          Alert.alert(
            "Finish this assessment?",
            "Unfinished skills may remain unassessed.",
            [
              { text: "Continue later", style: "cancel" },
              {
                text: "Finish",
                onPress: () =>
                  run(async () =>
                    set(
                      await api<Run>(
                        "/assessments/" + r.id + "/finish",
                        "POST",
                      ),
                    ),
                  ),
              },
            ],
          )
        }
      />
      <Button secondary label="Return to Today" onPress={back} />
    </Page>
  );
}
