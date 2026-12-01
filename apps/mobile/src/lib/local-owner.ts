import * as SecureStore from "expo-secure-store";
import { CryptoDigestAlgorithm, digestStringAsync } from "expo-crypto";
import { sessionKey } from "./api";

const ownerKey = "fluentera.localSpeechOwner";
export async function rememberLocalOwner(token: string, owner: string) {
  if (!owner) return;
  const session = await digestStringAsync(CryptoDigestAlgorithm.SHA256, token);
  await SecureStore.setItemAsync(ownerKey, JSON.stringify({ owner, session }), {
    keychainAccessible: SecureStore.WHEN_UNLOCKED_THIS_DEVICE_ONLY,
  });
}
export async function localOwner(): Promise<string | null> {
  const [token, record] = await Promise.all([
    SecureStore.getItemAsync(sessionKey),
    SecureStore.getItemAsync(ownerKey),
  ]);
  if (!token || !record) return null;
  const saved = JSON.parse(record);
  const session = await digestStringAsync(CryptoDigestAlgorithm.SHA256, token);
  return session === saved.session && typeof saved.owner === "string"
    ? saved.owner
    : null;
}
export function forgetLocalOwner() {
  return SecureStore.deleteItemAsync(ownerKey);
}
