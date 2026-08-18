import type { StaffRole } from "./constants";

export type NavKey =
  | "dashboard"
  | "users"
  | "products"
  | "categories"
  | "brands"
  | "inventory"
  | "orders"
  | "payments"
  | "shipping"
  | "coupons"
  | "reviews"
  | "customers"
  | "reports"
  | "analytics"
  | "notifications"
  | "roles"
  | "permissions"
  | "settings";

const ROLE_ACCESS: Record<StaffRole, NavKey[]> = {
  admin: [
    "dashboard",
    "users",
    "products",
    "categories",
    "brands",
    "inventory",
    "orders",
    "payments",
    "shipping",
    "coupons",
    "reviews",
    "customers",
    "reports",
    "analytics",
    "notifications",
    "roles",
    "permissions",
    "settings",
  ],
  manager: [
    "dashboard",
    "products",
    "categories",
    "brands",
    "orders",
    "inventory",
    "reports",
    "analytics",
    "customers",
    "settings",
  ],
  support: ["dashboard", "orders", "customers", "reviews", "settings"],
  warehouse_manager: ["dashboard", "inventory", "shipping", "settings"],
};

export const NAV_ITEMS: Array<{
  key: NavKey;
  href: string;
  label: string;
}> = [
  { key: "dashboard", href: "/", label: "Dashboard" },
  { key: "users", href: "/users", label: "Users" },
  { key: "products", href: "/products", label: "Products" },
  { key: "categories", href: "/categories", label: "Categories" },
  { key: "brands", href: "/brands", label: "Brands" },
  { key: "inventory", href: "/inventory", label: "Inventory" },
  { key: "orders", href: "/orders", label: "Orders" },
  { key: "payments", href: "/payments", label: "Payments" },
  { key: "shipping", href: "/shipping", label: "Shipping" },
  { key: "coupons", href: "/coupons", label: "Coupons" },
  { key: "reviews", href: "/reviews", label: "Reviews" },
  { key: "customers", href: "/customers", label: "Customers" },
  { key: "reports", href: "/reports", label: "Reports" },
  { key: "analytics", href: "/analytics", label: "Analytics" },
  { key: "notifications", href: "/notifications", label: "Notifications" },
  { key: "roles", href: "/roles", label: "Roles" },
  { key: "permissions", href: "/permissions", label: "Permissions" },
  { key: "settings", href: "/settings", label: "Settings" },
];

export function isStaffRole(role: string): role is StaffRole {
  return role in ROLE_ACCESS;
}

export function hasStaffAccess(roles: string[] | undefined | null): boolean {
  if (!roles?.length) return false;
  return roles.some(isStaffRole);
}

export function canAccessNav(roles: string[] | undefined | null, key: NavKey): boolean {
  if (!roles?.length) return false;
  if (roles.includes("admin")) return true;
  return roles.some((role) => {
    if (!isStaffRole(role)) return false;
    return ROLE_ACCESS[role].includes(key);
  });
}

export function visibleNavItems(roles: string[] | undefined | null) {
  return NAV_ITEMS.filter((item) => canAccessNav(roles, item.key));
}

export const STATIC_ROLE_MATRIX: Array<{
  role: string;
  label: string;
  description: string;
  permissions: string[];
}> = [
  {
    role: "admin",
    label: "Administrator",
    description: "Full system access across all admin modules.",
    permissions: [
      "products.manage",
      "orders.manage",
      "users.manage",
      "inventory.manage",
      "analytics.view",
      "reviews.moderate",
    ],
  },
  {
    role: "manager",
    label: "Manager",
    description: "Catalog, orders, inventory, customers, and analytics.",
    permissions: [
      "products.manage",
      "orders.manage",
      "inventory.manage",
      "analytics.view",
    ],
  },
  {
    role: "support",
    label: "Support Agent",
    description: "Orders, customers, and review moderation.",
    permissions: ["orders.manage", "reviews.moderate"],
  },
  {
    role: "warehouse_manager",
    label: "Warehouse Manager",
    description: "Inventory and shipping operations.",
    permissions: ["inventory.manage"],
  },
];
