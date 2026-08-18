"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { Input } from "@/components/ui/Input";
import { api, ApiClientError } from "@/lib/api";
import { useAuthStore } from "@/stores/auth-store";
import type { AuthSessionData, AuthUser } from "@/types/auth";

function normalizeSession(data: AuthSessionData): {
  accessToken: string;
  refreshToken: string;
  user: AuthUser;
} | null {
  const tokens = data.tokens;
  const accessToken = tokens?.access_token || data.access_token;
  const refreshToken = tokens?.refresh_token || data.refresh_token || "";
  const user = data.user;
  if (!accessToken || !user?.id) return null;
  return {
    accessToken,
    refreshToken,
    user: { ...user, id: user.id, email: user.email, name: user.name },
  };
}

export default function RegisterPage() {
  const router = useRouter();
  const setSession = useAuthStore((s) => s.setSession);
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [passwordConfirmation, setPasswordConfirmation] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);
    try {
      const data = await api.post<AuthSessionData>("/auth/register", {
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      });
      const session = normalizeSession(data);
      if (session) {
        setSession(session);
        router.push("/");
      } else {
        router.push("/login");
      }
    } catch (err) {
      setError(
        err instanceof ApiClientError
          ? err.message
          : "Registration failed. Please try again.",
      );
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="page-pad mx-auto max-w-md">
      <h1 className="page-title">Create account</h1>
      <p className="page-lead">Join Northline for a smoother checkout.</p>
      <form onSubmit={onSubmit} className="mt-8 space-y-4">
        <Input
          label="Name"
          name="name"
          required
          value={name}
          onChange={(e) => setName(e.target.value)}
        />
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
          autoComplete="new-password"
          required
          minLength={8}
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />
        <Input
          label="Confirm password"
          type="password"
          name="password_confirmation"
          autoComplete="new-password"
          required
          minLength={8}
          value={passwordConfirmation}
          onChange={(e) => setPasswordConfirmation(e.target.value)}
        />
        {error && <p className="text-sm text-red-600">{error}</p>}
        <Button type="submit" loading={loading} className="w-full">
          Register
        </Button>
      </form>
      <p className="mt-6 text-sm text-[color:var(--color-ink)]/70">
        Already have an account?{" "}
        <Link href="/login" className="font-semibold text-[color:var(--color-accent)]">
          Sign in
        </Link>
      </p>
    </div>
  );
}
