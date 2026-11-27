import * as FileSystem from "expo-file-system/legacy";
import type {
    ActivityLog,
    DashboardData,
    DocumentCategory,
    GulocovtDocument,
    GulocovtNotification,
    ManagedUser,
    User,
} from "../types/models";

const GULOCOVT_API_URL =
  process.env.EXPO_PUBLIC_GULOCOVT_API_URL?.trim().replace(/\/$/, "");

async function request<T>(
  action: string,
  options: RequestInit & { sessionId?: string } = {},
): Promise<T> {
  if (!GULOCOVT_API_URL) {
    throw new Error(
      "Set EXPO_PUBLIC_GULOCOVT_API_URL to your PHP mobile_api.php URL.",
    );
  }

  const { sessionId, ...requestOptions } = options;
  const response = await fetch(`${GULOCOVT_API_URL}?action=${action}`, {
    ...requestOptions,
    headers: {
      Accept: "application/json",
      ...(requestOptions.body instanceof FormData
        ? {}
        : { "Content-Type": "application/json" }),
      ...(sessionId ? { "X-Session-ID": sessionId } : {}),
      ...requestOptions.headers,
    },
  });
  const result = (await response.json()) as T & { error?: string };
  if (!response.ok) {
    throw new Error(result.error ?? `Request failed (${response.status}).`);
  }
  return result;
}

export async function login(username: string, password: string) {
  const result = await request<{ user: User; sessionId: string }>("login", {
    method: "POST",
    body: JSON.stringify({ username, email: username, password }),
  });
  return { ...result.user, sessionId: result.sessionId };
}

export async function logout(sessionId?: string) {
  if (!sessionId || !GULOCOVT_API_URL) return;
  await request("logout", { method: "POST", sessionId });
}

export function getDashboard(user: User) {
  return request<DashboardData>("dashboard", { sessionId: user.sessionId });
}

export function getGulocovtDocuments(
  user: User,
  search = "",
  scope: "all" | "mine" = "all",
) {
  const action = `documents&search=${encodeURIComponent(search)}&scope=${scope}`;
  return request<{ documents: GulocovtDocument[] }>(action, {
    sessionId: user.sessionId,
  }).then((result) => result.documents);
}

export function viewDocument(user: User, id: string) {
  return request<{ document: GulocovtDocument }>(
    `view-document&id=${encodeURIComponent(id)}`,
    { sessionId: user.sessionId },
  ).then((result) => result.document);
}

export async function downloadDocument(user: User, document: GulocovtDocument) {
  if (!GULOCOVT_API_URL || !user.sessionId) {
    throw new Error("Sign in again to download this document.");
  }
  const directory = FileSystem.documentDirectory ?? FileSystem.cacheDirectory;
  if (!directory) throw new Error("Device storage is unavailable.");
  const safeName =
    document.fileName.replace(/[^a-zA-Z0-9._-]/g, "_").slice(0, 180) ||
    "document";
  const destination = `${directory}${Date.now()}_${safeName}`;
  const result = await FileSystem.downloadAsync(
    `${GULOCOVT_API_URL}?action=download&id=${encodeURIComponent(document.id)}`,
    destination,
    { headers: { "X-Session-ID": user.sessionId } },
  );
  if (result.status < 200 || result.status >= 300) {
    await FileSystem.deleteAsync(result.uri, { idempotent: true });
    throw new Error("The document could not be downloaded.");
  }
  return { uri: result.uri, mimeType: result.mimeType };
}

export function getCategories(user: User) {
  return request<{ categories: DocumentCategory[] }>("categories", {
    sessionId: user.sessionId,
  }).then((result) => result.categories);
}

export function getNotifications(user: User) {
  return request<{ notifications: GulocovtNotification[] }>("notifications", {
    sessionId: user.sessionId,
  }).then((result) => result.notifications);
}

export function markNotificationRead(user: User, id: string) {
  return request("mark-notification-read", {
    method: "POST",
    sessionId: user.sessionId,
    body: JSON.stringify({ id }),
  });
}

