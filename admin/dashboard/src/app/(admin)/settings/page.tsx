"use client";

import { Card } from "@/components/ui/Card";
import { Badge } from "@/components/ui/Badge";
import { useAuth } from "@/hooks/useAuth";
import { API_URL, APP_NAME } from "@/lib/constants";

export default function SettingsPage() {
  const { user } = useAuth();

  return (
    <div className="space-y-4">
      <Card title="Application">
        <dl className="grid gap-3 text-sm sm:grid-cols-2">
          <div>
            <dt className="text-[var(--ink-muted)]">Brand</dt>
            <dd className="mt-1 font-[family-name:var(--font-display)] text-lg font-semibold">
              {APP_NAME}
            </dd>
          </div>
          <div>
            <dt className="text-[var(--ink-muted)]">API base URL</dt>
            <dd className="mt-1 font-mono text-[var(--ink)]">{API_URL}</dd>
          </div>
          <div>
            <dt className="text-[var(--ink-muted)]">Stack</dt>
            <dd className="mt-1">Next.js 15 App Router · React 19 · Tailwind 4</dd>
          </div>
          <div>
            <dt className="text-[var(--ink-muted)]">Dev port</dt>
            <dd className="mt-1">3001</dd>
          </div>
        </dl>
      </Card>

      <Card title="Signed-in staff">
        <dl className="grid gap-3 text-sm sm:grid-cols-2">
          <div>
            <dt className="text-[var(--ink-muted)]">Name</dt>
            <dd className="mt-1">{user?.name || "—"}</dd>
          </div>
          <div>
            <dt className="text-[var(--ink-muted)]">Email</dt>
            <dd className="mt-1">{user?.email || "—"}</dd>
          </div>
          <div className="sm:col-span-2">
            <dt className="text-[var(--ink-muted)]">Roles</dt>
            <dd className="mt-2 flex flex-wrap gap-1">
              {(user?.roles ?? []).map((role) => (
                <Badge key={role} tone="accent">
                  {role}
                </Badge>
              ))}
            </dd>
          </div>
        </dl>
        <p className="mt-4 text-xs text-[var(--ink-muted)]">
          Session tokens are stored in sessionStorage via Zustand persist. No secrets are displayed here.
        </p>
      </Card>
    </div>
  );
}
