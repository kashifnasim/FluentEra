import { localOwner } from "../lib/local-owner";
import { LocalLibrary } from "../features/LocalLibrary";
import { useEffect, useState } from "react";
import { useRouter } from "expo-router";
import { randomUUID } from "expo-crypto";
import { Body, Button, Page, Toggle } from "../components/UI";
import { Recorder } from "../features/Recorder";

export default function OfflinePractice() {
  const router = useRouter();
  const [consented, consent] = useState(false),
    [owner] = useState(randomUUID);
  const [account, setAccount] = useState<string | null>(null),
    [ready, setReady] = useState(false),
    [libraryVersion, refreshLibrary] = useState(0);
  useEffect(() => {
    let active = true;
    localOwner()
      .then((id) => {
        if (active) setAccount(id);
      })
      .catch(() => {})
      .finally(() => {
        if (active) setReady(true);
      });
    return () => {
      active = false;
    };
  }, []);
  return (
    <Page title="Offline speaking practice">
      <Body>
        Record, replay and review a short response on this device. The default
        is deletion after review.
      </Body>
      <Toggle
        id="offline-consent"
        label="I am 18 or older and agree to record and analyze speech on this device"
        value={consented}
        onChange={consent}
      />
      {consented && ready && (
        <Recorder
          enabled
          offline
          canSave={!!account}
          owner={account ?? owner}
          onUse={() => refreshLibrary((v) => v + 1)}
        />
      )}
      {account && <LocalLibrary key={libraryVersion} owner={account} />}
      <Button
        secondary
        label="Leave offline practice"
        onPress={() =>
          router.canGoBack() ? router.back() : router.replace("/")
        }
      />
    </Page>
  );
}
