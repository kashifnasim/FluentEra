module.exports = {
  preset: "@react-native/jest-preset",
  transform: {
    "^.+\\.[jt]sx?$": [
      "babel-jest",
      { presets: ["module:@react-native/babel-preset"] },
    ],
  },
  testMatch: ["**/tests/**/*.test.js"],
  setupFilesAfterEnv: ["<rootDir>/tests/native.js"],
};
