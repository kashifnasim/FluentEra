import * as SecureStore from "expo-secure-store";
export const base =
  process.env.EXPO_PUBLIC_API_URL ?? "http://127.0.0.1:8187/api/v1";
const endpoint = new URL(base);
if (
  endpoint.protocol !== "https:" &&
  !(
    endpoint.protocol === "http:" &&
    ["127.0.0.1", "localhost", "[::1]"].includes(endpoint.hostname)
  )
) {
  throw new Error("Use HTTPS for a non-loopback API address.");
}
export const sessionKey = "fluentera.session";
export type Profile = {
  learning_provider?: "fixture" | "openai";
  external_ai?: boolean;
  account_id: string;
  goal: string;
  interests: string | null;
  timezone: string;
  minutes: number;
  target: string;
  adult: boolean;
  microphone: boolean;
  ai: boolean;
  save_audio: boolean;
  consent_version: string | null;
};
export async function api<T>(
  route: string,
  method = "GET",
  body?: unknown,
): Promise<T> {
  const token = await SecureStore.getItemAsync(sessionKey);
  const response = await fetch(base + route, {
    method,
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(token ? { Authorization: "Bearer " + token } : {}),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
    signal: AbortSignal.timeout(20000),
  }).catch(() => {
    throw new Error(
      "Could not reach FluentEra. Check your connection and try again.",
    );
  });
  if (!response.ok) {
    const problem = await response.json().catch(() => ({}));
    const validation = Object.values(problem.errors ?? {}).flat()[0];
    throw new Error(
      typeof validation === "string"
        ? validation
        : (problem.message ?? "Connection interrupted. Please try again."),
    );
  }
  return response.status === 204 ? (undefined as T) : response.json();
}
