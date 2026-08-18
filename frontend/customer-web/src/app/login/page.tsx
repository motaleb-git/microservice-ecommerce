"use client";

import Link from "next/link";
import { Suspense, useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { Button } from "@/components/ui/Button";
import { Input } from "@/components/ui/Input";
import { Spinner } from "@/components/ui/Spinner";
import { useCartMutations } from "@/hooks/useCartQuery";
import { api, ApiClientError } from "@/lib/api";
import { useAuthStore } from "@/stores/auth-store";
import { useGuestCartStore } from "@/stores/guest-cart-store";
import type { AuthSessionData, AuthUser } from "@/types/auth";

function normalizeSession(data: AuthSessionData): {
  accessToken: string;
  refreshToken: string;
  user: AuthUser;
} | null {
  const tokens = data.tokens;
  const accessToken =
    tokens?.access_token || data.access_token || undefined;
  const refreshToken =
    tokens?.refresh_token || data.refresh_token || "";
  const user = data.user;
  if (!accessToken || !user?.id) return null;
  return {
    accessToken,
    refreshToken,
    user: {
      ...user,
      id: user.id,
      email: user.email,
      name: user.name,
    },
  };
}

function LoginForm() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const next = searchParams.get("next") || "/";
  const setSession = useAuthStore((s) => s.setSession);
  const guestToken = useGuestCartStore((s) => s.guestToken);
  const { mergeCart } = useCartMutations();

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);
    try {
      const data = await api.post<AuthSessionData>("/auth/login", {
        email,
        password,
      });
      const session = normalizeSession(data);
      if (!session) {
        throw new ApiClientError("Unexpected login response", 500);
      }
      setSession(session);

      if (guestToken) {
        try {
          await mergeCart.mutateAsync(guestToken);
        } catch {
          /* merge is best-effort */
        }
      }

      router.push(next);
    } catch (err) {
      setError(
        err instanceof ApiClientError
          ? err.message
          : "Login failed. Please try again.",
      );
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="page-pad mx-auto max-w-md">
      <h1 className="page-title">Sign in</h1>
      <p className="page-lead">Welcome back to Northline.</p>
      <form onSubmit={onSubmit} className="mt-8 space-y-4">
        <Input
          label="Email"
          type="email"
          name="email"
          autoComplete="email"
          required
          value={email}
          onChange={(e) => setEmail(e.target.value)}
        />
        <Input
          label="Password"
          type="password"
          name="password"
          autoComplete="current-password"
          required
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />
        {error && <p className="text-sm text-red-600">{error}</p>}
        <Button type="submit" loading={loading} className="w-full">
          Sign in
        </Button>
      </form>
      <div className="mt-6 space-y-2 text-sm text-[color:var(--color-ink)]/70">
        <p>
          <Link href="/forgot-password" className="text-[color:var(--color-accent)]">
            Forgot password?
          </Link>
        </p>
        <p>
          New here?{" "}
          <Link href="/register" className="font-semibold text-[color:var(--color-accent)]">
            Create an account
          </Link>
        </p>
      </div>
    </div>
  );
}

export default function LoginPage() {
  return (
    <Suspense
      fallback={
        <div className="flex justify-center py-24">
          <Spinner />
        </div>
      }
    >
      <LoginForm />
    </Suspense>
  );
}
