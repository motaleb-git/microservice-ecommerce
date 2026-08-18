"use client";

import { useCallback } from "react";
import { useRouter } from "next/navigation";
import { apiRequest, ApiClientError } from "@/lib/api";
import { hasStaffAccess } from "@/lib/rbac";
import { useAuthStore } from "@/stores/auth-store";
import type { AuthUser, LoginResponse } from "@/types";

function normalizeUser(raw: AuthUser & { roles?: unknown }): AuthUser {
  const roles = Array.isArray(raw.roles)
    ? raw.roles
        .map((role) => {
          if (typeof role === "string") return role;
          if (role && typeof role === "object" && "name" in role) {
            return String((role as { name: string }).name);
          }
          return "";
        })
        .filter(Boolean)
    : [];

  return {
    id: String(raw.id),
    email: String(raw.email ?? ""),
    name: String(raw.name ?? ""),
    roles,
    email_verified_at: raw.email_verified_at,
    created_at: raw.created_at,
  };
}

export function useAuth() {
  const router = useRouter();
  const {
    accessToken,
    refreshToken,
    user,
    hydrated,
    setSession,
    clearSession,
  } = useAuthStore();

  const isAuthenticated = Boolean(accessToken);
  const isStaff = hasStaffAccess(user?.roles);

  const login = useCallback(
    async (email: string, password: string) => {
      const res = await apiRequest<LoginResponse>("/auth/login", {
        method: "POST",
        body: { email, password },
      });

      const nextUser = normalizeUser(res.data.user);
      if (!hasStaffAccess(nextUser.roles)) {
        throw new ApiClientError(
          "This account does not have admin panel access.",
          403,
        );
      }

      setSession({
        accessToken: res.data.tokens.access_token,
        refreshToken: res.data.tokens.refresh_token,
        user: nextUser,
      });

      return nextUser;
    },
    [setSession],
  );

  const logout = useCallback(async () => {
    try {
      if (accessToken) {
        await apiRequest("/auth/logout", {
          method: "POST",
          token: accessToken,
          body: refreshToken ? { refresh_token: refreshToken } : {},
        });
      }
    } catch {
      // Clear local session even if logout API fails.
    } finally {
      clearSession();
      router.replace("/login");
    }
  }, [accessToken, refreshToken, clearSession, router]);

  return {
    accessToken,
    refreshToken,
    user,
    hydrated,
    isAuthenticated,
    isStaff,
    login,
    logout,
  };
}
