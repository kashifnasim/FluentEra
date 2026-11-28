import React from "react";
import { render, screen, fireEvent } from "@testing-library/react-native";
import { Privacy } from "../src/features/Privacy";
import { Recorder } from "../src/features/Recorder";
import { api } from "../src/lib/api";
import { requestRecordingPermissionsAsync } from "expo-audio";
jest.mock("expo-notifications", () => ({
  getAllScheduledNotificationsAsync: async () => [],
}));
jest.mock("expo-sharing", () => ({}));
jest.mock("react-native-purchases", () => ({}));
jest.mock("../src/lib/api", () => ({
  api: jest.fn(),
  base: "http://127.0.0.1:8187/api/v1",
}));
test("fixture subscription and restore use the server entitlement", async () => {
  const free = {
    account_id: "learner",
    mode: "fixture",
    tier: "free",
    daily_allowance: 12,
    monthly_allowance: 90,
  };
  let subscribed = false;
  api.mockImplementation(async (route) => {
    if (route === "/billing/fixture") subscribed = true;
    return { ...free, tier: subscribed ? "subscriber" : "free" };
  });
  await render(<Privacy back={jest.fn()} deleted={jest.fn()} />);
  await fireEvent.press(
    await screen.findByRole("button", { name: "Try simulated Plus" }),
  );
  expect(await screen.findByText(/FluentEra Plus/)).toBeOnTheScreen();
  await fireEvent.press(screen.getByRole("button", { name: "Restore access" }));
  expect(api).toHaveBeenLastCalledWith("/entitlements");
  expect(
    screen.getByRole("button", { name: "Delete my account" }),
  ).toBeDisabled();
});
test("withheld learner consent prevents invoking the native microphone", async () => {
  await render(<Recorder enabled={false} onUploaded={jest.fn()} />);
  expect(
    screen.queryByRole("button", { name: "Record a response" }),
  ).toBeNull();
  expect(requestRecordingPermissionsAsync).not.toHaveBeenCalled();
});
