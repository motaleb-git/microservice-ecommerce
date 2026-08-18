export type ProductImage = {
  id: string;
  url: string;
  alt_text?: string | null;
  sort_order?: number;
  is_primary?: boolean;
};

export type Category = {
  id: string;
  parent_id?: string | null;
  name: string;
  slug: string;
  description?: string | null;
  is_active?: boolean;
  sort_order?: number;
  children?: Category[];
};

export type Brand = {
  id: string;
  name: string;
  slug: string;
  description?: string | null;
};

export type ProductVariant = {
  id: string;
  sku?: string;
  name?: string;
  price?: number;
  compare_at_price?: number | null;
  [key: string]: unknown;
};

export type Product = {
  id: string;
  name: string;
  slug: string;
  description?: string | null;
  short_description?: string | null;
  type?: string;
  sku?: string;
  barcode?: string | null;
  price: number;
  compare_at_price?: number | null;
  status?: string;
  is_featured?: boolean;
  rating_avg?: number;
  rating_count?: number;
  seo_title?: string | null;
  seo_description?: string | null;
  category?: Category | null;
  brand?: Brand | null;
  variants?: ProductVariant[];
  images?: ProductImage[];
  specifications?: Array<{ id?: string; name?: string; value?: string; [key: string]: unknown }>;
  tags?: Array<{ id?: string; name?: string; slug?: string }>;
  created_at?: string;
  updated_at?: string;
  currency?: string;
};
