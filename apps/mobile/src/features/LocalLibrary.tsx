import { useEffect, useState } from "react";
import { Alert } from "react-native";
import { Button, Body, Card, useAction } from "../components/UI";
import { Playback } from "../components/Playback";
import { speech, type SavedClip } from "../lib/speech";

export function LocalLibrary({ owner }: { owner: string }) {
  const [clips, setClips] = useState<SavedClip[]>([]),
    [playing, play] = useState("");
  const [error, fail] = useState(""),
    [version, refresh] = useState(0);
  const { run, status } = useAction();
  useEffect(() => {
    let active = true;
    speech
      ?.saved(owner)
      .then((rows) => {
        if (active) {
          setClips(rows);
          fail("");
        }
      })
      .catch(() => {
        if (active) fail("Local recordings could not be opened.");
      });
    return () => {
      active = false;
    };
  }, [owner, version]);
  function erase(id: string | null) {
    Alert.alert(
      id ? "Delete this local recording?" : "Delete all local recordings?",
      "This removes saved audio on this device.",
      [
        { text: "Cancel", style: "cancel" },
        {
          text: "Delete",
          style: "destructive",
          onPress: () =>
            run(async () => {
              await speech?.erase(owner, id);
              play("");
              refresh((v) => v + 1);
            }),
        },
      ],
    );
  }
  return (
    <Card>
      <Body>Recordings on this iPhone</Body>
      {error && (
        <>
          <Body>{error}</Body>
          <Button
            secondary
            label="Reload local recordings"
            onPress={() => refresh((v) => v + 1)}
          />
        </>
      )}
      {!error && !clips.length && <Body>No saved recordings.</Body>}
      {clips.map((clip) => (
        <Card key={clip.id}>
          <Body>
            {new Date(clip.date).toLocaleString()} ·{" "}
            {clip.tier === "week" ? "Seven days" : "Kept for comparison"}
          </Body>
          {playing === clip.id ? (
            <Playback url={clip.uri} label="Play selected recording" />
          ) : (
            <Button
              secondary
              label="Select for playback"
              onPress={() => play(clip.id)}
            />
          )}
          <Button
            secondary
            label="Delete selected recording"
            onPress={() => erase(clip.id)}
          />
        </Card>
      ))}
      {!!clips.length && (
        <Button
          secondary
          label="Delete all saved recordings"
          onPress={() => erase(null)}
        />
      )}
      {status}
    </Card>
  );
}
