import { Ionicons } from "@expo/vector-icons";
import { useEffect, useState } from "react";
import {
    ActivityIndicator,
    Alert,
    Pressable,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { useAuth } from "../../src/context/auth-context";
import {
    createManagedUser,
    deleteManagedUser,
    getActivityLogs,
    getManagedUsers,
    runExpiryCheck,
    setManagedUserStatus,
} from "../../src/services/api";
import type { ActivityLog, ManagedUser } from "../../src/types/models";
import { colors } from "../../src/utils/theme";

const roles = ["viewer", "clerk", "head", "admin"] as const;

export default function UsersScreen() {
  const { user } = useAuth();
  const [users, setUsers] = useState<ManagedUser[]>([]);
  const [logs, setLogs] = useState<ActivityLog[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [isCheckingExpiry, setIsCheckingExpiry] = useState(false);
  const [fullName, setFullName] = useState("");
  const [username, setUsername] = useState("");
  const [email, setEmail] = useState("");
  const [department, setDepartment] = useState("");
  const [password, setPassword] = useState("");
  const [role, setRole] = useState<"admin" | "head" | "clerk" | "viewer">(
    "viewer",
  );

  useEffect(() => {
    if (!user || user.role !== "admin") {
      return;
    }
    Promise.all([getManagedUsers(user), getActivityLogs(user)])
      .then(([managedUsers, activity]) => {
        setUsers(managedUsers);
        setLogs(activity);
      })
      .catch((error: unknown) => {
        Alert.alert(
          "Administration unavailable",
          error instanceof Error ? error.message : "Please try again.",
        );
      })
      .finally(() => setIsLoading(false));
  }, [user]);

  async function submitUser() {
    if (!user || !fullName.trim() || !username.trim() || password.length < 8) {
      Alert.alert(
        "Check account details",
        "Name, username, and a password of at least 8 characters are required.",
      );
      return;
    }
    setIsSubmitting(true);
    try {
      await createManagedUser(user, {
        fullName: fullName.trim(),
        username: username.trim(),
        email: email.trim(),
        department: department.trim(),
        role,
        password,
      });
      const refreshed = await getManagedUsers(user);
      setUsers(refreshed);
      setFullName("");
      setUsername("");
      setEmail("");
      setDepartment("");
      setPassword("");
      setRole("viewer");
    } catch (error) {
      Alert.alert(
        "Could not create account",
        error instanceof Error ? error.message : "Please try again.",
      );
    } finally {
      setIsSubmitting(false);
    }
  }

  async function checkExpiry() {
    if (!user) return;
    setIsCheckingExpiry(true);
    try {
      const result = await runExpiryCheck(user);
      Alert.alert(
        "Expiry check complete",
        `${result.expiringCount} expiring · ${result.expiredCount} expired · ${result.notificationsCreated} new alerts`,
      );
      setLogs(await getActivityLogs(user));
    } catch (error) {
      Alert.alert(
        "Could not run expiry check",
        error instanceof Error ? error.message : "Please try again.",
      );
    } finally {
      setIsCheckingExpiry(false);
    }
  }

  function changeStatus(target: ManagedUser) {
    if (!user) return;
    const status = target.status === "active" ? "inactive" : "active";
    setManagedUserStatus(user, target.id, status)
      .then(() =>
        setUsers((current) =>
          current.map((item) =>
            item.id === target.id ? { ...item, status } : item,
          ),
        ),
      )
      .catch((error: unknown) =>
        Alert.alert(
          "Could not update account",
          error instanceof Error ? error.message : "Please try again.",
        ),
      );
  }

  function removeUser(target: ManagedUser) {
    if (!user) return;
    Alert.alert(
      "Remove account",
      `Remove ${target.firstName} ${target.lastName} from the document system?`,
      [
        { text: "Cancel", style: "cancel" },
        {
          text: "Remove",
          style: "destructive",
          onPress: () =>
            deleteManagedUser(user, target.id)
              .then(() =>
                setUsers((current) =>
                  current.filter((item) => item.id !== target.id),
                ),
              )
              .catch((error: unknown) =>
                Alert.alert(
                  "Could not remove account",
                  error instanceof Error ? error.message : "Please try again.",
                ),
              ),
        },
      ],
    );
  }

  if (user?.role !== "admin") {
    return (
      <SafeAreaView edges={["top"]} style={styles.safeArea}>
        <View style={styles.restricted}>
          <Ionicons
            color={colors.textSecondary}
            name="lock-closed-outline"
            size={27}
          />
          <Text style={styles.restrictedTitle}>Administrator access only</Text>
          <Text style={styles.restrictedText}>
            Your account does not have permission to manage staff.
          </Text>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView edges={["top"]} style={styles.safeArea}>
      <ScrollView contentContainerStyle={styles.content}>
        <Text style={styles.eyebrow}>SYSTEM ADMINISTRATION</Text>
        <Text style={styles.title}>Staff & activity</Text>
        <Text style={styles.subtitle}>
          {users.length} accounts in the records system
        </Text>

        <View style={styles.form}>
          <Text style={styles.sectionTitle}>Create staff account</Text>
          <TextInput
            onChangeText={setFullName}
            placeholder="Full name"
            placeholderTextColor={colors.textSecondary}
            style={styles.input}
            value={fullName}
          />
          <TextInput
            autoCapitalize="none"
            onChangeText={setUsername}
            placeholder="Username"
            placeholderTextColor={colors.textSecondary}
            style={styles.input}
            value={username}
          />
          <TextInput
            autoCapitalize="none"
            keyboardType="email-address"
            onChangeText={setEmail}
            placeholder="Email (optional)"
            placeholderTextColor={colors.textSecondary}
            style={styles.input}
            value={email}
          />
          <TextInput
            onChangeText={setDepartment}
            placeholder="Department (optional)"
            placeholderTextColor={colors.textSecondary}
            style={styles.input}
            value={department}
          />
          <Text style={styles.label}>Role</Text>
          <View style={styles.roleRow}>
            {roles.map((item) => (
              <Pressable
                key={item}
                onPress={() => setRole(item)}
                style={[
                  styles.roleOption,
                  role === item && styles.roleSelected,
                ]}
              >
                <Text
                  style={[
                    styles.roleText,
                    role === item && styles.roleTextSelected,
                  ]}
                >
                  {item}
                </Text>
              </Pressable>
            ))}
          </View>
          <TextInput
            autoCapitalize="none"
            onChangeText={setPassword}
            placeholder="Temporary password (8+ characters)"
            placeholderTextColor={colors.textSecondary}
            secureTextEntry
            style={styles.input}
            value={password}
          />
          <Pressable
            accessibilityRole="button"
            disabled={isSubmitting}
            onPress={submitUser}
            style={({ pressed }) => [
              styles.primaryButton,
              pressed && styles.pressed,
            ]}
          >
            {isSubmitting ? (
              <ActivityIndicator color="#FFFFFF" />
            ) : (
              <Text style={styles.primaryButtonText}>Create account</Text>
            )}
          </Pressable>
        </View>

        <Text style={styles.sectionTitle}>System users</Text>
        {isLoading ? (
          <ActivityIndicator color={colors.primary} style={styles.loader} />
        ) : (
          users.map((record) => (
            <View key={record.id} style={styles.userRow}>
              <View style={styles.avatar}>
                <Text style={styles.avatarText}>
                  {record.firstName[0]?.toUpperCase() ?? "?"}
                </Text>
              </View>
              <View style={styles.userCopy}>
                <Text style={styles.userName}>
                  {record.firstName} {record.lastName}
                </Text>
                <Text style={styles.userDetail}>
                  {record.username} · {record.role}
                </Text>
                <Text style={styles.userDetail}>
                  {record.department || record.email || "No department set"}
                </Text>
              </View>
              <View style={styles.userActions}>
                <Pressable
                  accessibilityLabel={`Set ${record.username} ${record.status === "active" ? "inactive" : "active"}`}
                  onPress={() => changeStatus(record)}
                  style={styles.iconButton}
                >
                  <Ionicons
                    color={
                      record.status === "active"
                        ? colors.success
                        : colors.textSecondary
                    }
                    name={
                      record.status === "active"
                        ? "checkmark-circle"
                        : "pause-circle-outline"
                    }
                    size={20}
                  />
                </Pressable>
                {record.id !== user.id && (
                  <Pressable
                    accessibilityLabel={`Remove ${record.username}`}
                    onPress={() => removeUser(record)}
                    style={styles.iconButton}
                  >
                    <Ionicons
                      color={colors.danger}
                      name="trash-outline"
                      size={18}
                    />
                  </Pressable>
                )}
              </View>
            </View>
          ))
        )}

        <View style={styles.activityHeader}>
          <Text style={[styles.sectionTitle, styles.activityTitle]}>
            Recent activity
          </Text>
          <Pressable
            accessibilityRole="button"
            disabled={isCheckingExpiry}
            onPress={checkExpiry}
            style={styles.expiryButton}
          >
            {isCheckingExpiry ? (
              <ActivityIndicator color={colors.primary} size="small" />
            ) : (
              <Text style={styles.expiryButtonText}>Check expiry</Text>
            )}
          </Pressable>
        </View>

        <Text style={[styles.sectionTitle, styles.activityTitle]}>
          Recent activity
        </Text>
        {logs.map((log) => (
          <View key={log.id} style={styles.logRow}>
            <Ionicons color={colors.primary} name="pulse-outline" size={17} />
            <View style={styles.logCopy}>
              <Text style={styles.logTitle}>
                {log.fullName || log.username} {log.action}{" "}
                {log.documentTitle ? `“${log.documentTitle}”` : ""}
              </Text>
              <Text style={styles.logTime}>{log.createdAt}</Text>
            </View>
          </View>
        ))}
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safeArea: { flex: 1, backgroundColor: colors.background },
  content: { padding: 20, paddingBottom: 40 },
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
    marginTop: 7,
    marginBottom: 17,
  },
  form: {
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 8,
    padding: 14,
    marginBottom: 22,
  },
  sectionTitle: {
    color: colors.text,
    fontSize: 15,
    fontWeight: "800",
    marginBottom: 10,
  },
  input: {
    minHeight: 42,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 7,
    paddingHorizontal: 10,
    color: colors.text,
    fontSize: 12,
    marginBottom: 8,
  },
  label: {
    color: colors.text,
    fontSize: 11,
    fontWeight: "800",
    marginBottom: 7,
  },
  roleRow: { flexDirection: "row", gap: 6, marginBottom: 10 },
  roleOption: {
    flex: 1,
    minHeight: 34,
    borderRadius: 6,
    borderWidth: 1,
    borderColor: colors.border,
    alignItems: "center",
    justifyContent: "center",
  },
  roleSelected: {
    backgroundColor: colors.primary,
    borderColor: colors.primary,
  },
  roleText: {
    color: colors.textSecondary,
    fontSize: 10,
    textTransform: "capitalize",
    fontWeight: "700",
  },
  roleTextSelected: { color: "#FFFFFF" },
  primaryButton: {
    minHeight: 44,
    borderRadius: 7,
    backgroundColor: colors.primary,
    alignItems: "center",
    justifyContent: "center",
    marginTop: 4,
  },
  primaryButtonText: { color: "#FFFFFF", fontSize: 12, fontWeight: "800" },
  pressed: { opacity: 0.8 },
  loader: { marginVertical: 18 },
  userRow: {
    flexDirection: "row",
    alignItems: "center",
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 8,
    padding: 11,
    marginBottom: 8,
  },
  avatar: {
    width: 37,
    height: 37,
    borderRadius: 7,
    backgroundColor: "#E8ECF3",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 9,
  },
  avatarText: { color: colors.primary, fontWeight: "800" },
  userCopy: { flex: 1 },
  userName: { color: colors.text, fontSize: 12, fontWeight: "800" },
  userDetail: {
    color: colors.textSecondary,
    fontSize: 10,
    marginTop: 3,
    textTransform: "capitalize",
  },
  userActions: { flexDirection: "row" },
  iconButton: {
    minWidth: 34,
    minHeight: 36,
    alignItems: "center",
    justifyContent: "center",
  },
  activityTitle: { marginTop: 18 },
  activityHeader: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  expiryButton: {
    minHeight: 36,
    justifyContent: "center",
    paddingHorizontal: 9,
    marginTop: 12,
  },
  expiryButtonText: { color: colors.primary, fontSize: 10, fontWeight: "800" },
  logRow: {
    minHeight: 47,
    borderBottomWidth: 1,
    borderBottomColor: colors.border,
    flexDirection: "row",
    alignItems: "center",
    gap: 9,
  },
  logCopy: { flex: 1 },
  logTitle: { color: colors.text, fontSize: 11, fontWeight: "600" },
  logTime: { color: colors.textSecondary, fontSize: 9, marginTop: 3 },
  restricted: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    padding: 30,
  },
  restrictedTitle: {
    color: colors.text,
    fontSize: 15,
    fontWeight: "800",
    marginTop: 12,
  },
  restrictedText: {
    color: colors.textSecondary,
    textAlign: "center",
    fontSize: 12,
    lineHeight: 18,
    marginTop: 7,
  },
});
