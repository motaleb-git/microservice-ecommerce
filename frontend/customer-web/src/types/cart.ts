export type CartTotals = {
  subtotal: number;
  discount: number;
  tax: number;
  shipping_estimate: number;
  total: number;
  currency: string;
  item_count: number;
};

export type CartItem = {
  id: string;
  product_id: string;
  variant_id?: string | null;
  sku?: string | null;
  product_name: string;
  quantity: number;
  unit_price: number;
  compare_at_price?: number | null;
  line_total: number;
};

export type CartSummary = {
  id: string;
  auth_user_id?: string | null;
  status?: string;
  currency?: string;
  coupon_code?: string | null;
};

export type CartPayload = {
  cart: CartSummary | null;
  items: CartItem[];
  totals: CartTotals;
  guest_token?: string | null;
  is_authenticated?: boolean;
};
