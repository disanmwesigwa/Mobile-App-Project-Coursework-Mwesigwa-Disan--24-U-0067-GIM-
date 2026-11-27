import { Ionicons } from "@expo/vector-icons";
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
import { useAuth } from "../../src/context/auth-context";
import {
    getNotifications,
    markAllNotificationsRead,
    markNotificationRead,
} from "../../src/services/api";
import type { GulocovtNotification } from "../../src/types/models";
import { colors } from "../../src/utils/theme";

export default function NotificationsScreen() {
  const { user } = useAuth();
  const [notifications, setNotifications] = useState<GulocovtNotification[]>(
    [],
  );
  const [isLoading, setIsLoading] = useState(true);
  const [isMarkingAll, setIsMarkingAll] = useState(false);

  useEffect(() => {
    if (!user) return;
    getNotifications(user)
      .then(setNotifications)
      .catch((error: unknown) => {
        Alert.alert(
          "Notifications unavailable",
          error instanceof Error ? error.message : "Please try again.",
        );
      })
      .finally(() => setIsLoading(false));
  }, [user]);

  const unreadCount = notifications.filter((item) => !item.isRead).length;

  async function markAllRead() {
    if (!user || unreadCount === 0) return;
    setIsMarkingAll(true);
    try {
      await markAllNotificationsRead(user);
      setNotifications((current) =>
        current.map((item) => ({ ...item, isRead: true })),
      );
    } catch (error) {
      Alert.alert(
        "Could not update alerts",
        error instanceof Error ? error.message : "Please try again.",
      );
    } finally {
      setIsMarkingAll(false);
    }
  }

  async function markRead(id: string) {
    if (!user) return;
    try {
      await markNotificationRead(user, id);
      setNotifications((current) =>
        current.map((item) =>
          item.id === id ? { ...item, isRead: true } : item,
        ),
      );
    } catch (error) {
      Alert.alert(
        "Could not update alert",
        error instanceof Error ? error.message : "Please try again.",
      );
    }
  }

  return (
    <SafeAreaView edges={["top"]} style={styles.safeArea}>
      <ScrollView contentContainerStyle={styles.content}>
        <View style={styles.headingRow}>
          <View>
            <Text style={styles.eyebrow}>LOCAL GOVERNMENT ARCHIVE</Text>
            <Text style={styles.title}>Notifications</Text>
          </View>
          {unreadCount > 0 && (
            <Pressable
              accessibilityRole="button"
              disabled={isMarkingAll}
              onPress={markAllRead}
              style={styles.markAll}
            >
              {isMarkingAll ? (
                <ActivityIndicator color={colors.primary} size="small" />
              ) : (
                <Text style={styles.markAllText}>Mark all read</Text>
              )}
            </Pressable>
          )}
        </View>
        <Text style={styles.subtitle}>
          {unreadCount} unread alert{unreadCount === 1 ? "" : "s"}
        </Text>

        {isLoading ? (
          <ActivityIndicator color={colors.primary} style={styles.loader} />
        ) : notifications.length === 0 ? (
          <View style={styles.empty}>
            <Ionicons
              color={colors.textSecondary}
              name="notifications-off-outline"
              size={27}
            />
            <Text style={styles.emptyTitle}>You are all caught up</Text>
          </View>
        ) : (
          notifications.map((item) => {
            const isExpiry =
              item.type === "expiry_warning" || item.type === "expired";
            const icon =
              item.type === "expired"
                ? "alert-circle"
                : isExpiry
                  ? "time"
                  : "information-circle";
            return (
              <Pressable
                accessibilityRole="button"
                key={item.id}
                onPress={() => !item.isRead && markRead(item.id)}
                style={[styles.notification, !item.isRead && styles.unread]}
              >
                <View style={[styles.iconWrap, isExpiry && styles.expiryIcon]}>
                  <Ionicons
                    color={isExpiry ? colors.warning : colors.primary}
                    name={icon}
                    size={21}
                  />
                </View>
                <View style={styles.copy}>
                  <View style={styles.messageRow}>
                    <Text style={styles.message}>{item.message}</Text>
                    {!item.isRead && <View style={styles.unreadDot} />}
                  </View>
                  <Text style={styles.type}>
                    {item.type.replaceAll("_", " ")}
                  </Text>
                  <Text style={styles.time}>{item.createdAt.slice(0, 16)}</Text>
                </View>
                {!item.isRead && (
                  <Pressable
                    accessibilityLabel="Mark as read"
                    onPress={() => markRead(item.id)}
                    style={styles.actionIcon}
                  >
                    <Ionicons
                      color={colors.primary}
                      name="checkmark-circle-outline"
                      size={20}
                    />
                  </Pressable>
                )}
              </Pressable>
            );
          })
        )}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: colors.background },
  content: { padding: 20, paddingBottom: 40 },
  headingRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  eyebrow: {
    color: colors.textSecondary,
    fontSize: 10,
    fontWeight: "800",
    marginTop: 6,
  },
  title: { color: colors.text, fontSize: 28, fontWeight: "800", marginTop: 5 },
  subtitle: {
    color: colors.textSecondary,
    fontSize: 12,
    marginTop: 8,
    marginBottom: 16,
  },
  markAll: { minHeight: 36, justifyContent: "center", paddingHorizontal: 10 },
  markAllText: { color: colors.primary, fontSize: 11, fontWeight: "800" },
  loader: { marginTop: 34 },
  empty: { alignItems: "center", paddingVertical: 42 },
  emptyTitle: {
    color: colors.text,
    fontSize: 14,
    fontWeight: "700",
    marginTop: 10,
  },
  notification: {
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 8,
    padding: 13,
    marginBottom: 9,
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 10,
  },
  unread: { borderLeftWidth: 3, borderLeftColor: colors.primary },
  iconWrap: {
    width: 38,
    height: 38,
    backgroundColor: "#E8ECF3",
    borderRadius: 7,
    alignItems: "center",
    justifyContent: "center",
  },
  expiryIcon: { backgroundColor: "#FFF3D9" },
  copy: { flex: 1 },
  messageRow: { flexDirection: "row", alignItems: "flex-start", gap: 7 },
  message: {
    color: colors.text,
    fontSize: 13,
    fontWeight: "700",
    flex: 1,
    lineHeight: 18,
  },
  unreadDot: {
    width: 7,
    height: 7,
    borderRadius: 4,
    backgroundColor: colors.primary,
    marginTop: 5,
  },
  type: {
    color: colors.textSecondary,
    fontSize: 10,
    textTransform: "capitalize",
    marginTop: 5,
  },
  time: { color: colors.textSecondary, fontSize: 10, marginTop: 5 },
  actionIcon: { padding: 3 },
});
