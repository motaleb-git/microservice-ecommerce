export type OrderItem = {
  id: string;
  product_id?: string;
  variant_id?: string | null;
  sku?: string | null;
  name: string;
  quantity: number;
  unit_price: number;
  line_total: number;
};

export type OrderStatusHistory = {
  id?: string;
  status: string;
  note?: string | null;
  created_at?: string;
  [key: string]: unknown;
};

export type OrderAddress = {
  first_name?: string;
  last_name?: string;
  phone?: string | null;
  address_line_1?: string;
  address_line_2?: string | null;
  city?: string;
  state?: string | null;
  postal_code?: string;
  country?: string;
  [key: string]: unknown;
};

export type Order = {
  id: string;
  order_number?: string;
  user_id?: string;
  cart_id?: string;
  status: string;
  subtotal: number;
  discount: number;
  tax: number;
  shipping_cost: number;
  total: number;
  currency: string;
  coupon_code?: string | null;
  shipping_address?: OrderAddress | null;
  billing_address?: OrderAddress | null;
  cancelled_at?: string | null;
  items?: OrderItem[];
  status_history?: OrderStatusHistory[];
  invoice?: { id?: string; number?: string; [key: string]: unknown } | null;
  created_at?: string;
  updated_at?: string;
  [key: string]: unknown;
};

export type OrderTracking = {
  status?: string;
  carrier?: string | null;
  tracking_number?: string | null;
  events?: Array<{ status?: string; description?: string; occurred_at?: string; [key: string]: unknown }>;
  [key: string]: unknown;
};

export type CreateOrderPayload = {
  cart_id: string;
  shipping_address?: OrderAddress;
  billing_address?: OrderAddress;
};
