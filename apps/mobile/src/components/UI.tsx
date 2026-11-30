import { useRef, useState } from "react";
import {
  Keyboard,
  Pressable,
  Text,
  TextInput,
  View,
  StyleSheet,
  ScrollView,
  ActivityIndicator,
  Switch,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import type { ReactNode } from "react";

const ink = "#192d2c",
  teal = "#205b50",
  paper = "#f8f6ef";
export function Page({
  title,
  children,
}: {
  title: string;
  children: ReactNode;
}) {
  return (
    <SafeAreaView style={{ flex: 1, backgroundColor: paper }}>
      <ScrollView
        automaticallyAdjustKeyboardInsets
        keyboardDismissMode="on-drag"
        keyboardShouldPersistTaps="handled"
        contentContainerStyle={s.page}
      >
        <Text style={s.brand}>FluentEra</Text>
        <Text accessibilityRole="header" style={s.title}>
          {title}
        </Text>
        {children}
      </ScrollView>
    </SafeAreaView>
  );
}
export function Body({ children }: { children: ReactNode }) {
  return <Text style={s.body}>{children}</Text>;
}
export function Heading({ children }: { children: ReactNode }) {
  return (
    <Text accessibilityRole="header" style={[s.body, { fontWeight: "700" }]}>
      {children}
    </Text>
  );
}
export function Card({ children }: { children: ReactNode }) {
  return <View style={s.card}>{children}</View>;
}
export function Button({
  id,
  label,
  onPress,
  secondary = false,
  disabled = false,
}: {
  id?: string;
  label: string;
  onPress: () => void;
  secondary?: boolean;
  disabled?: boolean;
}) {
  return (
    <Pressable
      testID={id}
      accessibilityLabel={label}
      accessibilityRole="button"
      accessibilityState={{ disabled }}
      disabled={disabled}
      onPress={onPress}
      style={({ pressed }) => [
        s.button,
        secondary && s.secondary,
        (pressed || disabled) && { opacity: 0.65 },
      ]}
    >
      <Text style={[s.buttonText, secondary && { color: teal }]}>{label}</Text>
    </Pressable>
  );
}
export function Field({
  id,
  label,
  value,
  onChange,
  secure = false,
  multiline = false,
}: {
  id?: string;
  label: string;
  value: string;
  onChange: (v: string) => void;
  secure?: boolean;
  multiline?: boolean;
}) {
  const [focused, setFocused] = useState(false);
  return (
    <View style={{ gap: 5 }}>
      <View style={multiline && s.fieldHeading}>
        <Text style={[s.label, multiline && { flex: 1 }]}>{label}</Text>
        {multiline && focused && (
          <Pressable
            accessibilityLabel="Done editing"
            accessibilityRole="button"
            testID={id ? id + "-done" : undefined}
            style={s.editDone}
            onPress={() => {
              Keyboard.dismiss();
              setFocused(false);
            }}
          >
            <Text style={[s.label, { color: teal }]}>Done editing</Text>
          </Pressable>
        )}
      </View>
      <TextInput
        testID={id}
        accessibilityLabel={label}
        style={[s.field, multiline && { minHeight: 104 }]}
        value={value}
        onChangeText={onChange}
        onFocus={multiline ? () => setFocused(true) : undefined}
        onBlur={multiline ? () => setFocused(false) : undefined}
        autoCapitalize={multiline ? "sentences" : "none"}
        autoCorrect={multiline}
        secureTextEntry={secure}
        multiline={multiline}
      />
    </View>
  );
}
export function Toggle({
  id,
  label,
  value,
  onChange,
}: {
  label: string;
  value: boolean;
  onChange: (v: boolean) => void;
  id?: string;
}) {
  return (
    <View style={s.row}>
      <Text style={[s.body, { flex: 1 }]}>{label}</Text>
      <Switch
        testID={id}
        accessibilityLabel={label}
        value={value}
        onValueChange={onChange}
      />
    </View>
  );
}
export function useAction() {
  const lock = useRef(false);
  const [busy, setBusy] = useState(false),
    [error, setError] = useState("");
  async function run(action: () => Promise<void>) {
    if (lock.current) return;
    lock.current = true;
    setBusy(true);
    setError("");
    try {
      await action();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Please try again.");
    } finally {
      lock.current = false;
      setBusy(false);
    }
  }
  const status = busy ? (
    <ActivityIndicator accessibilityLabel="Working" color={teal} />
  ) : error ? (
    <Text accessibilityRole="alert" style={{ color: "#882f23" }}>
      {error}
    </Text>
  ) : null;
  return { run, busy, status };
}
const s = StyleSheet.create({
  page: {
    padding: 24,
    gap: 16,
    width: "100%",
    maxWidth: 600,
    alignSelf: "center",
    paddingBottom: 50,
  },
  brand: { fontSize: 17, fontWeight: "700", color: teal, letterSpacing: 0.7 },
  title: { fontFamily: "Georgia", fontSize: 38, color: ink, lineHeight: 46 },
  body: { fontSize: 17, lineHeight: 25, color: ink },
  label: { fontSize: 15, fontWeight: "600", color: ink },
  card: { backgroundColor: "#eaf0e8", borderRadius: 16, padding: 18, gap: 12 },
  button: {
    minHeight: 48,
    borderRadius: 12,
    paddingHorizontal: 18,
    paddingVertical: 13,
    justifyContent: "center",
    alignItems: "center",
    backgroundColor: teal,
  },
  secondary: { backgroundColor: "#e4ebe4" },
  buttonText: { color: "white", fontSize: 16, fontWeight: "600" },
  fieldHeading: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    minHeight: 48,
  },
  editDone: {
    minHeight: 48,
    paddingHorizontal: 12,
    justifyContent: "center",
    borderRadius: 12,
    backgroundColor: "#e4ebe4",
  },
  field: {
    backgroundColor: "white",
    borderWidth: 1,
    borderColor: "#83958c",
    borderRadius: 10,
    padding: 12,
    minHeight: 48,
    color: ink,
    fontSize: 17,
  },
  row: { flexDirection: "row", alignItems: "center", gap: 12, minHeight: 48 },
});
