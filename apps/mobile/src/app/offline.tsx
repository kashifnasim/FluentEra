import { useState } from "react";
import { useRouter } from "expo-router";
import { randomUUID } from "expo-crypto";
import { Body, Button, Page, Toggle } from "../components/UI";
import { Recorder } from "../features/Recorder";

export default function OfflinePractice() {
  const router = useRouter();
  const [consented, consent] = useState(false),
    [owner] = useState(randomUUID);
  return (
    <Page title="Offline speaking practice">
      <Body>
        Record, replay and review a short response on this device. Your
        recording is deleted when you finish or leave.
      </Body>
      <Toggle
        id="offline-consent"
        label="I am 18 or older and agree to record and analyze speech on this device"
        value={consented}
        onChange={consent}
      />
      {consented && <Recorder enabled offline owner={owner} onUse={() => {}} />}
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
