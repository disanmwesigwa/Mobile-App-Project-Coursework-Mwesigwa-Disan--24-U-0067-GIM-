import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import { Pressable, StyleSheet, Text, View } from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { colors } from "../src/utils/theme";

export default function WelcomeScreen() {
  const router = useRouter();

  return (
    <SafeAreaView style={styles.safeArea}>
      <View style={styles.container}>
        <View style={styles.brandRow}>
          <View style={styles.brandMark}>
            <Ionicons color={colors.primary} name="archive" size={27} />
          </View>
          <View>
            <Text style={styles.brandName}>LOCAL GOVERNMENT</Text>
            <Text style={styles.brandSub}>DOCUMENT MANAGEMENT SYSTEM</Text>
          </View>
        </View>

        <View style={styles.hero}>
          <Text style={styles.eyebrow}>LOCAL GOVERNMENT RECORDS</Text>
          <Text style={styles.title}>Every document, accounted for.</Text>
          <Text style={styles.subtitle}>
            A secure workspace for government files, expiry alerts, and the
            teams responsible for them.
          </Text>
          <View style={styles.rule} />
          <View style={styles.featureRow}>
            <Ionicons color={colors.gold} name="shield-checkmark" size={19} />
            <Text style={styles.featureText}>Role-based staff access</Text>
          </View>
          <View style={styles.featureRow}>
            <Ionicons color={colors.gold} name="time" size={19} />
            <Text style={styles.featureText}>Expiry and activity tracking</Text>
          </View>
          <View style={styles.featureRow}>
            <Ionicons color={colors.gold} name="cloud-upload" size={19} />
            <Text style={styles.featureText}>Central document archive</Text>
          </View>
        </View>

        <View style={styles.footer}>
          <Pressable
            accessibilityRole="button"
            onPress={() => router.push("./login")}
            style={({ pressed }) => [styles.button, pressed && styles.pressed]}
          >
            <Text style={styles.buttonText}>Sign in</Text>
            <Ionicons color={colors.primary} name="arrow-forward" size={19} />
          </Pressable>
          <Text style={styles.footerText}>AUTHORIZED PERSONNEL ONLY</Text>
        </View>
      </View>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: colors.primary },
  container: {
    flex: 1,
    paddingHorizontal: 26,
    paddingTop: 28,
    paddingBottom: 22,
  },
  brandRow: { flexDirection: "row", alignItems: "center", gap: 12 },
  brandMark: {
    width: 50,
    height: 50,
    borderRadius: 12,
    backgroundColor: colors.gold,
    alignItems: "center",
    justifyContent: "center",
  },
  brandName: { color: "#FFFFFF", fontSize: 16, fontWeight: "900" },
  brandSub: { color: "#B9D3C8", fontSize: 9, fontWeight: "800", marginTop: 3 },
  hero: { flex: 1, justifyContent: "center", paddingVertical: 34 },
  eyebrow: {
    color: colors.gold,
    fontSize: 12,
    fontWeight: "700",
    marginBottom: 16,
  },
  title: {
    color: "#FFFFFF",
    fontSize: 39,
    lineHeight: 46,
    fontWeight: "800",
    maxWidth: 360,
  },
  subtitle: {
    color: "#C9D9D2",
    fontSize: 15,
    lineHeight: 23,
    marginTop: 18,
    maxWidth: 340,
  },
  rule: { height: 1, backgroundColor: "#42665B", marginVertical: 25 },
  featureRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 11,
    marginTop: 13,
  },
  featureText: { color: "#E5EEE9", fontSize: 13, fontWeight: "600" },
  footer: { gap: 14 },
  button: {
    backgroundColor: colors.gold,
    borderRadius: 8,
    minHeight: 54,
    paddingHorizontal: 18,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  pressed: { opacity: 0.82 },
  buttonText: { color: colors.primary, fontSize: 15, fontWeight: "800" },
  footerText: {
    color: "#9FB9AE",
    fontSize: 9,
    fontWeight: "800",
    textAlign: "center",
  },
});
