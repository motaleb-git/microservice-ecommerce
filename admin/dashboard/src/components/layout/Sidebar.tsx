"use client";

import type { ComponentType } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  LayoutDashboard,
  Users,
  Package,
  FolderTree,
  Tags,
  Warehouse,
  ShoppingCart,
  CreditCard,
  Truck,
  TicketPercent,
  Star,
  UserRound,
  FileBarChart,
  LineChart,
  Bell,
  Shield,
  KeyRound,
  Settings,
} from "lucide-react";
import { APP_NAME } from "@/lib/constants";
import { cn } from "@/lib/format";
import { visibleNavItems, type NavKey } from "@/lib/rbac";
import { useAuth } from "@/hooks/useAuth";

const ICONS: Record<NavKey, ComponentType<{ className?: string }>> = {
  dashboard: LayoutDashboard,
  users: Users,
  products: Package,
  categories: FolderTree,
  brands: Tags,
  inventory: Warehouse,
  orders: ShoppingCart,
  payments: CreditCard,
  shipping: Truck,
  coupons: TicketPercent,
  reviews: Star,
  customers: UserRound,
  reports: FileBarChart,
  analytics: LineChart,
  notifications: Bell,
  roles: Shield,
  permissions: KeyRound,
  settings: Settings,
};

export function Sidebar() {
  const pathname = usePathname();
  const { user } = useAuth();
  const items = visibleNavItems(user?.roles);

  return (
    <aside className="fixed inset-y-0 left-0 z-30 flex w-60 flex-col bg-[var(--sidebar)] text-white">
      <div className="border-b border-white/10 px-5 py-5">
        <Link href="/" className="block">
          <p className="font-[family-name:var(--font-display)] text-xl font-bold tracking-tight">
            {APP_NAME}
          </p>
          <p className="mt-1 text-xs text-white/55">Operations console</p>
        </Link>
      </div>
      <nav className="flex-1 space-y-0.5 overflow-y-auto px-3 py-4">
        {items.map((item) => {
          const Icon = ICONS[item.key];
          const active =
            item.href === "/"
              ? pathname === "/"
              : pathname === item.href || pathname.startsWith(`${item.href}/`);
          return (
            <Link
              key={item.key}
              href={item.href}
              className={cn(
                "flex items-center gap-2.5 rounded-md px-3 py-2 text-sm transition-colors",
                active
                  ? "bg-[var(--accent)] text-white"
                  : "text-white/75 hover:bg-white/8 hover:text-white",
              )}
            >
              <Icon className="h-4 w-4 shrink-0 opacity-90" />
              <span>{item.label}</span>
            </Link>
          );
        })}
      </nav>
    </aside>
  );
}
