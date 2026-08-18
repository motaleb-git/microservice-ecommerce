"use client";

import { LogOut } from "lucide-react";
import { Button } from "@/components/ui/Button";
import { Badge } from "@/components/ui/Badge";
import { useAuth } from "@/hooks/useAuth";

type Props = {
  title: string;
};

export function Topbar({ title }: Props) {
  const { user, logout } = useAuth();

  return (
    <header className="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-[var(--border)] bg-white/90 px-6 backdrop-blur">
      <div>
        <h1 className="font-[family-name:var(--font-display)] text-lg font-semibold text-[var(--ink)]">
          {title}
        </h1>
      </div>
      <div className="flex items-center gap-3">
        <div className="hidden text-right sm:block">
          <p className="text-sm font-medium text-[var(--ink)]">{user?.name}</p>
          <p className="text-xs text-[var(--ink-muted)]">{user?.email}</p>
        </div>
        <div className="flex flex-wrap gap-1">
          {user?.roles?.map((role) => (
            <Badge key={role} tone="accent">
              {role}
            </Badge>
          ))}
        </div>
        <Button variant="secondary" size="sm" onClick={() => void logout()}>
          <LogOut className="h-3.5 w-3.5" />
          Logout
        </Button>
      </div>
    </header>
  );
}
