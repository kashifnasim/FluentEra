import * as SecureStore from "expo-secure-store";
import { speech } from "./speech";

const pendingKey = "fluentera.pendingAudioErase";
let previous: Promise<void> = Promise.resolve();

// Serialize foreground cleanup and account deletion so pending owners cannot overwrite each other.
export function retryAudioErasure(owner?: string): Promise<void> {
  const next = previous.then(async () => {
    const stored = await SecureStore.getItemAsync(pendingKey);
    // Earlier builds stored a single account UUID.
    const pending: string[] = stored?.startsWith("[")
      ? JSON.parse(stored)
      : stored
        ? [stored]
        : [];
    if (owner && !pending.includes(owner)) {
      pending.push(owner);
      await SecureStore.setItemAsync(pendingKey, JSON.stringify(pending), {
        keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY,
      });
    }
    if (!pending.length || !speech) return;
    const remaining: string[] = [];
    for (const id of pending) {
      try {
        await speech.erase(id, null);
      } catch {
        remaining.push(id);
      }
    }
    if (remaining.length) {
      if (remaining.length !== pending.length) {
        await SecureStore.setItemAsync(pendingKey, JSON.stringify(remaining), {
          keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY,
        });
      }
    } else await SecureStore.deleteItemAsync(pendingKey);
  });
  previous = next.catch(() => {});
  return next;
}
