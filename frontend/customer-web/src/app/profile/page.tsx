"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Spinner } from "@/components/ui/Spinner";
import { api, ApiClientError } from "@/lib/api";
import { useAuthStore } from "@/stores/auth-store";
import type { AuthUser } from "@/types/auth";

export default function ProfilePage() {
  const accessToken = useAuthStore((s) => s.accessToken);
  const setSession = useAuthStore((s) => s.setSession);
  const refreshToken = useAuthStore((s) => s.refreshToken);
  const storeUser = useAuthStore((s) => s.user);

  const { data, isLoading, error, refetch } = useQuery({
    queryKey: ["profile"],
    enabled: Boolean(accessToken),
    queryFn: () => api.get<AuthUser>("/users/me"),
  });

  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [msg, setMsg] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    if (data) {
      setName(String(data.name ?? ""));
      setPhone(String(data.phone ?? ""));
    }
  }, [data]);

  if (!accessToken) {
    return (
      <EmptyState
        title="Sign in to view profile"
        action={
          <Link
            href="/login?next=/profile"
            className="text-sm font-semibold text-[color:var(--color-accent)]"
          >
            Sign in
          </Link>
        }
      />
    );
  }

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner />
      </div>
    );
  }

  if (error) {
    return (
      <EmptyState
        title="Profile unavailable"
        description={
          error instanceof ApiClientError
            ? error.message
            : "Could not load your profile."
        }
        action={
          <Button variant="secondary" onClick={() => refetch()}>
            Retry
          </Button>
        }
      />
    );
  }

  const onSave = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);
    setMsg(null);
    try {
      const updated = await api.put<AuthUser>("/users/me", { name, phone });
      if (accessToken && refreshToken) {
        setSession({
          accessToken,
          refreshToken,
          user: {
            ...updated,
            id: updated.id || storeUser?.id || "",
            email: updated.email || storeUser?.email || "",
            name: updated.name || name,
          },
        });
      }
      setMsg("Profile updated");
      refetch();
    } catch (err) {
      setMsg(
        err instanceof ApiClientError ? err.message : "Update failed",
      );
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="page-pad max-w-lg">
      <h1 className="page-title">Profile</h1>
      <p className="page-lead">{data?.email || storeUser?.email}</p>

      <form onSubmit={onSave} className="mt-8 space-y-4">
        <Input
          label="Name"
          name="name"
          value={name}
          onChange={(e) => setName(e.target.value)}
          required
        />
        <Input
          label="Phone"
          name="phone"
          value={phone}
          onChange={(e) => setPhone(e.target.value)}
        />
        <Button type="submit" loading={saving}>
          Save changes
        </Button>
        {msg && (
          <p className="text-sm text-[color:var(--color-accent)]">{msg}</p>
        )}
      </form>

      <p className="mt-8 text-sm">
        <Link
          href="/profile/addresses"
          className="font-semibold text-[color:var(--color-accent)]"
        >
          Manage addresses →
        </Link>
      </p>
    </div>
  );
}