export function markAllNotificationsRead(user: User) {
  return request("mark-all-notifications-read", {
    method: "POST",
    sessionId: user.sessionId,
  });
}

export type UploadAsset = {
  uri: string;
  name: string;
  mimeType?: string | null;
};

function normalizeUploadUri(uri: string) {
  return uri.replace(/^file:\/\/(?=[^/])/, "file:///");
}

export function uploadDocument(
  user: User,
  values: {
    title: string;
    description: string;
    documentType: string;
    categoryId: string;
    expiryDate: string;
  },
  asset: UploadAsset,
) {
  if (!GULOCOVT_API_URL || !user.sessionId) {
    throw new Error("Sign in again before uploading a document.");
  }

  const fileUri = normalizeUploadUri(asset.uri);
  return FileSystem.uploadAsync(
    `${GULOCOVT_API_URL}?action=upload`,
    fileUri,
    {
      uploadType: FileSystem.FileSystemUploadType.MULTIPART,
      fieldName: "document_file",
      mimeType: asset.mimeType ?? "application/octet-stream",
      headers: {
        Accept: "application/json",
        "X-Session-ID": user.sessionId,
      },
      parameters: {
        title: values.title,
        description: values.description,
        document_type: values.documentType,
        category_id: values.categoryId,
        expiry_date: values.expiryDate,
      },
    },
  ).then((response) => {
    let result: { ok?: boolean; id?: string; error?: string };
    try {
      result = JSON.parse(response.body) as typeof result;
    } catch {
      throw new Error(
        `The server returned an invalid response (${response.status}).`,
      );
    }
    if (response.status < 200 || response.status >= 300) {
      throw new Error(result.error ?? `Upload failed (${response.status}).`);
    }
    if (!result.ok || !result.id) {
      throw new Error(result.error ?? "The server did not confirm the upload.");
    }
    return { ok: result.ok, id: result.id };
  });
}

export function getManagedUsers(user: User) {
  return request<{ users: ManagedUser[] }>("users", {
    sessionId: user.sessionId,
  }).then((result) => result.users);
}

export function createManagedUser(
  user: User,
  data: {
    fullName: string;
    username: string;
    email: string;
    department: string;
    role: "admin" | "head" | "clerk" | "viewer";
    password: string;
  },
) {
  return request("users", {
    method: "POST",
    sessionId: user.sessionId,
    body: JSON.stringify(data),
  });
}

export function setManagedUserStatus(
  user: User,
  id: string,
  status: "active" | "inactive",
) {
  return request("users", {
    method: "POST",
    sessionId: user.sessionId,
    body: JSON.stringify({ operation: "status", id, status }),
  });
}

export function deleteManagedUser(user: User, id: string) {
  return request("users", {
    method: "POST",
    sessionId: user.sessionId,
    body: JSON.stringify({ operation: "delete", id }),
  });
}

export function getActivityLogs(user: User) {
  return request<{ logs: ActivityLog[] }>("activity-logs", {
    sessionId: user.sessionId,
  }).then((result) => result.logs);
}

export function runExpiryCheck(user: User) {
  return request<{
    ok: boolean;
    expiringCount: number;
    expiredCount: number;
    notificationsCreated: number;
  }>("run-expiry-check", {
    method: "POST",
    sessionId: user.sessionId,
  });
}

export function createCategory(
  user: User,
  data: { name: string; description: string; color: string },
) {
  return request("categories", {
    method: "POST",
    sessionId: user.sessionId,
    body: JSON.stringify(data),
  });
}

export function updateCategory(
  user: User,
  id: string,
  data: { name: string; description: string; color: string },
) {
  return request("categories", {
    method: "POST",
    sessionId: user.sessionId,
    body: JSON.stringify({ ...data, operation: "update", id }),
  });
}

export function deleteCategory(user: User, id: string) {
  return request("categories", {
    method: "POST",
    sessionId: user.sessionId,
    body: JSON.stringify({ operation: "delete", id }),
  });
}
