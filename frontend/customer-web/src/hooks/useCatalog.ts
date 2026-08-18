"use client";

import { useQuery } from "@tanstack/react-query";
import { api, ApiClientError } from "@/lib/api";
import { isUuid } from "@/lib/format";
import type { Brand, Category, Product } from "@/types/catalog";

export function useProducts(params?: {
  featured?: number | boolean;
  category_id?: string;
  brand_id?: string;
  q?: string;
  sort?: string;
  direction?: string;
  limit?: number;
  page?: number;
}) {
  return useQuery({
    queryKey: ["products", params],
    queryFn: async () => {
      const featured =
        params?.featured === true || params?.featured === 1
          ? 1
          : params?.featured === false || params?.featured === 0
            ? 0
            : undefined;

      const envelope = await api.getEnvelope<Product[]>("/products", {
        params: {
          featured,
          category_id: params?.category_id,
          brand_id: params?.brand_id,
          q: params?.q,
          sort: params?.sort,
          direction: params?.direction,
          limit: params?.limit ?? 20,
          page: params?.page,
        },
      });

      return {
        products: Array.isArray(envelope.data) ? envelope.data : [],
        meta: envelope.meta ?? null,
      };
    },
  });
}

export function useCategories() {
  return useQuery({
    queryKey: ["categories"],
    queryFn: async () => {
      const data = await api.get<Category[] | { data?: Category[] }>("/categories");
      return Array.isArray(data) ? data : [];
    },
  });
}

export function useBrands() {
  return useQuery({
    queryKey: ["brands"],
    queryFn: async () => {
      const data = await api.get<Brand[]>("/brands");
      return Array.isArray(data) ? data : [];
    },
  });
}

export async function resolveProductBySlugOrId(
  slugOrId: string,
): Promise<Product> {
  if (isUuid(slugOrId)) {
    try {
      return await api.get<Product>(`/products/${slugOrId}`);
    } catch (error) {
      if (!(error instanceof ApiClientError) || error.status !== 404) {
        throw error;
      }
    }
  }

  try {
    return await api.get<Product>(`/products/${slugOrId}`);
  } catch (error) {
    if (!(error instanceof ApiClientError) || error.status !== 404) {
      throw error;
    }
  }

  const envelope = await api.getEnvelope<Product[]>("/products", {
    params: { q: slugOrId, limit: 50 },
  });
  const list = Array.isArray(envelope.data) ? envelope.data : [];
  const match = list.find((p) => p.slug === slugOrId);
  if (!match) {
    throw new ApiClientError("Product not found", 404);
  }
  return api.get<Product>(`/products/${match.id}`);
}

export function useProduct(slugOrId: string | undefined) {
  return useQuery({
    queryKey: ["product", slugOrId],
    enabled: Boolean(slugOrId),
    queryFn: () => resolveProductBySlugOrId(slugOrId!),
  });
}

export function useCategoryBySlug(slug: string | undefined) {
  const categories = useCategories();
  const category = categories.data?.find((c) => c.slug === slug) ?? null;
  return {
    ...categories,
    category,
  };
}
