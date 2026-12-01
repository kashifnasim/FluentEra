import { Measures } from "./Recorder";
import { Alert } from "react-native";
import { useEffect, useState } from "react";
import { Page, Body, Button, Card, Field, useAction } from "../components/UI";
import { api, type Profile } from "../lib/api";
import { type Task, type Sample } from "./Practice";
import { type Run, fixtureAssessmentNotice, skills } from "./Diagnostic";
import { Playback } from "../components/Playback";
type Review = {
  id: string;
  prompt_id: string;
  pattern: string;
  prompt: string;
  recurring: boolean;
};
type Plan = {
  review?: (Review & { done: boolean }) | null;
  review_minutes?: number;
  has_baseline?: boolean;
  reassess_after?: string;
  id: string;
  minutes: number;
  local_date: string;
  tasks: (Task & { minutes: number; done: boolean; skipped?: boolean })[];
};
type History = {
  samples: Sample[];
  cursor: string | null;
  assessments: {
    id: string;
    finished_at: string;
    learning_provider?: Run["learning_provider"];
    results: NonNullable<Run["results"]>;
  }[];
  patterns: { pattern: string; sources: unknown[]; due: string }[];
  reviews: { prompt_id: string; met: boolean; created_at: string }[];
};
export function Today({
  profile,
  openTask,
  assess,
  settings,
  account,
  logout,
}: {
  profile: Profile;
  openTask: (t: Task, plan: string) => void;
  assess: (r: Run) => void;
  settings: () => void;
  account: () => void;
  logout: () => Promise<void>;
}) {
  const [plan, setPlan] = useState<Plan | null>(null),
    [answer, write] = useState(""),
    [notice, setNotice] = useState(""),
    [failure, fail] = useState(""),
    [version, reload] = useState(0),
    [light, lighter] = useState(false),
    [history, seeHistory] = useState(false);
  const { run, status, busy } = useAction();
  useEffect(() => {
    let active = true;
    api<Plan>("/daily-plans/today?light=" + (light ? "1" : "0"))
      .then((p) => {
        if (active) {
          setPlan(p);
          fail("");
        }
      })
      .catch((e) => {
        if (active) fail(e.message);
      });
    return () => {
      active = false;
    };
  }, [light, version]);
  if (history)
    return (
      <Timeline
        back={() => {
          seeHistory(false);
          reload(version + 1);
        }}
      />
    );
  const due = plan?.review?.done ? null : plan?.review;
  return (
    <Page title="Today">
      <Body>{profile.goal}</Body>
      <Button
        secondary
        label={
          plan?.has_baseline === false
            ? "Start or resume your baseline"
            : "Skill diagnostic and reassessment"
        }
        disabled={busy}
        onPress={() =>
          run(async () => assess(await api<Run>("/assessments", "POST")))
        }
      />
      {failure ? (
        <>
          <Body>{failure}</Body>
          <Button label="Reload plan" onPress={() => reload(version + 1)} />
        </>
      ) : plan ? (
        <>
          <Card>
            <Body>
              {plan.minutes} min · {plan.local_date}
            </Body>
            <Body>
              {plan.tasks.filter((t) => t.done).length +
                (plan.review?.done ? 1 : 0)}{" "}
              of{" "}
              {plan.tasks.filter((t) => !t.skipped).length +
                (plan.review ? 1 : 0)}{" "}
              tasks complete
            </Body>
            <Button
              secondary
              label={
                light ? "Use my usual duration" : "Choose a lighter session"
              }
              onPress={() => lighter(!light)}
            />
          </Card>
          {plan.reassess_after && (
            <Button
              label="Ready for a fresh skill check"
              onPress={() =>
                run(async () =>
                  assess(
                    await api<Run>("/assessments", "POST", {
                      followup: true,
                      after: plan.reassess_after,
                    }),
                  ),
                )
              }
            />
          )}
          {due && (
            <Card>
              <Body>
                {due.recurring ? "Recurring pattern" : "Due for review"} ·{" "}
                {due.pattern} · {plan.review_minutes} min
              </Body>
              <Body>{due.prompt}</Body>
              <Field label="Missing word" value={answer} onChange={write} />
              <Button
                label="Check review"
                disabled={busy}
                onPress={() =>
                  run(async () => {
                    const v = await api<{ message: string; due: string }>(
                      "/reviews/" + due.id,
                      "POST",
                      { prompt_id: due.prompt_id, answer },
                    );
                    setNotice(v.message + " Next review · " + v.due);
                    write("");
                    reload(version + 1);
                  })
                }
              />
            </Card>
          )}
          {notice && <Body>{notice}</Body>}
          {plan.tasks.map((t) => (
            <Card key={t.id}>
              <Body>
                {t.skill} · {t.minutes} min
                {t.done ? " · completed" : t.skipped ? " · skipped" : ""}
              </Body>
              <Body>{t.descriptor}</Body>
              <Button
                id={"daily-" + t.skill}
                label={
                  t.latest_attempt ? "Resume " + t.skill : "Start " + t.skill
                }
                onPress={() => openTask(t, plan.id)}
              />
              {t.skill === "speaking" && !t.done && !t.skipped && (
                <Button
                  secondary
                  label="Skip speaking today"
                  onPress={() =>
                    run(async () => {
                      await api("/daily-plans/" + plan.id + "/skip", "POST", {
                        task: t.id,
                      });
                      reload(version + 1);
                    })
                  }
                />
              )}
            </Card>
          ))}
        </>
      ) : (
        <Body>Preparing your daily plan…</Body>
      )}
      {status}
      <Button
        secondary
        label="History and progress"
        onPress={() => seeHistory(true)}
      />
      <Button secondary label="Learning preferences" onPress={settings} />
      <Button secondary label="Account and privacy" onPress={account} />
      <Button secondary label="Sign out" onPress={() => run(logout)} />
    </Page>
  );
}
function Timeline({ back }: { back: () => void }) {
  const [data, set] = useState<History | null>(null),
    [error, fail] = useState(""),
    [version, reload] = useState(0),
    [audio, setAudio] = useState(""),
    [comparison, compare] = useState<Sample[]>([]);
  const { run, status, busy } = useAction();
  useEffect(() => {
    let mounted = true;
    api<History>("/me/history")
      .then((v) => {
        if (mounted) {
          set(v);
          fail("");
        }
      })
      .catch((e) => {
        if (mounted) fail(e.message);
      });
    return () => {
      mounted = false;
    };
  }, [version]);
  return (
    <Page title="Learning history">
      {error && (
        <>
          <Body>{error}</Body>
          <Button label="Try again" onPress={() => reload(version + 1)} />
        </>
      )}
      {!data && !error && <Body>Loading evidence…</Body>}
      {data?.assessments.map((a) => (
        <Card key={a.id}>
          <Body>
            {a.learning_provider === "fixture"
              ? fixtureAssessmentNotice
              : "Assessment"}{" "}
            · {new Date(a.finished_at).toLocaleDateString()}
          </Body>
          {skills.map((s) => (
            <Body key={s}>
              {s} · {a.results[s].range?.join("–") ?? "Insufficient evidence"}
            </Body>
          ))}
        </Card>
      ))}
      {data?.patterns.map((p) => (
        <Body key={p.pattern}>
          {p.sources.length > 1 ? "Recurring pattern" : "Practice pattern"} ·{" "}
          {p.pattern.replaceAll("_", " ")} · review {p.due}
        </Body>
      ))}
      {data?.reviews.map((r) => (
        <Body key={r.prompt_id}>
          Reviewed {r.prompt_id.split(".")[0]?.replaceAll("_", " ")} ·{" "}
          {r.met ? "applied on a fresh prompt" : "scheduled for another review"}
        </Body>
      ))}
      {data?.samples.length === 0 && (
        <Body>Your completed responses and revisions will appear here.</Body>
      )}
      {comparison.length > 0 && (
        <Card>
          <Body>Compare your samples</Body>
          {comparison.map((s) => (
            <Body key={s.id}>
              {new Date(s.created_at).toLocaleDateString()} ·{" "}
              {s.response ||
                s.feedback?.transcript ||
                "No transcript available"}
              {s.feedback?.transcript_flagged_at ? " · transcript flagged" : ""}
            </Body>
          ))}
          <Button
            secondary
            label="Clear comparison"
            onPress={() => compare([])}
          />
        </Card>
      )}
      {data?.samples.map((a) => (
        <Card key={a.id}>
          {a.feedback?.transcript_flagged_at && (
            <Body>Learner flagged the original transcript.</Body>
          )}
          <Body>
            {a.skill} · {a.phase} ·{" "}
            {new Date(a.created_at).toLocaleDateString()}
          </Body>
          {a.prompt && <Body>{a.prompt}</Body>}
          <Body>{a.response || a.feedback?.transcript || a.state}</Body>
          {a.speech && <Measures value={a.speech} />}
          {["synthetic audio fixture", "on-device recognition"].includes(
            a.feedback?.transcript_source ?? "",
          ) &&
            !a.feedback?.transcript_flagged_at && (
              <Button
                secondary
                label="Flag inaccurate transcript"
                disabled={busy}
                onPress={() =>
                  run(async () => {
                    const flagged = await api<Sample>(
                      "/attempts/" + a.id + "/flag-transcript",
                      "POST",
                    );
                    compare((items) =>
                      items.map((item) => (item.id === a.id ? flagged : item)),
                    );
                    reload(version + 1);
                  })
                }
              />
            )}
          {!a.feedback?.transcript_flagged_at &&
            a.feedback?.issues.map((i) => (
              <Body key={i.excerpt}>
                {i.excerpt} → {i.correction}
              </Body>
            ))}
          <Button
            secondary
            label="Compare sample"
            onPress={() =>
              compare([...comparison.filter((s) => s.id !== a.id).slice(-1), a])
            }
          />
          {a.recording_id && (
            <>
              <Button
                secondary
                label="Load private recording"
                onPress={() =>
                  run(async () =>
                    setAudio(
                      (
                        await api<{ url: string }>(
                          "/recordings/" + a.recording_id + "/link",
                        )
                      ).url,
                    ),
                  )
                }
              />
              <Button
                secondary
                label="Delete this recording"
                onPress={() =>
                  Alert.alert(
                    "Delete the audio?",
                    "Your written practice and feedback will stay in history.",
                    [
                      { text: "Keep recording", style: "cancel" },
                      {
                        text: "Delete recording",
                        style: "destructive",
                        onPress: () =>
                          run(async () => {
                            await api(
                              "/recordings/" + a.recording_id,
                              "DELETE",
                            );
                            setAudio("");
                            reload(version + 1);
                          }),
                      },
                    ],
                  )
                }
              />
            </>
          )}
        </Card>
      ))}
      {audio && <Playback url={audio} label="Replay saved recording" />}
      {data?.cursor && (
        <Button
          secondary
          label="Older samples"
          onPress={() =>
            run(async () => {
              const h = await api<History>(
                "/me/history?cursor=" + encodeURIComponent(data.cursor!),
              );
              set({ ...h, samples: [...data.samples, ...h.samples] });
            })
          }
        />
      )}
      {status}
      <Button label="Return to Today" onPress={back} />
    </Page>
  );
}
