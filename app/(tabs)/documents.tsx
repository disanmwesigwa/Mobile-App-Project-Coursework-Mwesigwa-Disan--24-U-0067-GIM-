import { Ionicons } from "@expo/vector-icons";
import { useFocusEffect } from "expo-router";
import * as Sharing from "expo-sharing";
import { useCallback, useState } from "react";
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
    downloadDocument,
    getGulocovtDocuments,
    viewDocument,
} from "../../src/services/api";
import type { GulocovtDocument } from "../../src/types/models";
import { colors } from "../../src/utils/theme";

export default function DocumentsScreen() {
  const { user } = useAuth();
  const [documents, setDocuments] = useState<GulocovtDocument[]>([]);
  const [search, setSearch] = useState("");
  const [scope, setScope] = useState<"all" | "mine">("all");
  const [isLoading, setIsLoading] = useState(true);

  useFocusEffect(
    useCallback(() => {
      if (!user) return;
      let isFocused = true;
      const timer = setTimeout(
        () => {
          setIsLoading(true);
          getGulocovtDocuments(user, search, scope)
            .then((records) => {
              if (isFocused) setDocuments(records);
            })
            .catch((error: unknown) => {
              if (!isFocused) return;
              Alert.alert(
                "Documents unavailable",
                error instanceof Error ? error.message : "Please try again.",
              );
            })
            .finally(() => {
              if (isFocused) setIsLoading(false);
            });
        },
        search ? 250 : 0,
      );
      return () => {
        isFocused = false;
        clearTimeout(timer);
      };
    }, [search, scope, user]),
  );

  async function showDetails(document: GulocovtDocument) {
    if (!user) return;
    try {
      const record = await viewDocument(user, document.id);
      Alert.alert(
        record.title,
        [
          record.description,
          `Category: ${record.category || record.type || "Uncategorized"}`,
          `File: ${record.fileName}`,
          `Uploaded by: ${record.uploadedBy || "Unknown"}`,
          record.expiryDate
            ? `Expires: ${record.expiryDate}`
            : "No expiry date",
        ]
          .filter(Boolean)
          .join("\n"),
      );
    } catch (error) {
      Alert.alert(
        "Could not open document details",
        error instanceof Error ? error.message : "Please try again.",
      );
    }
  }

  async function openOrSaveDocument(document: GulocovtDocument) {
    if (!user) return;
    try {
      const file = await downloadDocument(user, document);
      if (await Sharing.isAvailableAsync()) {
        await Sharing.shareAsync(file.uri, {
          dialogTitle: `Open or save ${document.fileName}`,
          ...(file.mimeType ? { mimeType: file.mimeType } : {}),
        });
      } else {
        Alert.alert(
          "Document downloaded",
          `${document.fileName} is saved in this app's storage, but this device cannot open the share menu.`,
        );
      }
    } catch (error) {
      Alert.alert(
        "Download failed",
        error instanceof Error ? error.message : "Please try again.",
      );
    }
  }

  return (
    <SafeAreaView edges={["top"]} style={styles.safeArea}>
      <ScrollView contentContainerStyle={styles.content}>
        <Text style={styles.eyebrow}>LOCAL GOVERNMENT ARCHIVE</Text>
        <Text style={styles.title}>Documents</Text>
        <Text style={styles.subtitle}>
          Search records, review expiry dates, and see who filed each document.
        </Text>

        <View style={styles.searchBox}>
          <Ionicons color={colors.textSecondary} name="search" size={19} />
          <TextInput
            accessibilityLabel="Search documents"
            onChangeText={setSearch}
            placeholder="Title, type, description, filename"
            placeholderTextColor={colors.textSecondary}
            style={styles.searchInput}
            value={search}
          />
          {search.length > 0 && (
            <Pressable
              accessibilityLabel="Clear search"
              onPress={() => setSearch("")}
            >
              <Ionicons
                color={colors.textSecondary}
                name="close-circle"
                size={19}
              />
            </Pressable>
          )}
        </View>

        <View style={styles.toolbar}>
          <View style={styles.segment}>
            {(["all", "mine"] as const).map((item) => (
              <Pressable
                accessibilityRole="button"
                key={item}
                onPress={() => setScope(item)}
                style={[
                  styles.segmentOption,
                  scope === item && styles.segmentActive,
                ]}
              >
                <Text
                  style={[
                    styles.segmentText,
                    scope === item && styles.segmentTextActive,
                  ]}
                >
                  {item === "all" ? "All documents" : "Uploaded by me"}
                </Text>
              </Pressable>
            ))}
          </View>
          <Text style={styles.count}>{documents.length} records</Text>
        </View>

        {isLoading ? (
          <ActivityIndicator color={colors.primary} style={styles.loader} />
        ) : documents.length === 0 ? (
          <View style={styles.emptyState}>
            <Ionicons
              color={colors.textSecondary}
              name="documents-outline"
              size={27}
            />
            <Text style={styles.emptyTitle}>No matching documents</Text>
            <Text style={styles.emptyText}>
              Try another search or upload a record.
            </Text>
          </View>
        ) : (
          documents.map((document) => (
            <View key={document.id} style={styles.document}>
              <View style={styles.documentTop}>
                <View style={styles.fileIcon}>
                  <Ionicons
                    color={colors.primary}
                    name="document-text-outline"
                    size={21}
                  />
                </View>
                <View style={styles.documentCopy}>
                  <Text style={styles.documentTitle}>{document.title}</Text>
                  <Text style={styles.category}>
                    {document.category || document.type || "Uncategorized"}
                  </Text>
                </View>
                {document.isExpired && (
                  <View style={styles.expiredFlag}>
                    <Text style={styles.expiredText}>Expired</Text>
                  </View>
                )}
              </View>
              {!!document.description && (
                <Text numberOfLines={2} style={styles.description}>
                  {document.description}
                </Text>
              )}
              <View style={styles.separator} />
              <View style={styles.metadata}>
                <View style={styles.metaBlock}>
                  <Text style={styles.metaLabel}>FILE</Text>
                  <Text numberOfLines={1} style={styles.metaValue}>
                    {document.fileName}
                  </Text>
                </View>
                <View style={styles.metaBlock}>
                  <Text style={styles.metaLabel}>UPLOADED BY</Text>
                  <Text numberOfLines={1} style={styles.metaValue}>
                    {document.uploadedBy || "Unknown"}
                  </Text>
                </View>
              </View>
              <Text style={styles.dateLine}>
                Added {document.createdAt.slice(0, 10)}
                {document.expiryDate
                  ? `  ·  Expires ${document.expiryDate}`
                  : ""}
              </Text>
              <View style={styles.recordActions}>
                <Pressable
                  accessibilityRole="button"
                  onPress={() => showDetails(document)}
                  style={styles.recordAction}
                >
                  <Ionicons
                    color={colors.primary}
                    name="eye-outline"
                    size={16}
                  />
                  <Text style={styles.recordActionText}>Details</Text>
                </Pressable>
                <Pressable
                  accessibilityRole="button"
                  onPress={() => openOrSaveDocument(document)}
                  style={styles.recordAction}
                >
                  <Ionicons
                    color={colors.primary}
                    name="open-outline"
                    size={16}
                  />
                  <Text style={styles.recordActionText}>Open / save</Text>
                </Pressable>
              </View>
            </View>
          ))
        )}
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
  title: { color: colors.text, fontSize: 29, fontWeight: "800", marginTop: 5 },
  subtitle: {
    color: colors.textSecondary,
    fontSize: 13,
    lineHeight: 20,
    marginTop: 7,
    marginBottom: 18,
  },
  searchBox: {
    minHeight: 48,
    flexDirection: "row",
    alignItems: "center",
    gap: 9,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 8,
    paddingHorizontal: 12,
  },
  searchInput: {
    flex: 1,
    color: colors.text,
    fontSize: 13,
    paddingVertical: 10,
  },
  toolbar: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginVertical: 14,
  },
  segment: {
    flexDirection: "row",
    borderRadius: 8,
    padding: 3,
    backgroundColor: "#E6E9EF",
  },
  segmentOption: {
    minHeight: 34,
    justifyContent: "center",
    paddingHorizontal: 10,
    borderRadius: 6,
  },
  segmentActive: { backgroundColor: colors.surface },
  segmentText: { color: colors.textSecondary, fontSize: 11, fontWeight: "700" },
  segmentTextActive: { color: colors.primary },
  count: { color: colors.textSecondary, fontSize: 11 },
  loader: { marginTop: 35 },
  emptyState: { alignItems: "center", paddingVertical: 40 },
  emptyTitle: {
    color: colors.text,
    fontSize: 15,
    fontWeight: "700",
    marginTop: 10,
  },
  emptyText: { color: colors.textSecondary, fontSize: 12, marginTop: 5 },
  document: {
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 8,
    padding: 14,
    marginBottom: 10,
  },
  documentTop: { flexDirection: "row", alignItems: "center" },
  fileIcon: {
    width: 40,
    height: 40,
    borderRadius: 8,
    backgroundColor: "#E8ECF3",
    alignItems: "center",
    justifyContent: "center",
    marginRight: 10,
  },
  documentCopy: { flex: 1 },
  documentTitle: { color: colors.text, fontSize: 14, fontWeight: "800" },
  category: { color: colors.textSecondary, fontSize: 11, marginTop: 4 },
  expiredFlag: {
    backgroundColor: "#FCE8E7",
    paddingHorizontal: 8,
    paddingVertical: 5,
    borderRadius: 5,
  },
  expiredText: { color: colors.danger, fontSize: 10, fontWeight: "800" },
  description: {
    color: colors.textSecondary,
    fontSize: 12,
    lineHeight: 17,
    marginTop: 11,
  },
  separator: { height: 1, backgroundColor: colors.border, marginVertical: 12 },
  metadata: { flexDirection: "row", gap: 12 },
  metaBlock: { flex: 1 },
  metaLabel: { color: colors.textSecondary, fontSize: 9, fontWeight: "800" },
  metaValue: { color: colors.text, fontSize: 11, marginTop: 4 },
  dateLine: { color: colors.textSecondary, fontSize: 10, marginTop: 11 },
  recordActions: { flexDirection: "row", gap: 16, marginTop: 10 },
  recordAction: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    minHeight: 32,
  },
  recordActionText: { color: colors.primary, fontSize: 10, fontWeight: "800" },
});
