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
    createCategory,
    deleteCategory,
    getCategories,
    updateCategory,
} from "../../src/services/api";
import type { DocumentCategory } from "../../src/types/models";
import { colors } from "../../src/utils/theme";

const swatches = [
  "#1e3c72",
  "#24711e",
  "#711e2f",
  "#6f711e",
  "#24718a",
  "#80552b",
];

export default function CategoriesScreen() {
  const { user } = useAuth();
  const [categories, setCategories] = useState<DocumentCategory[]>([]);
  const [name, setName] = useState("");
  const [description, setDescription] = useState("");
  const [color, setColor] = useState(swatches[0]);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const isAdmin = user?.role === "admin";

  useEffect(() => {
    if (!user) return;
    getCategories(user)
      .then(setCategories)
      .catch((error: unknown) =>
        Alert.alert(
          "Categories unavailable",
          error instanceof Error ? error.message : "Please try again.",
        ),
      )
      .finally(() => setIsLoading(false));
  }, [user]);

  function resetForm() {
    setName("");
    setDescription("");
    setColor(swatches[0]);
    setEditingId(null);
  }

  function edit(category: DocumentCategory) {
    setEditingId(category.id);
    setName(category.name);
    setDescription(category.description);
    setColor(category.color);
  }

  async function saveCategory() {
    if (!user || !name.trim()) {
      Alert.alert("Category name required", "Enter a name before saving.");
      return;
    }
    setIsSaving(true);
    try {
      const values = {
        name: name.trim(),
        description: description.trim(),
        color,
      };
      if (editingId) await updateCategory(user, editingId, values);
      else await createCategory(user, values);
      setCategories(await getCategories(user));
      resetForm();
    } catch (error) {
      Alert.alert(
        "Could not save category",
        error instanceof Error ? error.message : "Please try again.",
      );
    } finally {
      setIsSaving(false);
    }
  }

  function remove(category: DocumentCategory) {
    if (!user) return;
    Alert.alert(
      "Delete category",
      `Remove “${category.name}”? Its documents will remain in the archive without a category.`,
      [
        { text: "Cancel", style: "cancel" },
        {
          text: "Delete",
          style: "destructive",
          onPress: () =>
            deleteCategory(user, category.id)
              .then(() =>
                setCategories((current) =>
                  current.filter((item) => item.id !== category.id),
                ),
              )
              .catch((error: unknown) =>
                Alert.alert(
                  "Could not delete category",
                  error instanceof Error ? error.message : "Please try again.",
                ),
              ),
        },
      ],
    );
  }

  return (
    <SafeAreaView edges={["top"]} style={styles.safeArea}>
      <ScrollView contentContainerStyle={styles.content}>
        <Text style={styles.eyebrow}>LOCAL GOVERNMENT ARCHIVE</Text>
        <Text style={styles.title}>Categories</Text>
        <Text style={styles.subtitle}>
          Organize records using the department’s filing groups.
        </Text>

        {isAdmin && (
          <View style={styles.form}>
            <Text style={styles.formTitle}>
              {editingId ? "Edit category" : "New category"}
            </Text>
            <TextInput
              onChangeText={setName}
              placeholder="Category name"
              placeholderTextColor={colors.textSecondary}
              style={styles.input}
              value={name}
            />
            <TextInput
              onChangeText={setDescription}
              placeholder="Description (optional)"
              placeholderTextColor={colors.textSecondary}
              style={styles.input}
              value={description}
            />
            <View style={styles.swatches}>
              {swatches.map((swatch) => (
                <Pressable
                  accessibilityLabel={`Choose ${swatch}`}
                  key={swatch}
                  onPress={() => setColor(swatch)}
                  style={[
                    styles.swatch,
                    { backgroundColor: swatch },
                    color === swatch && styles.swatchSelected,
                  ]}
                />
              ))}
            </View>
            <View style={styles.formActions}>
              {editingId && (
                <Pressable onPress={resetForm} style={styles.cancelButton}>
                  <Text style={styles.cancelText}>Cancel</Text>
                </Pressable>
              )}
              <Pressable
                accessibilityRole="button"
                disabled={isSaving}
                onPress={saveCategory}
                style={styles.saveButton}
              >
                {isSaving ? (
                  <ActivityIndicator color="#FFFFFF" />
                ) : (
                  <Text style={styles.saveText}>
                    {editingId ? "Save changes" : "Add category"}
                  </Text>
                )}
              </Pressable>
            </View>
          </View>
        )}

        <View style={styles.listHeading}>
          <Text style={styles.sectionTitle}>Filing groups</Text>
          <Text style={styles.count}>{categories.length}</Text>
        </View>
        {isLoading ? (
          <ActivityIndicator color={colors.primary} style={styles.loader} />
        ) : categories.length === 0 ? (
          <Text style={styles.empty}>No categories have been added.</Text>
        ) : (
          categories.map((category) => (
            <View key={category.id} style={styles.categoryRow}>
              <View
                style={[styles.colorBar, { backgroundColor: category.color }]}
              />
              <View style={styles.categoryCopy}>
                <Text style={styles.categoryName}>{category.name}</Text>
                {!!category.description && (
                  <Text style={styles.categoryDescription}>
                    {category.description}
                  </Text>
                )}
              </View>
              {isAdmin && (
                <View style={styles.actions}>
                  <Pressable
                    accessibilityLabel={`Edit ${category.name}`}
                    onPress={() => edit(category)}
                    style={styles.iconButton}
                  >
                    <Ionicons
                      color={colors.primary}
                      name="create-outline"
                      size={19}
                    />
                  </Pressable>
                  <Pressable
                    accessibilityLabel={`Delete ${category.name}`}
                    onPress={() => remove(category)}
                    style={styles.iconButton}
                  >
                    <Ionicons
                      color={colors.danger}
                      name="trash-outline"
                      size={18}
                    />
                  </Pressable>
                </View>
              )}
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
  title: { color: colors.text, fontSize: 28, fontWeight: "800", marginTop: 5 },
  subtitle: {
    color: colors.textSecondary,
    fontSize: 12,
    lineHeight: 18,
    marginTop: 7,
    marginBottom: 17,
  },
  form: {
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 8,
    padding: 14,
    marginBottom: 20,
  },
  formTitle: {
    color: colors.text,
    fontSize: 14,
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
  swatches: { flexDirection: "row", gap: 10, paddingVertical: 7 },
  swatch: {
    width: 25,
    height: 25,
    borderRadius: 13,
    borderWidth: 2,
    borderColor: "transparent",
  },
  swatchSelected: { borderColor: colors.text, transform: [{ scale: 1.12 }] },
  formActions: {
    flexDirection: "row",
    justifyContent: "flex-end",
    gap: 8,
    marginTop: 5,
  },
  cancelButton: {
    minHeight: 39,
    justifyContent: "center",
    paddingHorizontal: 12,
  },
  cancelText: { color: colors.textSecondary, fontSize: 11, fontWeight: "700" },
  saveButton: {
    minWidth: 115,
    minHeight: 39,
    alignItems: "center",
    justifyContent: "center",
    borderRadius: 6,
    backgroundColor: colors.primary,
    paddingHorizontal: 12,
  },
  saveText: { color: "#FFFFFF", fontSize: 11, fontWeight: "800" },
  listHeading: {
    flexDirection: "row",
    justifyContent: "space-between",
    alignItems: "center",
    marginBottom: 9,
  },
  sectionTitle: { color: colors.text, fontSize: 15, fontWeight: "800" },
  count: { color: colors.textSecondary, fontSize: 11 },
  loader: { marginTop: 25 },
  empty: { color: colors.textSecondary, fontSize: 12, paddingVertical: 18 },
  categoryRow: {
    minHeight: 63,
    flexDirection: "row",
    alignItems: "center",
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: 8,
    marginBottom: 8,
    paddingHorizontal: 11,
  },
  colorBar: { width: 4, height: 34, borderRadius: 2, marginRight: 10 },
  categoryCopy: { flex: 1 },
  categoryName: { color: colors.text, fontSize: 12, fontWeight: "800" },
  categoryDescription: {
    color: colors.textSecondary,
    fontSize: 10,
    marginTop: 4,
  },
  actions: { flexDirection: "row" },
  iconButton: {
    width: 34,
    height: 36,
    alignItems: "center",
    justifyContent: "center",
  },
});
