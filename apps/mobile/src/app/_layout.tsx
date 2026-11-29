import { useEffect } from "react";
import { AppState } from "react-native";
import { retryAudioErasure } from "../lib/audio-erasure";
import { speech } from "../lib/speech";
import { Stack } from "expo-router";
export default function Layout() {
  useEffect(() => {
    const clean = () => {
      void speech?.sweep().catch(() => {});
      void retryAudioErasure().catch(() => {});
    };
    clean();
    const sub = AppState.addEventListener("change", (state) => {
      if (state === "active") clean();
    });
    return () => sub.remove();
  }, []);
  return <Stack screenOptions={{ headerShown: false }} />;
}
