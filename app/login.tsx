import { useState } from "react";
import {
    ActivityIndicator,
    Alert,
    KeyboardAvoidingView,
    Platform,
    Pressable,
    StyleSheet,
    Text,
    TextInput,
    View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { useAuth } from "../src/context/auth-context";
import { colors } from "../src/utils/theme";

export default function LoginScreen() {
  const { signIn } = useAuth();
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);

  async function handleSignIn() {
    if (!username.trim() || !password) {
      Alert.alert("Missing details", "Enter your username and password.");
      return;
    }

    setIsSubmitting(true);
    try {
      await signIn(username, password);
    } catch (error) {
      Alert.alert(
        "Unable to sign in",
        error instanceof Error ? error.message : "Please try again.",
      );
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <SafeAreaView style={styles.safeArea}>
      <KeyboardAvoidingView
        behavior={Platform.OS === "ios" ? "padding" : undefined}
        style={styles.container}
      >
        <Text style={styles.eyebrow}>LOCAL GOVERNMENT DMS / STAFF ACCESS</Text>
        <Text style={styles.title}>Welcome back.</Text>
        <Text style={styles.subtitle}>
          Sign in with your government document system account.
        </Text>

        <View style={styles.form}>
          <Text style={styles.label}>Username or email</Text>
          <TextInput
            autoCapitalize="none"
            autoComplete="username"
            onChangeText={setUsername}
            placeholder="Username or email address"
            placeholderTextColor="#8A9792"
            style={styles.input}
            value={username}
          />
          <Text style={styles.label}>Password</Text>
          <TextInput
            autoCapitalize="none"
            autoComplete="current-password"
            onChangeText={setPassword}
            onSubmitEditing={handleSignIn}
            placeholder="Your password"
            placeholderTextColor="#8A9792"
            secureTextEntry
            style={styles.input}
            value={password}
          />
          <Pressable
            accessibilityRole="button"
            disabled={isSubmitting}
            onPress={handleSignIn}
            style={({ pressed }) => [styles.button, pressed && styles.pressed]}
          >
            {isSubmitting ? (
              <ActivityIndicator color="#FFFFFF" />
            ) : (
              <Text style={styles.buttonText}>Sign in securely</Text>
            )}
          </Pressable>
        </View>

        <View style={styles.footer}>
          <Text style={styles.footerText}>
            Access is limited to authorized personnel.
          </Text>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: colors.primary },
  container: {
    flex: 1,
    paddingHorizontal: 26,
    paddingTop: 50,
    paddingBottom: 20,
  },
  eyebrow: { color: colors.gold, fontSize: 11, fontWeight: "800" },
  title: {
    color: "#FFFFFF",
    fontSize: 34,
    lineHeight: 41,
    fontWeight: "800",
    marginTop: 16,
  },
  subtitle: { color: "#C9D9D2", fontSize: 15, lineHeight: 23, marginTop: 10 },
  form: {
    backgroundColor: colors.surface,
    borderRadius: 10,
    padding: 18,
    marginTop: 34,
  },
  label: {
    color: colors.text,
    fontSize: 13,
    fontWeight: "700",
    marginBottom: 8,
    marginTop: 4,
  },
  input: {
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 8,
    color: colors.text,
    fontSize: 16,
    paddingHorizontal: 13,
    paddingVertical: 13,
    marginBottom: 16,
  },
  button: {
    backgroundColor: colors.primary,
    borderRadius: 8,
    alignItems: "center",
    justifyContent: "center",
    minHeight: 50,
    marginTop: 4,
  },
  pressed: { opacity: 0.82 },
  buttonText: { color: "#FFFFFF", fontSize: 14, fontWeight: "800" },
  footer: { flex: 1, justifyContent: "flex-end" },
  footerText: { color: "#B9D3C8", fontSize: 12, textAlign: "center" },
});
