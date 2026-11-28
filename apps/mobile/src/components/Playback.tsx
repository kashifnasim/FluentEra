import { useAudioPlayer } from "expo-audio";
import { Button, useAction } from "./UI";
import { base } from "../lib/api";
export function Playback({
  url,
  label = "Play passage",
}: {
  url: string;
  label?: string;
}) {
  const player = useAudioPlayer(
    url.startsWith("/") ? base.replace(/\/api\/v1\/?$/, "") + url : url,
  );
  const { run, status } = useAction();
  return (
    <>
      {status}
      <Button
        secondary
        label={label}
        onPress={() =>
          run(async () => {
            await player.seekTo(0);
            player.play();
          })
        }
      />
    </>
  );
}
