export type ApiMeta = {
  page?: number;
  limit?: number;
  total?: number;
  total_pages?: number;
};

export type ApiEnvelope<T> = {
  success: boolean;
  message: string;
  data: T;
  meta?: ApiMeta;
  errors?: Record<string, string[]>;
};

export type AuthUser = {
  id: string;
  email: string;
  name: string;
  roles: string[];
  email_verified_at?: string | null;
  created_at?: string;
};

export type AuthTokens = {
  access_token: string;
  refresh_token: string;
  token_type?: string;
  expires_in?: number;
};

export type LoginResponse = {
  user: AuthUser;
  tokens: AuthTokens;
};

export type DashboardAnalytics = {
  total_revenue?: number;
  net_revenue?: number;
  total_orders?: number;
  paid_orders?: number;
  pending_orders?: number;
  cancelled_orders?: number;
  total_customers?: number;
  total_products?: number;
  average_order_value?: number;
  conversion_rate?: number;
  refunds?: { count?: number; amount?: number };
  failed_payments?: number;
  coupons_applied?: number;
  reviews_created?: number;
};

export type RevenuePoint = {
  date?: string;
  gross_revenue?: number;
  net_revenue?: number;
  refund_amount?: number;
};

export type OrdersPoint = {
  date?: string;
  order_count?: number;
  paid_order_count?: number;
  cancelled_order_count?: number;
};

export type CustomersPoint = {
  date?: string;
  new_customers?: number;
  total_customers?: number;
};

export type TopProduct = {
  product_id?: string;
  sku?: string;
  name?: string;
  units_sold?: number;
  revenue?: number;
  order_count?: number;
  average_rating?: number | null;
};

export type TopCategory = {
  category_id?: string;
  name?: string;
  units_sold?: number;
  revenue?: number;
  order_count?: number;
};

export type SalesPoint = {
  date?: string;
  month?: string;
  gross_revenue?: number;
  net_revenue?: number;
  order_count?: number;
  paid_order_count?: number;
};

export type Product = {
  id: string;
  name: string;
  slug?: string;
  description?: string | null;
  short_description?: string | null;
  type?: string;
  sku: string;
  barcode?: string | null;
  price: number;
  compare_at_price?: number | null;
  status: string;
  is_featured?: boolean;
  category?: Category | null;
  brand?: Brand | null;
  created_at?: string;
  updated_at?: string;
};

export type Category = {
  id: string;
  parent_id?: string | null;
  name: string;
  slug?: string;
  description?: string | null;
  is_active?: boolean;
  sort_order?: number;
  children?: Category[];
};

export type Brand = {
  id: string;
  name: string;
  slug?: string;
  description?: string | null;
  logo_url?: string | null;
  is_active?: boolean;
};

export type Warehouse = {
  id: string;
  name: string;
  code?: string;
  is_active?: boolean;
};

export type StockLevel = {
  id?: string;
  sku: string;
  quantity?: number;
  reserved?: number;
  available?: number;
  warehouse?: Warehouse;
  warehouse_id?: string;
};

export type Order = {
  id: string;
  order_number?: string;
  status?: string;
  total?: number;
  currency?: string;
  user_id?: string;
  created_at?: string;
  updated_at?: string;
  items?: OrderItem[];
};

export type OrderItem = {
  id?: string;
  product_id?: string;
  sku?: string;
  name?: string;
  quantity?: number;
  unit_price?: number;
  total?: number;
};

export type TimelineEvent = {
  id?: string;
  status?: string;
  note?: string | null;
  created_at?: string;
};

export type Payment = {
  id: string;
  order_id?: string;
  amount?: number;
  currency?: string;
  status?: string;
  gateway?: string;
  created_at?: string;
};

export type ShippingMethod = {
  id: string;
  code?: string;
  name: string;
  carrier?: string;
  estimated_days_min?: number;
  estimated_days_max?: number;
  is_active?: boolean;
};

export type Shipment = {
  id: string;
  order_id?: string;
  status?: string;
  tracking_number?: string | null;
  carrier?: string | null;
  created_at?: string;
};

export type Coupon = {
  id: string;
  code: string;
  name: string;
  type: string;
  value: number;
  min_order_amount?: number | null;
  max_discount_amount?: number | null;
  usage_limit?: number | null;
  usage_limit_per_user?: number | null;
  starts_at?: string | null;
  expires_at?: string | null;
  is_active?: boolean;
};

export type Review = {
  id: string;
  product_id: string;
  user_id?: string;
  rating: number;
  title?: string | null;
  body?: string | null;
  status: string;
  verified_purchase?: boolean;
  helpful_count?: number;
  created_at?: string;
};

export type NotificationItem = {
  id: string;
  title?: string;
  body?: string;
  channel?: string;
  read_at?: string | null;
  created_at?: string;
};
