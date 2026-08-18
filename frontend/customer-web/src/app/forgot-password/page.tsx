"use client";

import Link from "next/link";
import { useState } from "react";
import { Button } from "@/components/ui/Button";
import { Input } from "@/components/ui/Input";
import { api, ApiClientError } from "@/lib/api";

export default function ForgotPasswordPage() {
  const [email, setEmail] = useState("");
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError(null);
    setMessage(null);
    try {
      await api.post("/auth/password/forgot", { email });
      setMessage(
        "If that email exists, a reset link has been sent. Check your inbox.",
      );
    } catch (err) {
      setError(
        err instanceof ApiClientError
          ? err.message
          : "Request failed. Please try again.",
      );
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="page-pad mx-auto max-w-md">
      <h1 className="page-title">Forgot password</h1>
      <p className="page-lead">
        Enter your email and we&apos;ll send reset instructions if an account
        exists.
      </p>
      <form onSubmit={onSubmit} className="mt-8 space-y-4">
        <Input
          label="Email"
          type="email"
          name="email"
          required
          value={email}
          onChange={(e) => setEmail(e.target.value)}
        />
        {error && <p className="text-sm text-red-600">{error}</p>}
        {message && (
          <p className="text-sm text-[color:var(--color-accent)]">{message}</p>
        )}
        <Button type="submit" loading={loading} className="w-full">
          Send reset link
        </Button>
      </form>
      <p className="mt-6 text-sm">
        <Link href="/login" className="text-[color:var(--color-accent)]">
          Back to sign in
        </Link>
      </p>
    </div>
  );
}
