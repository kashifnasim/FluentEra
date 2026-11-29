import { useEffect } from "react";
import { AppState } from "react-native";
import * as SecureStore from "expo-secure-store";
import { speech } from "../lib/speech";
import { Stack } from "expo-router";
export default function Layout() {
  useEffect(() => {
    const clean = () => {
      void speech?.sweep().catch(() => {});
    };
    clean();
    void (async () => {
      const owner = await SecureStore.getItemAsync(
        "fluentera.pendingAudioErase",
      );
      if (owner && speech) {
        await speech.erase(owner, null);
        await SecureStore.deleteItemAsync("fluentera.pendingAudioErase");
      }
    })().catch(() => {});
    const sub = AppState.addEventListener("change", (state) => {
      if (state === "active") clean();
    });
    return () => sub.remove();
  }, []);
  return <Stack screenOptions={{ headerShown: false }} />;
}
