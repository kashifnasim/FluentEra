import React from "react";
import { render, screen, fireEvent } from "@testing-library/react-native";
import { Privacy } from "../src/features/Privacy";
import { Recorder } from "../src/features/Recorder";
import { api } from "../src/lib/api";
import { speech } from "../src/lib/speech";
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
test("owner access restores from the private server without a store offer", async () => {
  Purchases.restorePurchases.mockClear();
  api.mockResolvedValue({
    account_id: "owner",
    mode: "personal",
    tier: "owner",
    daily_allowance: 40,
    monthly_allowance: 700,
  });
  await render(<Privacy back={jest.fn()} deleted={jest.fn()} />);
  expect(await screen.findByText(/Owner access/)).toBeOnTheScreen();
  expect(
    screen.queryByRole("button", { name: "Try simulated Plus" }),
  ).toBeNull();
  expect(
    screen.queryByRole("button", { name: "Load test store offer" }),
  ).toBeNull();
  await fireEvent.press(screen.getByRole("button", { name: "Restore access" }));
  expect(Purchases.restorePurchases).not.toHaveBeenCalled();
  expect(api).toHaveBeenLastCalledWith("/entitlements");
});

test("withheld learner consent prevents invoking the native microphone", async () => {
  await render(<Recorder enabled={false} owner="learner" onUse={jest.fn()} />);
  expect(
    screen.queryByRole("button", { name: "Record a response" }),
  ).toBeNull();
  expect(speech.begin).not.toHaveBeenCalled();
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
test("successful server deletion signs out even when protected audio must be removed later", async () => {
  const { Alert } = require("react-native");
  const storage = require("expo-secure-store");
  const deleted = jest.fn(async () => {});
  storage.getItemAsync.mockResolvedValue(null);
  speech.erase.mockRejectedValueOnce(Error("File is currently protected"));
  api.mockImplementation(async (route) =>
    route === "/entitlements"
      ? {
          account_id: "learner",
          mode: "fixture",
          tier: "free",
          daily_allowance: 12,
          monthly_allowance: 90,
        }
      : undefined,
  );
  const confirm = jest
    .spyOn(Alert, "alert")
    .mockImplementation((_, __, actions) =>
      actions.find((action) => action.text === "Delete account").onPress(),
    );
  try {
    await render(
      <Privacy owner="learner" back={jest.fn()} deleted={deleted} />,
    );
    await fireEvent.changeText(
      await screen.findByLabelText("Passphrase for deletion"),
      "synthetic-pass",
    );
    await fireEvent.press(
      screen.getByRole("button", { name: "Delete my account" }),
    );
    await require("@testing-library/react-native").waitFor(() =>
      expect(deleted).toHaveBeenCalled(),
    );
    expect(api).toHaveBeenCalledWith("/me", "DELETE", {
      password: "synthetic-pass",
    });
    expect(storage.setItemAsync).toHaveBeenCalledWith(
      "fluentera.pendingAudioErase",
      JSON.stringify(["learner"]),
      expect.any(Object),
    );
  } finally {
    confirm.mockRestore();
  }
});
