import React from "react";
import { render, screen, fireEvent } from "@testing-library/react-native";
import { Privacy } from "../src/features/Privacy";
import { Recorder } from "../src/features/Recorder";
import { api } from "../src/lib/api";
import { requestRecordingPermissionsAsync } from "expo-audio";
import Purchases from "react-native-purchases";
jest.mock("expo-notifications", () => ({
  getAllScheduledNotificationsAsync: async () => [],
}));
jest.mock("expo-sharing", () => ({}));
jest.mock("react-native-purchases", () => ({
  isConfigured: jest.fn(async () => false),
  configure: jest.fn(),
  getOfferings: jest.fn(),
  restorePurchases: jest.fn(),
}));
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
test.each([
  ["EXPO_PUBLIC_RC_TEST_KEY", "test_fixture"],
  ["EXPO_PUBLIC_RC_APPLE_SANDBOX_KEY", "appl_fixture"],
])(
  "sandbox restore works without any current offering using %s",
  async (name, key) => {
    const previous = process.env[name];
    process.env[name] = key;
    try {
      api.mockResolvedValue({
        account_id: "learner",
        mode: "sandbox",
        tier: "free",
        daily_allowance: 12,
        monthly_allowance: 90,
      });
      await render(<Privacy back={jest.fn()} deleted={jest.fn()} />);
      await fireEvent.press(
        await screen.findByRole("button", { name: "Restore access" }),
      );
      expect(
        await screen.findByText(/Loaded your server-verified access/),
      ).toBeOnTheScreen();
      expect(Purchases.configure).toHaveBeenCalledWith({
        apiKey: key,
        appUserID: "learner",
      });
      expect(Purchases.getOfferings).not.toHaveBeenCalled();
      expect(Purchases.restorePurchases).toHaveBeenCalled();
      expect(api).toHaveBeenLastCalledWith("/entitlements");
    } finally {
      if (previous === undefined) delete process.env[name];
      else process.env[name] = previous;
    }
  },
);
