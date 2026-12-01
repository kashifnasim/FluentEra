import { useEffect, useRef, useState } from "react";
import { AppState } from "react-native";
import { randomUUID } from "expo-crypto";
import { Body, Button, Card, useAction } from "../components/UI";
import { Playback } from "../components/Playback";
import { speech, type SpeechObservation, type Tier } from "../lib/speech";

export function Measures({ value }: { value: SpeechObservation }) {
  const [expanded, expand] = useState(false);
  return (
    <Card>
      <Body>
        {value.duration.toFixed(1)} s recorded ·{" "}
        {value.speakingSeconds.toFixed(1)} s estimated voice activity
      </Body>
      {value.wordCount != null && (
        <Body>
          {value.wordCount} recognized words · {Math.round(value.wpm ?? 0)}{" "}
          words per minute across the recording
        </Body>
      )}
      <Body>
        {value.pauseDurations.length} internal pauses of at least 0.25 s ·
        longest {value.longestPause.toFixed(1)} s
      </Body>
      {Object.keys(value.fillers).length > 0 && (
        <Body>
          Possible fillers ·{" "}
          {Object.entries(value.fillers)
            .map(([w, n]) => w + " (" + n + ")")
            .join(", ")}
        </Body>
      )}
      {Object.keys(value.repetitions).length > 0 && (
        <Body>
          Repeated wording · {Object.keys(value.repetitions).join(", ")}
        </Body>
      )}
      <Body>
        Noise can resemble speech. Pauses can help listeners follow an idea.
      </Body>
      <Button
        secondary
        label={expanded ? "Hide timing details" : "Show timing details"}
        onPress={() => expand(!expanded)}
      />
      {expanded && (
        <>
          <Body>
            {value.engine === "apple-analyzer"
              ? "Apple SpeechAnalyzer"
              : value.engine === "apple-legacy"
                ? "Apple on-device compatibility recognizer"
                : "Acoustic timing only"}{" "}
            · {value.version}
          </Body>
          {value.speechToSilence != null && (
            <Body>
              Estimated voice activity to remaining time ·{" "}
              {value.speechToSilence.toFixed(2)} to 1
            </Body>
          )}
          {value.confidence != null && (
            <Body>
              Mean recognizer confidence · {value.confidence.toFixed(2)} on its
              0–1 scale
            </Body>
          )}
          {!!value.pauseDurations.length && (
            <Body>
              Internal pause lengths ·{" "}
              {value.pauseDurations.map((s) => s.toFixed(2) + " s").join(", ")}
            </Body>
          )}
          {value.segments.map((s, i) => (
            <Body key={i}>
              {s.start.toFixed(2)}–{s.end.toFixed(2)} s · {s.text}
            </Body>
          ))}
          <Body>
            Recognition can omit short fillers. Confidence describes the
            transcription, and varies by engine.
          </Body>
        </>
      )}
    </Card>
  );
}
export function Speak({ text, label }: { text: string; label: string }) {
  const { run, status } = useAction();
  useEffect(
    () => () => {
      void speech?.stopSpeech().catch(() => {});
    },
    [],
  );
  const native = speech;
  return native ? (
    <>
      {status}
      <Button
        secondary
        label={label}
        onPress={() => run(() => native.speak(text))}
      />
    </>
  ) : null;
}
export function Recorder({
  enabled,
  owner,
  onUse,
  offline = false,
  canSave = false,
}: {
  enabled: boolean;
  owner: string;
  onUse: (value: SpeechObservation) => Promise<void> | void;
  offline?: boolean;
  canSave?: boolean;
}) {
  const { run, status, busy } = useAction();
  const [clip, setClip] = useState(""),
    [value, setValue] = useState<SpeechObservation | null>(null);
  const [tier, setTier] = useState<Tier>("review"),
    [notice, notify] = useState("");
  const [caps, setCaps] = useState<{ engine: string; model: string } | null>(
    null,
  );
  const current = useRef(""),
    mounted = useRef(false);
  const discard = () => {
    const id = current.current;
    current.current = "";
    if (id) void speech?.discard(owner, id).catch(() => {});
  };
  useEffect(() => {
    mounted.current = true;
    let active = true;
    if (enabled)
      speech
        ?.capability()
        .then((v) => {
          if (active) setCaps(v);
        })
        .catch(() => {});
    const sub = AppState.addEventListener("change", (state) => {
      if (state === "background" && current.current) {
        const id = current.current;
        current.current = "";
        void speech?.discard(owner, id).catch(() => {});
        setClip("");
        setValue(null);
        notify("Recording interrupted. Record a new response.");
      }
    });
    return () => {
      mounted.current = false;
      active = false;
      sub.remove();
      const id = current.current;
      current.current = "";
      if (id) void speech?.discard(owner, id).catch(() => {});
    };
  }, [owner, enabled]);
  if (!enabled)
    return (
      <Body>
        Enable recording in learning preferences or skip this speaking task.
      </Body>
    );
  if (!speech || !owner)
    return (
      <Body>
        Local recording is unavailable in this build. You can skip this task.
      </Body>
    );
  const native = speech;
  async function record() {
    discard();
    setValue(null);
    setClip("");
    notify("");
    setTier("review");
    const id = randomUUID();
    current.current = id;
    try {
      const url = await native.begin(owner, id);
      if (!mounted.current || current.current !== id) {
        await native.discard(owner, id);
        return;
      }
      setClip(url);
    } catch (e) {
      if (current.current === id) current.current = "";
      throw e;
    }
  }
  async function finish() {
    const id = current.current;
    try {
      const result: SpeechObservation = JSON.parse(
        await native.finish(owner, id),
      );
      if (mounted.current && current.current === id) setValue(result);
    } catch (e) {
      discard();
      setClip("");
      setValue(null);
      throw e;
    }
  }
  async function use() {
    if (!value) return;
    if (current.current) {
      await native.retain(owner, current.current, tier);
      current.current = "";
      setClip("");
    }
    if (offline || value.transcript.trim()) await onUse(value);
    if (mounted.current) {
      setValue(null);
      notify(
        offline || !value.transcript.trim()
          ? "Local review finished."
          : "Transcript ready.",
      );
    }
  }
  return (
    <>
      {caps?.engine === "unavailable" && (
        <Body>
          English recognition is unavailable on this device. You can still
          record and review acoustic timing.
        </Body>
      )}
      {caps && ["downloadable", "downloading"].includes(caps.model) && (
        <Button
          secondary
          disabled={busy || !!clip}
          label="Install English speech model"
          onPress={() =>
            run(async () => {
              await native.install();
              setCaps(await native.capability());
            })
          }
        />
      )}
      {!clip && !value && (
        <Button
          disabled={busy}
          id="speech-record"
          label="Record a response"
          onPress={() => run(record)}
        />
      )}
      {clip && !value && (
        <Button
          disabled={busy}
          id="speech-finish"
          label="Finish recording and analyze locally"
          onPress={() => run(finish)}
        />
      )}
      {value && (
        <>
          {clip && <Playback url={clip} label="Replay my recording" />}
          <Body>
            {value.transcript || "No transcript available for this recording."}
          </Body>
          <Measures value={value} />
          {clip && (
            <>
              <Body>
                After this review ·{" "}
                {tier === "review"
                  ? "Delete recording"
                  : tier === "week"
                    ? "Keep seven days"
                    : "Keep until I delete it"}
              </Body>
              <Button
                secondary
                label="Delete after review"
                onPress={() => setTier("review")}
              />
              {(!offline || canSave) && (
                <>
                  <Button
                    secondary
                    label="Keep locally for seven days"
                    onPress={() => setTier("week")}
                  />
                  <Button
                    secondary
                    label="Keep this recording locally"
                    onPress={() => setTier("keep")}
                  />
                </>
              )}
            </>
          )}
          {!offline && !!value.transcript.trim() && (
            <Body>
              Check that these are the words you said. You can discard this take
              if the words changed. Continuing adds the transcript and
              measurements to your learning record. The audio stays on this
              device.
            </Body>
          )}
          <Button
            disabled={busy}
            label={
              offline || !value.transcript.trim()
                ? "Finish local review"
                : "Use transcript and measurements"
            }
            onPress={() => run(use)}
          />
        </>
      )}
      {(clip || value) && (
        <Button
          secondary
          label="Discard this take"
          onPress={() => {
            discard();
            setClip("");
            setValue(null);
          }}
        />
      )}
      {notice && <Body>{notice}</Body>}
      {status}
    </>
  );
}
