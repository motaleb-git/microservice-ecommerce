"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { api } from "@/lib/api";
import type { CartPayload } from "@/types/cart";
import { useGuestCartStore } from "@/stores/guest-cart-store";

export const cartQueryKey = ["cart"] as const;

function syncGuestToken(payload: CartPayload) {
  if (payload.guest_token) {
    useGuestCartStore.getState().setGuestToken(payload.guest_token);
  }
}

export function useCartQuery() {
  return useQuery({
    queryKey: cartQueryKey,
    queryFn: async () => {
      const data = await api.get<CartPayload>("/cart");
      syncGuestToken(data);
      return data;
    },
  });
}

export function useCartMutations() {
  const queryClient = useQueryClient();

  const invalidate = async (data?: CartPayload) => {
    if (data) {
      syncGuestToken(data);
      queryClient.setQueryData(cartQueryKey, data);
    } else {
      await queryClient.invalidateQueries({ queryKey: cartQueryKey });
    }
  };

  const addItem = useMutation({
    mutationFn: (body: {
      product_id: string;
      variant_id?: string | null;
      quantity: number;
    }) => api.post<CartPayload>("/cart/items", body),
    onSuccess: invalidate,
  });

  const updateItem = useMutation({
    mutationFn: ({ id, quantity }: { id: string; quantity: number }) =>
      api.put<CartPayload>(`/cart/items/${id}`, { quantity }),
    onSuccess: invalidate,
  });

  const removeItem = useMutation({
    mutationFn: (id: string) => api.delete<CartPayload>(`/cart/items/${id}`),
    onSuccess: invalidate,
  });

  const clearCart = useMutation({
    mutationFn: () => api.delete<CartPayload>("/cart"),
    onSuccess: invalidate,
  });

  const applyCoupon = useMutation({
    mutationFn: (code: string) =>
      api.post<CartPayload>("/cart/coupon", { code }),
    onSuccess: invalidate,
  });

  const removeCoupon = useMutation({
    mutationFn: () => api.delete<CartPayload>("/cart/coupon"),
    onSuccess: invalidate,
  });

  const mergeCart = useMutation({
    mutationFn: (guest_token: string) =>
      api.post<CartPayload>("/cart/merge", { guest_token }),
    onSuccess: async (data) => {
      await invalidate(data);
      useGuestCartStore.getState().setGuestToken(null);
    },
  });

  return {
    addItem,
    updateItem,
    removeItem,
    clearCart,
    applyCoupon,
    removeCoupon,
    mergeCart,
  };
}
