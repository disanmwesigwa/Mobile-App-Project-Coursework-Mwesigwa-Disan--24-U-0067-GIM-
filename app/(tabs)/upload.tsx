import { Ionicons } from "@expo/vector-icons";
import * as DocumentPicker from "expo-document-picker";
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
    getCategories,
    uploadDocument,
    type UploadAsset,
} from "../../src/services/api";
import type { DocumentCategory } from "../../src/types/models";
import { colors } from "../../src/utils/theme";

const MAX_UPLOAD_BYTES = 20 * 1024 * 1024;

export default function UploadScreen() {
  const { user } = useAuth();
  const [categories, setCategories] = useState<DocumentCategory[]>([]);
  const [title, setTitle] = useState("");
  const [description, setDescription] = useState("");
  const [documentType, setDocumentType] = useState("");
  const [categoryId, setCategoryId] = useState("");
  const [expiryDate, setExpiryDate] = useState("");
  const [asset, setAsset] = useState<UploadAsset | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    if (!user) return;
    getCategories(user)
      .then(setCategories)
      .catch((error: unknown) => {
        Alert.alert(
          "Categories unavailable",
          error instanceof Error ? error.message : "Please try again.",
        );
      });
  }, [user]);

  async function chooseFile() {
    try {
      const result = await DocumentPicker.getDocumentAsync({
        type: "*/*",
        copyToCacheDirectory: true,
        multiple: false,
      });
      if (!result.canceled) {
        const selected = result.assets[0];
        if (selected.size != null && selected.size > MAX_UPLOAD_BYTES) {
          Alert.alert(
            "File too large",
            "Choose a file that is 20 MB or smaller.",
          );
          return;
        }
        setAsset({
          uri: selected.uri,
          name: selected.name,
          mimeType: selected.mimeType,
        });
      }
    } catch (error) {
      Alert.alert(
        "Could not choose a file",
        error instanceof Error ? error.message : "Please try again.",
      );
    }
  }

  async function submit() {
    if (!user || !title.trim() || !asset) {
      Alert.alert("Missing details", "Add a title and choose a document file.");
      return;
    }
    if (expiryDate && !/^\d{4}-\d{2}-\d{2}$/.test(expiryDate)) {
      Alert.alert("Check expiry date", "Enter the date using YYYY-MM-DD.");
      return;
    }

    setIsSubmitting(true);
    try {
      await uploadDocument(
        user,
        {
          title: title.trim(),
          description: description.trim(),
          documentType: documentType.trim(),
          categoryId,
          expiryDate,
        },
        asset,
      );
      Alert.alert(
        "Document uploaded",
        "The file and its details are saved in the archive and available in Documents.",
      );
      setTitle("");
      setDescription("");
      setDocumentType("");
      setCategoryId("");
      setExpiryDate("");
      setAsset(null);
    } catch (error) {
      Alert.alert(
        "Upload failed",
        error instanceof Error ? error.message : "Please try again.",
      );
    } finally {
      setIsSubmitting(false);
    }
  }

  return (
    <SafeAreaView edges={["top"]} style={styles.safeArea}>
      <ScrollView contentContainerStyle={styles.content}>
        <Text style={styles.eyebrow}>LOCAL GOVERNMENT ARCHIVE</Text>
        <Text style={styles.title}>Upload document</Text>
        <Text style={styles.subtitle}>
          Add a record to the shared government archive.
        </Text>

        <View style={styles.form}>
          <Text style={styles.label}>Document title *</Text>
          <TextInput
            maxLength={200}
            value={title}
            onChangeText={setTitle}
            placeholder="Annual works report"
            placeholderTextColor={colors.textSecondary}
            style={styles.input}
          />

          <Text style={styles.label}>Description</Text>
          <TextInput
            value={description}
            onChangeText={setDescription}
            multiline
            placeholder="Brief description"
            placeholderTextColor={colors.textSecondary}
            style={[styles.input, styles.multiline]}
          />

          <Text style={styles.label}>Document type</Text>
          <TextInput
            maxLength={50}
            value={documentType}
            onChangeText={setDocumentType}
            placeholder="Report, memo, contract..."
            placeholderTextColor={colors.textSecondary}
            style={styles.input}
          />

          <Text style={styles.label}>Category</Text>
          {categories.length > 0 ? (
            <View style={styles.categoryOptions}>
              {categories.map((category) => (
                <Pressable
                  key={category.id}
                  onPress={() =>
                    setCategoryId(category.id === categoryId ? "" : category.id)
                  }
                  style={[
                    styles.categoryOption,
                    categoryId === category.id && styles.categoryOptionActive,
                  ]}
                >
                  <View
                    style={[
                      styles.colorMark,
                      { backgroundColor: category.color },
                    ]}
                  />
                  <Text
                    style={[
                      styles.categoryText,
                      categoryId === category.id && styles.categoryTextActive,
                    ]}
                  >
                    {category.name}
                  </Text>
                </Pressable>
              ))}
            </View>
          ) : (
            <Text style={styles.helper}>No categories are configured.</Text>
          )}

          <Text style={styles.label}>Expiry date</Text>
          <TextInput
            autoCapitalize="none"
            onChangeText={setExpiryDate}
            placeholder="YYYY-MM-DD (optional)"
            placeholderTextColor={colors.textSecondary}
            style={styles.input}
            value={expiryDate}
          />

          <Pressable
            accessibilityRole="button"
            onPress={chooseFile}
            style={styles.fileButton}
          >
            <Ionicons color={colors.primary} name="attach-outline" size={21} />
            <View style={styles.fileCopy}>
              <Text style={styles.fileButtonTitle}>
                {asset ? "Change file" : "Choose document"}
              </Text>
              <Text numberOfLines={1} style={styles.fileName}>
                {asset?.name ?? "Any document format · up to 20 MB"}
              </Text>
            </View>
            <Ionicons
              color={colors.textSecondary}
              name="folder-open-outline"
              size={19}
            />
          </Pressable>

          <Pressable
            accessibilityRole="button"
            disabled={isSubmitting}
            onPress={submit}
            style={({ pressed }) => [styles.submit, pressed && styles.pressed]}
          >
            {isSubmitting ? (
              <ActivityIndicator color="#FFFFFF" />
            ) : (
              <Text style={styles.submitText}>Upload to archive</Text>
            )}
          </Pressable>
        </View>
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
  form: {
    backgroundColor: colors.surface,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.border,
    padding: 16,
  },
  label: {
    color: colors.text,
    fontSize: 12,
    fontWeight: "800",
    marginBottom: 7,
    marginTop: 9,
  },
  input: {
    minHeight: 44,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 7,
    paddingHorizontal: 11,
    paddingVertical: 10,
    color: colors.text,
    backgroundColor: "#FAFBFC",
    fontSize: 13,
  },
  multiline: { minHeight: 82, textAlignVertical: "top" },
  categoryOptions: { flexDirection: "row", flexWrap: "wrap", gap: 7 },
  categoryOption: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    minHeight: 34,
    paddingHorizontal: 9,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 6,
  },
  categoryOptionActive: {
    borderColor: colors.primary,
    backgroundColor: "#E8ECF3",
  },
  colorMark: { width: 9, height: 9, borderRadius: 5 },
  categoryText: {
    color: colors.textSecondary,
    fontSize: 11,
    fontWeight: "700",
  },
  categoryTextActive: { color: colors.primary },
  helper: { color: colors.textSecondary, fontSize: 11 },
  fileButton: {
    minHeight: 62,
    borderWidth: 1,
    borderColor: colors.border,
    borderStyle: "dashed",
    borderRadius: 7,
    paddingHorizontal: 11,
    marginTop: 18,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  fileCopy: { flex: 1 },
  fileButtonTitle: { color: colors.primary, fontSize: 12, fontWeight: "800" },
  fileName: { color: colors.textSecondary, fontSize: 10, marginTop: 3 },
  submit: {
    minHeight: 49,
    backgroundColor: colors.primary,
    borderRadius: 7,
    alignItems: "center",
    justifyContent: "center",
    marginTop: 15,
  },
  submitText: { color: "#FFFFFF", fontWeight: "800", fontSize: 13 },
  pressed: { opacity: 0.82 },
});
