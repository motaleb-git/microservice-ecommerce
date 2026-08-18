export const APP_NAME = "Northline Admin";
export const API_URL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

export const STAFF_ROLES = [
  "admin",
  "manager",
  "support",
  "warehouse_manager",
] as const;

export type StaffRole = (typeof STAFF_ROLES)[number];

export const ROLE_LABELS: Record<string, string> = {
  admin: "Administrator",
  manager: "Manager",
  support: "Support Agent",
  warehouse_manager: "Warehouse Manager",
  customer: "Customer",
};

export const KNOWN_PERMISSIONS = [
  { name: "products.manage", label: "Manage Products" },
  { name: "orders.manage", label: "Manage Orders" },
  { name: "users.manage", label: "Manage Users" },
  { name: "inventory.manage", label: "Manage Inventory" },
  { name: "analytics.view", label: "View Analytics" },
  { name: "reviews.moderate", label: "Moderate Reviews" },
] as const;

export const PRODUCT_STATUSES = ["active", "inactive", "draft"] as const;
