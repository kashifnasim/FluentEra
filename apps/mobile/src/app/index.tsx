import { forgetLocalOwner, rememberLocalOwner } from "../lib/local-owner";
import { useRouter } from "expo-router";
import { useEffect, useState } from "react";
import * as SecureStore from "expo-secure-store";
import { api, sessionKey, type Profile } from "../lib/api";
import { SignIn, Preferences } from "../features/Account";
import { Page, Body, Button, useAction } from "../components/UI";
import { Diagnostic, type Run } from "../features/Diagnostic";
import { Today } from "../features/Today";
import { Session, type Task } from "../features/Practice";
import { Privacy, cancelReminder } from "../features/Privacy";
export default function Home() {
  const router = useRouter();
  const [privacy, setPrivacy] = useState(false);
  async function clearSession() {
    await SecureStore.deleteItemAsync(sessionKey);
    await forgetLocalOwner().catch(() => {});
    setPrivacy(false);
    setProfile(null);
    await cancelReminder();
  }
  const [plan, setPlan] = useState("");
  const [task, setTask] = useState<Task | null>(null);
  const [diagnostic, setDiagnostic] = useState<Run | null>(null);
  const [p, setProfile] = useState<Profile | null>(null),
    [editing, setEditing] = useState(false),
    [loading, setLoading] = useState(true),
    [loadError, setLoadError] = useState("");
  const { run, status } = useAction();
  const [reload, requestReload] = useState(0);
  useEffect(() => {
    let active = true;
    async function load() {
      const token = await SecureStore.getItemAsync(sessionKey);
      if (!token) return null;
      const profile = await api<Profile>("/me/profile");
      if (active)
        await rememberLocalOwner(token, profile.account_id).catch(() => {});
      return profile;
    }
    load()
      .then((value) => {
        if (active) {
          setProfile(value);
          setLoadError("");
        }
      })
      .catch((e) => {
        if (active) setLoadError(e.message);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, [reload]);
  if (loading || loadError)
    return (
      <Page title="Opening your workspace">
        <Body>{loadError || "Loading your preferences…"}</Body>
        {loadError && (
          <>
            <Button
              secondary
              label="Offline speaking practice"
              onPress={() => router.push("/offline")}
            />
            <Button
              label="Try again"
              onPress={() => {
                setLoading(true);
                requestReload(reload + 1);
              }}
            />
            <Button
              secondary
              label="Sign in again"
              onPress={() =>
                run(async () => {
                  await SecureStore.deleteItemAsync(sessionKey);
                  await forgetLocalOwner().catch(() => {});
                  setLoadError("");
                  setProfile(null);
                })
              }
            />
            {status}
          </>
        )}
      </Page>
    );
  if (!p)
    return (
      <SignIn
        onLogin={setProfile}
        openOffline={() => router.push("/offline")}
      />
    );
  if (editing || !p.consent_version)
    return (
      <Preferences
        initial={p}
        onSave={(v) => {
          setProfile(v);
          setEditing(false);
        }}
      />
    );
  if (privacy)
    return (
      <Privacy
        owner={p.account_id}
        back={() => setPrivacy(false)}
        deleted={clearSession}
      />
    );
  const processingEnabled = p.ai && (p.learning_provider !== "openai" || !!p.external_ai);
  const consentHint = p.learning_provider === "openai"
    ? "Enable AI processing and allow sending learning data to OpenAI in learning preferences."
    : "Enable AI processing of your responses in learning preferences.";
  if (task)
    return (
      <Session
        owner={p.account_id}
        processingEnabled={processingEnabled}
        consentHint={consentHint}
        recordingEnabled={p.microphone && processingEnabled}
        task={task}
        plan={plan}
        back={() => setTask(null)}
      />
    );
  if (diagnostic)
    return (
      <Diagnostic
        processingEnabled={processingEnabled}
        consentHint={consentHint}
        owner={p.account_id}
        recordingEnabled={p.microphone && processingEnabled}
        initial={diagnostic}
        back={() => setDiagnostic(null)}
      />
    );
  return (
    <Today
      profile={p}
      openTask={(t, id) => {
        setTask(t);
        setPlan(id);
      }}
      assess={setDiagnostic}
      settings={() => setEditing(true)}
      account={() => setPrivacy(true)}
      logout={async () => {
        await api("/logout", "POST");
        await clearSession();
      }}
    />
  );
}
