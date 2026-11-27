import AsyncStorage from "@react-native-async-storage/async-storage";
import { useRouter, useSegments } from "expo-router";
import * as SecureStore from "expo-secure-store";
import {
    createContext,
    useContext,
    useEffect,
    useState,
    type PropsWithChildren,
} from "react";
import {
    login as loginRequest,
    logout as logoutRequest,
} from "../services/api";
import type { User } from "../types/models";

const PROFILE_KEY = "localgovdocs.profile";
const SESSION_KEY = "localgovdocs.session";

type AuthContextValue = {
  user: User | null;
  isLoading: boolean;
  signIn: (username: string, password: string) => Promise<void>;
  signOut: () => Promise<void>;
};

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: PropsWithChildren) {
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    async function restoreSession() {
      try {
        const [storedProfile, sessionId] = await Promise.all([
          AsyncStorage.getItem(PROFILE_KEY),
          SecureStore.getItemAsync(SESSION_KEY),
        ]);
        if (storedProfile && sessionId) {
          setUser({ ...(JSON.parse(storedProfile) as User), sessionId });
        } else {
          await AsyncStorage.removeItem(PROFILE_KEY);
          await SecureStore.deleteItemAsync(SESSION_KEY);
        }
      } finally {
        setIsLoading(false);
      }
    }
    void restoreSession();
  }, []);

  async function signIn(username: string, password: string) {
    const signedInUser = await loginRequest(username.trim(), password);
    const { sessionId, ...profile } = signedInUser;
    if (!sessionId)
      throw new Error("The server did not return a valid session.");
    await Promise.all([
      AsyncStorage.setItem(PROFILE_KEY, JSON.stringify(profile)),
      SecureStore.setItemAsync(SESSION_KEY, sessionId),
    ]);
    setUser(signedInUser);
  }

  async function signOut() {
    await logoutRequest(user?.sessionId).catch(() => undefined);
    await Promise.all([
      AsyncStorage.removeItem(PROFILE_KEY),
      SecureStore.deleteItemAsync(SESSION_KEY),
    ]);
    setUser(null);
  }

  return (
    <AuthContext.Provider value={{ user, isLoading, signIn, signOut }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used inside AuthProvider");
  }
  return context;
}

export function AuthGate({ children }: PropsWithChildren) {
  const router = useRouter();
  const segments = useSegments();
  const { user, isLoading } = useAuth();

  useEffect(() => {
    if (isLoading) return;

    if (user && segments[0] !== "(tabs)") {
      router.replace("/(tabs)");
    } else if (!user && segments[0] === "(tabs)") {
      router.replace("/login");
    }
  }, [isLoading, router, segments, user]);

  return children;
}
