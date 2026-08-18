"use client";

import { create } from "zustand";
import { createJSONStorage, persist } from "zustand/middleware";
import { setGuestTokenGetter } from "@/lib/api";

type GuestCartState = {
  guestToken: string | null;
  setGuestToken: (token: string | null) => void;
};

export const useGuestCartStore = create<GuestCartState>()(
  persist(
    (set) => ({
      guestToken: null,
      setGuestToken: (guestToken) => set({ guestToken }),
    }),
    {
      name: "northline-guest-cart",
      storage: createJSONStorage(() => localStorage),
    },
  ),
);

setGuestTokenGetter(() => useGuestCartStore.getState().guestToken);
