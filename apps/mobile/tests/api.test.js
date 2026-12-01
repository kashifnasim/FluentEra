import { api } from "../src/lib/api";

test("a canceled request gives the learner an actionable connection error", async () => {
  const request = jest
    .spyOn(global, "fetch")
    .mockRejectedValueOnce(new Error("Fetch request has been canceled"));
  try {
    await expect(api("/login", "POST", {})).rejects.toThrow(
      "Check your connection and try again.",
    );
    expect(request).toHaveBeenCalledTimes(1);
  } finally {
    request.mockRestore();
  }
});
