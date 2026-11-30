import { rememberLocalOwner } from "../lib/local-owner";
import { useState } from "react";
import * as SecureStore from "expo-secure-store";
import { api, sessionKey, type Profile } from "../lib/api";
import { Page, Body, Field, Toggle, Button, useAction } from "../components/UI";

export function SignIn({
  onLogin,
  openOffline,
}: {
  onLogin: (p: Profile) => void;
  openOffline?: () => void;
}) {
  const [email, setEmail] = useState(""),
    [password, setPassword] = useState(""),
    [code, setCode] = useState(""),
    [register, setRegister] = useState(false),
    [adult, setAdult] = useState(false),
    [sent, setSent] = useState(false);
  const { run, status, busy } = useAction();
  async function submit() {
    if (register) {
      await api("/register", "POST", { email, password, adult });
      setSent(true);
      setRegister(false);
      return;
    }
    const result = await api<{ token: string; profile: Profile }>(
      "/login",
      "POST",
      { email, password, code },
    );
    await SecureStore.setItemAsync(sessionKey, result.token, {
      keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY,
    });
    await rememberLocalOwner(result.token, result.profile.account_id).catch(
      () => {},
    );
    onLogin(result.profile);
  }
  return (
    <Page title={register ? "Create your account" : "Welcome back"}>
      <Body>
        English practice for adults. This local edition uses synthetic exercises
        and fixture coaching.
      </Body>
      <Field id="auth-email" label="Email" value={email} onChange={setEmail} />
      <Field
        id="auth-passphrase"
        label="Passphrase (12 or more characters)"
        secure
        value={password}
        onChange={setPassword}
      />
      {register ? (
        <Toggle label="I am 18 or older" value={adult} onChange={setAdult} />
      ) : (
        <Field
          label="Email code for first sign-in"
          value={code}
          onChange={setCode}
        />
      )}
      {sent && (
        <Body>
          Open the local development inbox and enter your verification code.
        </Body>
      )}
      {status}
      <Button
        label={register ? "Send verification code" : "Sign in"}
        disabled={busy}
        onPress={() => run(submit)}
      />
      <Button
        secondary
        label={
          register ? "Already registered? Sign in" : "Register or resend code"
        }
        onPress={() => setRegister(!register)}
      />
      {openOffline && (
        <Button
          secondary
          label="Offline speaking practice"
          onPress={openOffline}
        />
      )}
    </Page>
  );
}
export function Preferences({
  initial,
  onSave,
}: {
  initial: Profile;
  onSave: (p: Profile) => void;
}) {
  const [p, set] = useState({
    ...initial,
    timezone: initial.consent_version
      ? initial.timezone
      : Intl.DateTimeFormat().resolvedOptions().timeZone,
  });
  const { run, status, busy } = useAction();
  function edit<K extends keyof Profile>(key: K, value: Profile[K]) {
    set({ ...p, [key]: value });
  }
  return (
    <Page title="Your learning preferences">
      <Field
        label="What would you like to do in English?"
        value={p.goal}
        onChange={(v) => edit("goal", v)}
      />
      <Field
        label="Topics you enjoy"
        value={p.interests ?? ""}
        onChange={(v) => edit("interests", v)}
      />
      <Field
        label="Target CEFR level (A1–C2)"
        value={p.target}
        onChange={(v) => edit("target", v.toUpperCase())}
      />
      <Field
        label="Daily minutes (15, 20 or 30)"
        value={String(p.minutes || "")}
        onChange={(v) => edit("minutes", Number(v) || 0)}
      />
      <Field
        label="Time zone"
        value={p.timezone}
        onChange={(v) => edit("timezone", v)}
      />
      <Body>
        Your responses are private learning records. You can export or delete
        them. Audio stays on this device and is deleted after review unless you
        keep a take.{" "}
        {p.learning_provider === "openai"
          ? "The personal beta uses OpenAI for text coaching, independent task observations and new exercises."
          : "The fixture coach runs locally on the API server."}
      </Body>
      <Toggle
        label="I am 18 or older"
        value={p.adult}
        onChange={(v) => edit("adult", v)}
      />
      <Toggle
        label="Allow recording for speaking tasks"
        value={p.microphone}
        onChange={(v) => edit("microphone", v)}
      />
      <Toggle
        label="Allow AI processing of my responses"
        value={p.ai}
        onChange={(v) => edit("ai", v)}
      />
      {p.learning_provider === "openai" && (
        <>
          <Body>
            FluentEra sends your submitted text, relevant timing, goals and
            learning patterns to OpenAI. Audio stays on this device. Provider
            abuse-monitoring logs may retain content for up to 30 days. You can
            turn this off at any time.
          </Body>
          <Toggle
            label="Allow sending learning data to OpenAI"
            value={!!p.external_ai}
            onChange={(v) => edit("external_ai", v)}
          />
        </>
      )}
      {status}
      <Button
        label="Save preferences"
        disabled={busy}
        onPress={() =>
          run(async () => onSave(await api<Profile>("/me/profile", "PATCH", p)))
        }
      />
    </Page>
  );
}
