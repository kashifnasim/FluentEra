import { useRouter } from "expo-router";
import { LocalLibrary } from "./LocalLibrary";
import { retryAudioErasure } from "../lib/audio-erasure";
import { useEffect, useState } from "react";
import { Alert, Linking, Platform } from "react-native";
import * as SecureStore from "expo-secure-store";
import * as Notifications from "expo-notifications";
import { File, Paths } from "expo-file-system";
import * as Sharing from "expo-sharing";
import { randomUUID } from "expo-crypto";
import Purchases, { type PurchasesPackage } from "react-native-purchases";
import { Page, Card, Body, Field, Button, useAction } from "../components/UI";
import { api, base, sessionKey } from "../lib/api";

type Entitlement = {
  account_id: string;
  mode: "fixture" | "sandbox" | "personal";
  tier: string;
  daily_allowance: number;
  monthly_allowance: number;
  expires_at: string | null;
};
const reminder = "fluentera.daily";
export async function cancelReminder() {
  await Notifications.cancelScheduledNotificationAsync(reminder);
}
async function enableReminder() {
  const access = await Notifications.requestPermissionsAsync();
  if (!access.granted)
    throw new Error(
      "Reminders are off. You can enable notifications in iOS Settings.",
    );
  await Notifications.scheduleNotificationAsync({
    identifier: reminder,
    content: {
      title: "FluentEra",
      body: "Your English practice is ready when you are.",
    },
    trigger: {
      type: Notifications.SchedulableTriggerInputTypes.DAILY,
      hour: 18,
      minute: 0,
    },
  });
}
async function configureSandbox(account: string) {
  const testKey = process.env.EXPO_PUBLIC_RC_TEST_KEY;
  const appleKey = process.env.EXPO_PUBLIC_RC_APPLE_SANDBOX_KEY;
  if (!__DEV__ || Platform.OS !== "ios")
    throw new Error("Sandbox billing requires an iOS development build.");
  const key = testKey || appleKey;
  if ((testKey && appleKey) || !key?.startsWith(testKey ? "test_" : "appl_"))
    throw new Error(
      "Configure one public RevenueCat key for the Test Store or Apple sandbox.",
    );
  if (await Purchases.isConfigured()) {
    if ((await Purchases.getAppUserID()) !== account)
      await Purchases.logIn(account);
  } else Purchases.configure({ apiKey: key, appUserID: account });
}
async function storePackage(account: string) {
  await configureSandbox(account);
  const options = await Purchases.getOfferings();
  const pack = options.current?.availablePackages.find(
    (p) => p.product.identifier === "fluentera_monthly",
  );
  if (!pack) throw new Error("Monthly test product is unavailable.");
  return pack;
}
export function Privacy({
  back,
  deleted,
  owner,
}: {
  back: () => void;
  deleted: () => Promise<void>;
  owner: string;
}) {
  const router = useRouter();
  const [ent, set] = useState<Entitlement | null>(null),
    [pack, setPack] = useState<PurchasesPackage | null>(null),
    [note, notify] = useState(""),
    [pass, password] = useState(""),
    [remind, setReminder] = useState(false),
    [failure, fail] = useState(""),
    [version, reload] = useState(0);
  const { run, status, busy } = useAction();
  useEffect(() => {
    let active = true;
    Promise.all([
      api<Entitlement>("/entitlements"),
      Notifications.getAllScheduledNotificationsAsync(),
    ])
      .then(([e, n]) => {
        if (active) {
          set(e);
          setReminder(n.some((v) => v.identifier === reminder));
          fail("");
        }
      })
      .catch((e) => {
        if (active) fail(e.message);
      });
    return () => {
      active = false;
    };
  }, [version]);
  async function exportData() {
    if (!(await Sharing.isAvailableAsync()))
      throw new Error("Sharing is unavailable on this device.");
    const token = await SecureStore.getItemAsync(sessionKey);
    const target = new File(Paths.cache, "fluentera-" + randomUUID() + ".json");
    try {
      await File.downloadFileAsync(base + "/me/export", target, {
        headers: { Authorization: "Bearer " + token },
      });
      await Sharing.shareAsync(target.uri, {
        mimeType: "application/json",
        dialogTitle: "Save your private learning export",
      });
    } finally {
      if (target.exists) target.delete();
    }
  }
  async function restore() {
    if (ent?.mode === "sandbox") {
      await configureSandbox(ent.account_id);
      await Purchases.restorePurchases();
    }
    set(await api<Entitlement>("/entitlements"));
    notify(
      "Loaded your server-verified access. Sandbox updates may take a moment.",
    );
  }
  return (
    <Page title="Account and privacy">
      {failure && (
        <>
          <Body>{failure}</Body>
          <Button label="Reload account" onPress={() => reload(version + 1)} />
        </>
      )}
      {ent && (
        <Card>
          <Body>
            {ent.tier === "owner"
              ? "Owner access"
              : ent.tier === "subscriber"
                ? "FluentEra Plus"
                : "Free preview"}{" "}
            ·{" "}
            {ent.mode === "fixture"
              ? "local billing simulation"
              : ent.mode === "personal"
                ? "personal beta"
                : "sandbox store"}
          </Body>
          <Body>
            {ent.daily_allowance} practice responses per UTC day, up to{" "}
            {ent.monthly_allowance} per month. The diagnostic is included.
          </Body>
          {ent.mode === "fixture" ? (
            <>
              <Body>
                Simulated monthly plan ·{" "}
                {new Intl.NumberFormat(undefined, {
                  style: "currency",
                  currency: "USD",
                }).format(9.99)}{" "}
                USD. No charge or renewal.
              </Body>
              <Button
                label={
                  ent.tier === "subscriber"
                    ? "End simulated plan"
                    : "Try simulated Plus"
                }
                disabled={busy}
                onPress={() =>
                  run(async () =>
                    set(
                      await api<Entitlement>("/billing/fixture", "POST", {
                        action: ent.tier === "subscriber" ? "end" : "subscribe",
                        request_id: randomUUID(),
                      }),
                    ),
                  )
                }
              />
            </>
          ) : ent.mode === "sandbox" ? (
            <>
              <Body>
                Monthly sandbox subscription. Manage renewal and cancellation in
                your test store account. Access follows the verified store
                event.
              </Body>
              <Button
                label="Load test store offer"
                onPress={() =>
                  run(async () => setPack(await storePackage(ent.account_id)))
                }
              />
              {pack && (
                <Button
                  label={
                    "Start monthly test subscription · " +
                    pack.product.priceString
                  }
                  onPress={() =>
                    run(async () => {
                      await Purchases.purchasePackage(pack);
                      set(await api<Entitlement>("/entitlements"));
                      notify(
                        "Test purchase completed. Server verification may take a moment.",
                      );
                    })
                  }
                />
              )}
              <Button
                secondary
                label="Manage store subscription"
                onPress={() =>
                  run(async () => {
                    await Linking.openURL(
                      "https://apps.apple.com/account/subscriptions",
                    );
                  })
                }
              />
            </>
          ) : null}
          <Button
            secondary
            label="Restore access"
            onPress={() => run(restore)}
          />
        </Card>
      )}
      <Button
        secondary
        label={
          remind
            ? "Turn off daily reminder"
            : "Remind me at 6 pm on this device"
        }
        onPress={() =>
          run(async () => {
            if (remind) await cancelReminder();
            else await enableReminder();
            setReminder(!remind);
          })
        }
      />
      <Button
        secondary
        label="Offline speaking practice"
        onPress={() => router.push("/offline")}
      />
      <LocalLibrary owner={owner} />
      <Body>
        You can erase your submitted speaking history separately or delete all
        learning records with your account. Your export includes those records
        and any historical server recordings. New audio stays on this iPhone.
        Anyone with a copy can read it. Account deletion removes this account’s
        active records and revokes access.
      </Body>
      <Button label="Export my learning data" onPress={() => run(exportData)} />
      <Field
        secure
        label="Passphrase for deletion"
        value={pass}
        onChange={password}
      />
      <Button
        secondary
        label="Erase server speaking history"
        disabled={!pass || busy}
        onPress={() =>
          Alert.alert(
            "Erase speaking history?",
            "Remove submitted speech transcripts, measurements, feedback and speaking estimates. Your other skills and local recordings are kept.",
            [
              { text: "Cancel", style: "cancel" },
              {
                text: "Erase",
                style: "destructive",
                onPress: () =>
                  run(async () => {
                    await api("/me/speech", "DELETE", { password: pass });
                    password("");
                    notify("Server speaking history erased.");
                  }),
              },
            ],
          )
        }
      />
      <Button
        secondary
        label="Delete my account"
        disabled={!pass || busy}
        onPress={() =>
          Alert.alert(
            "Permanently delete this account?",
            "This removes your learning history and recordings. Save an export first if you need one.",
            [
              { text: "Keep account", style: "cancel" },
              {
                text: "Delete account",
                style: "destructive",
                onPress: () =>
                  run(async () => {
                    await api("/me", "DELETE", { password: pass });
                    try {
                      await retryAudioErasure(owner);
                    } finally {
                      await deleted();
                    }
                  }),
              },
            ],
          )
        }
      />
      <Body>
        For help with a local fixture session, contact your beta organizer with
        the screen name and time of the problem. Keep learner responses and
        recordings private.
      </Body>
      {note && <Body>{note}</Body>}
      {status}
      <Button secondary label="Return to Today" onPress={back} />
    </Page>
  );
}
