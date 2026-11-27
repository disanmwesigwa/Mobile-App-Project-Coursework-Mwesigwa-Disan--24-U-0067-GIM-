import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import { useEffect, useState } from "react";
import {
    ActivityIndicator,
    Alert,
    Pressable,
    ScrollView,
    StyleSheet,
    Text,
    View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { useAuth } from "../context/auth-context";
import { getDashboard } from "../services/api";
import type { DashboardData } from "../types/models";
import { colors } from "../utils/theme";

export default function HomeScreen() {
  const router = useRouter();
  const { user, signOut } = useAuth();
  const [dashboard, setDashboard] = useState<DashboardData | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    if (!user) return;
    getDashboard(user)
      .then(setDashboard)
      .catch((error: unknown) => {
        Alert.alert(
          "Dashboard unavailable",
          error instanceof Error ? error.message : "Please try again.",
        );
      })
      .finally(() => setIsLoading(false));
  }, [user]);

  const firstName = user?.firstName || user?.username || "Staff";
  const stats = dashboard?.stats;

  function confirmSignOut() {
    Alert.alert("Log out", "Are you sure you want to log out?", [
      { text: "Cancel", style: "cancel" },
      { text: "Log out", style: "destructive", onPress: () => void signOut() },
    ]);
  }

  return (
    <SafeAreaView edges={["top"]} style={styles.safeArea}>
      <ScrollView
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
      >
        <View style={styles.header}>
          <View style={styles.headerCopy}>
            <Text style={styles.overline}>
              LOCAL GOVERNMENT DOCUMENT MANAGEMENT
            </Text>
            <Text style={styles.greeting}>Welcome, {firstName}</Text>
            <Text style={styles.role}>
              {user?.role} access
              {user?.department ? ` · ${user.department}` : ""}
            </Text>
          </View>
          <Pressable
            accessibilityLabel="Sign out"
            accessibilityRole="button"
            onPress={confirmSignOut}
            style={({ pressed }) => [
              styles.signOutButton,
              pressed && styles.pressed,
            ]}
          >
            <Ionicons color={colors.primary} name="log-out-outline" size={18} />
            <Text style={styles.signOutText}>Log out</Text>
          </Pressable>
        </View>

        <View style={styles.banner}>
          <View style={styles.bannerIcon}>
            <Ionicons color={colors.gold} name="archive" size={23} />
          </View>
          <View style={styles.bannerCopy}>
            <Text style={styles.bannerTitle}>Central records workspace</Text>
            <Text style={styles.bannerText}>
              Documents, expiry monitoring, and staff activity.
            </Text>
          </View>
        </View>

        <View style={styles.sectionHeading}>
          <Text style={styles.sectionTitle}>Archive overview</Text>
          <Text style={styles.sectionMeta}>Live totals</Text>
        </View>
        {isLoading ? (
          <ActivityIndicator color={colors.primary} style={styles.loader} />
        ) : (
          <View style={styles.statsGrid}>
            <View style={styles.stat}>
              <Text style={styles.statNumber}>
                {stats?.totalDocuments ?? 0}
              </Text>
              <Text style={styles.statLabel}>Documents</Text>
            </View>
            <View style={styles.stat}>
              <Text style={[styles.statNumber, styles.warningNumber]}>
                {stats?.expiringSoon ?? 0}
              </Text>
              <Text style={styles.statLabel}>Expiring in 7 days</Text>
            </View>
            <View style={styles.stat}>
              <Text style={[styles.statNumber, styles.dangerNumber]}>
                {stats?.expiredDocuments ?? 0}
              </Text>
              <Text style={styles.statLabel}>Expired records</Text>
            </View>
            <View style={styles.stat}>
              <Text style={styles.statNumber}>
                {stats?.unreadNotifications ?? 0}
              </Text>
              <Text style={styles.statLabel}>Unread alerts</Text>
            </View>
          </View>
        )}

        <Text style={styles.sectionTitle}>Quick actions</Text>
        <View style={styles.actions}>
          <Pressable
            onPress={() => router.push("/(tabs)/upload")}
            style={styles.action}
          >
            <Ionicons
              color={colors.primary}
              name="cloud-upload-outline"
              size={21}
            />
            <Text style={styles.actionText}>Upload document</Text>
          </Pressable>
          <Pressable
            onPress={() => router.push("/(tabs)/documents")}
            style={styles.action}
          >
            <Ionicons color={colors.primary} name="search-outline" size={21} />
            <Text style={styles.actionText}>Search archive</Text>
          </Pressable>
        </View>

        <View style={styles.sectionHeading}>
          <Text style={styles.sectionTitle}>Recently added</Text>
          <Pressable onPress={() => router.push("/(tabs)/documents")}>
            <Text style={styles.link}>All documents</Text>
          </Pressable>
        </View>
        {dashboard?.recentDocuments.length ? (
          dashboard.recentDocuments.map((document) => (
            <View key={document.id} style={styles.documentRow}>
              <View style={styles.documentIcon}>
                <Ionicons
                  color={colors.primary}
                  name="document-text-outline"
                  size={20}
                />
              </View>
              <View style={styles.documentCopy}>
                <Text numberOfLines={1} style={styles.documentTitle}>
                  {document.title}
                </Text>
                <Text numberOfLines={1} style={styles.documentDetail}>
                  {document.category || document.type || "Uncategorized"} ·{" "}
                  {document.createdAt.slice(0, 10)}
                </Text>
              </View>
              {document.isExpired && (
                <Ionicons color={colors.danger} name="alert-circle" size={18} />
              )}
            </View>
          ))
        ) : !isLoading ? (
          <Text style={styles.emptyText}>No documents in the archive yet.</Text>
        ) : null}

        {user?.role === "admin" && (
          <Pressable
            onPress={() => router.push("/(tabs)/users")}
            style={styles.adminLink}
          >
            <Ionicons
              color={colors.primary}
              name="settings-outline"
              size={19}
            />
            <Text style={styles.adminLinkText}>Administration</Text>
            <Ionicons
              color={colors.textSecondary}
              name="chevron-forward"
              size={17}
            />
          </Pressable>
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: colors.background },
  content: { padding: 20, paddingBottom: 36 },
  header: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginBottom: 18,
  },
  headerCopy: { flex: 1, paddingRight: 8 },
  overline: { color: colors.textSecondary, fontSize: 9, fontWeight: "800" },
  greeting: {
    color: colors.text,
    fontSize: 23,
    fontWeight: "800",
    marginTop: 5,
  },
  role: {
    color: colors.textSecondary,
    fontSize: 11,
    textTransform: "capitalize",
    marginTop: 4,
  },
  signOutButton: {
    minHeight: 42,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.surface,
    paddingHorizontal: 11,
    flexDirection: "row",
    gap: 6,
    alignItems: "center",
    justifyContent: "center",
  },
  signOutText: { color: colors.primary, fontSize: 12, fontWeight: "800" },
  pressed: { opacity: 0.75 },
  banner: {
    backgroundColor: colors.primary,
    borderRadius: 8,
    padding: 14,
    flexDirection: "row",
    alignItems: "center",
    marginBottom: 23,
  },
  bannerIcon: {
    width: 40,
    height: 40,
    borderRadius: 7,
    backgroundColor: "#24447A",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 11,
  },
  bannerCopy: { flex: 1 },
  bannerTitle: { color: "#FFFFFF", fontSize: 13, fontWeight: "800" },
  bannerText: { color: "#D4DDEB", fontSize: 11, marginTop: 4, lineHeight: 16 },
  sectionHeading: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 10,
    marginTop: 4,
  },
  sectionTitle: {
    color: colors.text,
    fontSize: 16,
    fontWeight: "800",
    marginBottom: 10,
  },
  sectionMeta: { color: colors.textSecondary, fontSize: 10 },
  statsGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 9,
    marginBottom: 23,
  },
  stat: {
    width: "48%",
    minHeight: 85,
    backgroundColor: colors.surface,
    borderRadius: 8,
    padding: 12,
    borderWidth: 1,
    borderColor: colors.border,
  },
  statNumber: { color: colors.primary, fontSize: 23, fontWeight: "800" },
  warningNumber: { color: colors.warning },
  dangerNumber: { color: colors.danger },
  statLabel: { color: colors.textSecondary, fontSize: 10, marginTop: 5 },
  loader: { marginVertical: 18 },
  actions: { flexDirection: "row", gap: 9, marginBottom: 22 },
  action: {
    flex: 1,
    minHeight: 58,
    padding: 11,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.border,
    backgroundColor: colors.surface,
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  actionText: { flex: 1, color: colors.text, fontSize: 11, fontWeight: "700" },
  link: { color: colors.primary, fontSize: 11, fontWeight: "800" },
  documentRow: {
    minHeight: 61,
    backgroundColor: colors.surface,
    borderRadius: 8,
    padding: 10,
    marginBottom: 8,
    flexDirection: "row",
    alignItems: "center",
    borderWidth: 1,
    borderColor: colors.border,
  },
  documentIcon: {
    width: 37,
    height: 37,
    backgroundColor: "#E8ECF3",
    borderRadius: 7,
    alignItems: "center",
    justifyContent: "center",
    marginRight: 10,
  },
  documentCopy: { flex: 1 },
  documentTitle: { color: colors.text, fontSize: 12, fontWeight: "800" },
  documentDetail: { color: colors.textSecondary, fontSize: 10, marginTop: 4 },
  emptyText: { color: colors.textSecondary, fontSize: 12, marginVertical: 10 },
  adminLink: {
    minHeight: 48,
    borderTopWidth: 1,
    borderTopColor: colors.border,
    marginTop: 17,
    flexDirection: "row",
    alignItems: "center",
    gap: 9,
  },
  adminLinkText: {
    flex: 1,
    color: colors.primary,
    fontSize: 12,
    fontWeight: "800",
  },
});
