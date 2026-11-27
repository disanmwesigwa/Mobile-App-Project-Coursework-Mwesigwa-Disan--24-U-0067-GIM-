export type UserRole = "admin" | "head" | "clerk" | "viewer";

export type User = {
  id: string;
  username: string;
  firstName: string;
  lastName: string;
  email: string;
  role: UserRole;
  department?: string;
  status?: "active" | "inactive";
  sessionId?: string;
};

export type GulocovtDocument = {
  id: string;
  title: string;
  description: string;
  type: string;
  categoryId: string | null;
  category: string;
  expiryDate: string | null;
  isExpired: boolean;
  fileName: string;
  fileSize: number;
  uploadedBy: string;
  createdAt: string;
};

export type DocumentCategory = {
  id: string;
  name: string;
  description: string;
  color: string;
};

export type GulocovtNotification = {
  id: string;
  documentId: string | null;
  message: string;
  type: string;
  isRead: boolean;
  createdAt: string;
};

export type DashboardData = {
  stats: {
    totalUsers: number;
    totalDocuments: number;
    expiringSoon: number;
    expiredDocuments: number;
    unreadNotifications: number;
  };
  recentDocuments: GulocovtDocument[];
  recentNotifications: GulocovtNotification[];
};

export type ManagedUser = Omit<User, "sessionId">;

export type ActivityLog = {
  id: string;
  username: string;
  action: string;
  documentTitle: string | null;
  createdAt: string;
  fullName: string;
};
