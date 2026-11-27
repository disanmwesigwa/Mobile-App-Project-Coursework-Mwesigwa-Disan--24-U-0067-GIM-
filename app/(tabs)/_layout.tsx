import { Ionicons } from "@expo/vector-icons";
import { Tabs } from "expo-router";
import { StatusBar } from "expo-status-bar";
import { useAuth } from "../../src/context/auth-context";
import { colors } from "../../src/utils/theme";

export default function TabLayout() {
  const { user } = useAuth();
  return (
    <>
      <StatusBar style="dark" />
      <Tabs
        screenOptions={{
          tabBarActiveTintColor: colors.primary,
          tabBarInactiveTintColor: colors.textSecondary,
          headerShown: false,
          tabBarStyle: {
            backgroundColor: colors.surface,
            borderTopWidth: 1,
            borderTopColor: colors.border,
            height: 68,
            paddingBottom: 10,
            paddingTop: 8,
          },
        }}
      >
        <Tabs.Screen
          name="index"
          options={{
            title: "Home",
            tabBarIcon: ({ focused, size }) => (
              <Ionicons
                name="home-outline"
                size={size}
                color={focused ? colors.primary : colors.textSecondary}
              />
            ),
          }}
        />
        <Tabs.Screen
          name="documents"
          options={{
            title: "Records",
            tabBarIcon: ({ focused, size }) => (
              <Ionicons
                name="folder-open-outline"
                size={size}
                color={focused ? colors.primary : colors.textSecondary}
              />
            ),
          }}
        />
        <Tabs.Screen
          name="upload"
          options={{
            title: "Upload",
            tabBarIcon: ({ focused, size }) => (
              <Ionicons
                name="cloud-upload-outline"
                size={size}
                color={focused ? colors.primary : colors.textSecondary}
              />
            ),
          }}
        />
        <Tabs.Screen
          name="notifications"
          options={{
            title: "Alerts",
            tabBarIcon: ({ focused, size }) => (
              <Ionicons
                name="notifications-outline"
                size={size}
                color={focused ? colors.primary : colors.textSecondary}
              />
            ),
          }}
        />
        <Tabs.Screen
          name="users"
          options={{
            title: "Admin",
            href: user?.role === "admin" ? undefined : null,
            tabBarIcon: ({ focused, size }) => (
              <Ionicons
                name="people-outline"
                size={size}
                color={focused ? colors.primary : colors.textSecondary}
              />
            ),
          }}
        />
        <Tabs.Screen
          name="services"
          options={{
            title: "Categories",
            tabBarIcon: ({ focused, size }) => (
              <Ionicons
                name="grid-outline"
                size={size}
                color={focused ? colors.primary : colors.textSecondary}
              />
            ),
          }}
        />
      </Tabs>
    </>
  );
}
