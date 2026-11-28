import { useEffect, useRef, useState } from "react";
import {
  RecordingPresets,
  useAudioRecorder,
  useAudioRecorderState,
  requestRecordingPermissionsAsync,
  setAudioModeAsync,
} from "expo-audio";
import { File } from "expo-file-system";
import { randomUUID } from "expo-crypto";
import * as SecureStore from "expo-secure-store";
import { Button, Body, useAction } from "../components/UI";
import { api, base, sessionKey } from "../lib/api";
import { Playback } from "../components/Playback";
export function Recorder({
  enabled,
  onUploaded,
}: {
  enabled: boolean;
  onUploaded: (id: string) => void;
}) {
  return enabled ? (
    <Capture onUploaded={onUploaded} />
  ) : (
    <Body>
      Enable microphone and response processing in learning preferences to
      record. You can skip this task.
    </Body>
  );
}
function Capture({ onUploaded }: { onUploaded: (id: string) => void }) {
  const recorder = useAudioRecorder(RecordingPresets.HIGH_QUALITY),
    state = useAudioRecorderState(recorder);
  const [uri, setUri] = useState(""),
    [denied, setDenied] = useState(false);
  const files = useRef(new Set<string>()),
    request = useRef(""),
    { run, status, busy } = useAction();
  useEffect(() => {
    const owned = files.current;
    return () => {
      for (const u of owned) {
        try {
          new File(u).delete();
        } catch {
          /* Cache may already have expired. */
        }
      }
      void setAudioModeAsync({ allowsRecording: false }).catch(() => {});
    };
  }, []);
  async function start() {
    const permission = await requestRecordingPermissionsAsync();
    if (!permission.granted) {
      setDenied(true);
      return;
    }
    setDenied(false);
    await setAudioModeAsync({ allowsRecording: true, playsInSilentMode: true });
    await recorder.prepareToRecordAsync();
    setUri("");
    request.current = randomUUID();
    recorder.record({ forDuration: 90 });
    if (recorder.uri) files.current.add(recorder.uri);
  }
  async function stop() {
    if (recorder.isRecording) await recorder.stop();
    await setAudioModeAsync({
      allowsRecording: false,
      playsInSilentMode: true,
    });
    if (!recorder.uri)
      throw new Error("No recording available. Try recording again.");
    files.current.add(recorder.uri);
    setUri(recorder.uri);
  }
  async function upload() {
    const intent = await api<{ id: string; upload: string }>(
      "/recordings",
      "POST",
      { request_id: request.current },
    );
    const token = await SecureStore.getItemAsync(sessionKey);
    const form = new FormData();
    form.append("audio", {
      uri,
      name: "response.m4a",
      type: "audio/mp4",
    } as unknown as Blob);
    const result = await fetch(
      base.replace(/\/api\/v1\/?$/, "") + intent.upload,
      {
        method: "POST",
        headers: {
          Accept: "application/json",
          Authorization: "Bearer " + token,
        },
        body: form,
        signal: AbortSignal.timeout(30000),
      },
    );
    if (!result.ok)
      throw new Error(
        "Upload unavailable. Check permission, recording length and connection, then try again.",
      );
    onUploaded(intent.id);
  }
  return (
    <>
      {denied && (
        <Body>
          Microphone access is off. Enable it in iOS Settings, or leave this
          task unassessed.
        </Body>
      )}
      {status}
      {state.isRecording ? (
        <Button
          label="Stop recording"
          disabled={busy}
          onPress={() => run(stop)}
        />
      ) : (
        <Button
          secondary
          label={uri ? "Record again" : "Record a response"}
          disabled={busy}
          onPress={() => run(start)}
        />
      )}
      {!state.isRecording && !uri && recorder.uri && (
        <Button label="Review recording" onPress={() => run(stop)} />
      )}
      {uri && (
        <>
          <Playback url={uri} label="Replay my recording" />
          <Button
            label="Use this recording"
            disabled={busy}
            onPress={() => run(upload)}
          />
        </>
      )}
    </>
  );
}
