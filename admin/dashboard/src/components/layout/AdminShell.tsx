"use client";

import { useEffect, type ReactNode } from "react";
import { usePathname, useRouter } from "next/navigation";
import { Sidebar } from "./Sidebar";
import { Topbar } from "./Topbar";
import { Spinner } from "@/components/ui/Spinner";
import { useAuth } from "@/hooks/useAuth";
import { NAV_ITEMS } from "@/lib/rbac";

export function AdminShell({ children }: { children: ReactNode }) {
  const router = useRouter();
  const pathname = usePathname();
  const { hydrated, isAuthenticated, isStaff } = useAuth();

  useEffect(() => {
    if (!hydrated) return;
    if (!isAuthenticated || !isStaff) {
      router.replace("/login");
    }
  }, [hydrated, isAuthenticated, isStaff, router]);

  const title =
    NAV_ITEMS.find((item) =>
      item.href === "/"
        ? pathname === "/"
        : pathname === item.href || pathname.startsWith(`${item.href}/`),
    )?.label ?? "Dashboard";

  if (!hydrated || !isAuthenticated || !isStaff) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-[var(--surface)]">
        <Spinner className="h-8 w-8" />
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[var(--surface)]">
      <Sidebar />
      <div className="pl-60">
        <Topbar title={title} />
        <main className="px-6 py-5">{children}</main>
      </div>
    </div>
  );
}
