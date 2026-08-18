"use client";

import Link from "next/link";
import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Spinner } from "@/components/ui/Spinner";
import { api, ApiClientError } from "@/lib/api";
import { useAuthStore } from "@/stores/auth-store";
import type { Address } from "@/types/auth";

const blank: {
  type: "shipping" | "billing";
  label: string;
  first_name: string;
  last_name: string;
  phone: string;
  address_line_1: string;
  address_line_2: string;
  city: string;
  state: string;
  postal_code: string;
  country: string;
  is_default: boolean;
} = {
  type: "shipping",
  label: "",
  first_name: "",
  last_name: "",
  phone: "",
  address_line_1: "",
  address_line_2: "",
  city: "",
  state: "",
  postal_code: "",
  country: "US",
  is_default: false,
};

export default function AddressesPage() {
  const accessToken = useAuthStore((s) => s.accessToken);
  const queryClient = useQueryClient();
  const [form, setForm] = useState(blank);
  const [error, setError] = useState<string | null>(null);

  const { data, isLoading, error: loadError } = useQuery({
    queryKey: ["addresses"],
    enabled: Boolean(accessToken),
    queryFn: async () => {
      const result = await api.get<Address[]>("/users/me/addresses");
      return Array.isArray(result) ? result : [];
    },
  });

  const create = useMutation({
    mutationFn: () => api.post<Address>("/users/me/addresses", form),
    onSuccess: () => {
      setForm(blank);
      setError(null);
      queryClient.invalidateQueries({ queryKey: ["addresses"] });
    },
    onError: (err) => {
      setError(err instanceof ApiClientError ? err.message : "Save failed");
    },
  });

  const remove = useMutation({
    mutationFn: (id: string) => api.delete(`/users/me/addresses/${id}`),
    onSuccess: () =>
      queryClient.invalidateQueries({ queryKey: ["addresses"] }),
  });

  if (!accessToken) {
    return (
      <EmptyState
        title="Sign in required"
        action={
          <Link
            href="/login?next=/profile/addresses"
            className="text-sm font-semibold text-[color:var(--color-accent)]"
          >
            Sign in
          </Link>
        }
      />
    );
  }

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner />
      </div>
    );
  }

  return (
    <div className="page-pad max-w-2xl">
      <p className="text-sm">
        <Link href="/profile" className="text-[color:var(--color-accent)]">
          Profile
        </Link>{" "}
        / Addresses
      </p>
      <h1 className="page-title mt-2">Addresses</h1>
      <p className="page-lead">Shipping and billing addresses for checkout.</p>

      {loadError && (
        <p className="mt-4 text-sm text-red-600">
          {loadError instanceof ApiClientError
            ? loadError.message
            : "Could not load addresses."}
        </p>
      )}

      <ul className="mt-8 space-y-4">
        {(data ?? []).map((addr) => (
          <li
            key={addr.id}
            className="flex flex-wrap items-start justify-between gap-4 border-b border-[color:var(--color-ink)]/10 pb-4"
          >
            <div className="text-sm">
              <p className="font-semibold">
                {addr.label || addr.type}{" "}
                {addr.is_default ? (
                  <span className="text-[color:var(--color-accent)]">(default)</span>
                ) : null}
              </p>
              <p>
                {addr.first_name} {addr.last_name}
              </p>
              <p>
                {addr.address_line_1}
                {addr.address_line_2 ? `, ${addr.address_line_2}` : ""}
              </p>
              <p>
                {addr.city}
                {addr.state ? `, ${addr.state}` : ""} {addr.postal_code}
              </p>
              <p>{addr.country}</p>
            </div>
            <Button
              variant="ghost"
              onClick={() => remove.mutate(addr.id)}
              loading={remove.isPending}
            >
              Remove
            </Button>
          </li>
        ))}
        {(data?.length ?? 0) === 0 && !loadError && (
          <p className="text-sm text-[color:var(--color-ink)]/55">
            No saved addresses yet.
          </p>
        )}
      </ul>

      <form
        className="mt-10 space-y-3 border-t border-[color:var(--color-ink)]/10 pt-8"
        onSubmit={(e) => {
          e.preventDefault();
          create.mutate();
        }}
      >
        <h2 className="font-display text-xl font-semibold">Add address</h2>
        <div className="grid gap-3 sm:grid-cols-2">
          <label className="text-sm">
            Type
            <select
              className="mt-1 w-full rounded-md border border-[color:var(--color-ink)]/15 px-3 py-2"
              value={form.type}
              onChange={(e) =>
                setForm((f) => ({
                  ...f,
                  type: e.target.value as "shipping" | "billing",
                }))
              }
            >
              <option value="shipping">Shipping</option>
              <option value="billing">Billing</option>
            </select>
          </label>
          <Input
            label="Label"
            value={form.label}
            onChange={(e) => setForm((f) => ({ ...f, label: e.target.value }))}
          />
        </div>
        <div className="grid gap-3 sm:grid-cols-2">
          <Input
            label="First name"
            required
            value={form.first_name}
            onChange={(e) =>
              setForm((f) => ({ ...f, first_name: e.target.value }))
            }
          />
          <Input
            label="Last name"
            required
            value={form.last_name}
            onChange={(e) =>
              setForm((f) => ({ ...f, last_name: e.target.value }))
            }
          />
        </div>
        <Input
          label="Phone"
          value={form.phone}
          onChange={(e) => setForm((f) => ({ ...f, phone: e.target.value }))}
        />
        <Input
          label="Address line 1"
          required
          value={form.address_line_1}
          onChange={(e) =>
            setForm((f) => ({ ...f, address_line_1: e.target.value }))
          }
        />
        <Input
          label="Address line 2"
          value={form.address_line_2}
          onChange={(e) =>
            setForm((f) => ({ ...f, address_line_2: e.target.value }))
          }
        />
        <div className="grid gap-3 sm:grid-cols-3">
          <Input
            label="City"
            required
            value={form.city}
            onChange={(e) => setForm((f) => ({ ...f, city: e.target.value }))}
          />
          <Input
            label="State"
            value={form.state}
            onChange={(e) => setForm((f) => ({ ...f, state: e.target.value }))}
          />
          <Input
            label="Postal code"
            required
            value={form.postal_code}
            onChange={(e) =>
              setForm((f) => ({ ...f, postal_code: e.target.value }))
            }
          />
        </div>
        <Input
          label="Country (ISO)"
          required
          maxLength={2}
          value={form.country}
          onChange={(e) =>
            setForm((f) => ({
              ...f,
              country: e.target.value.toUpperCase().slice(0, 2),
            }))
          }
        />
        <label className="flex items-center gap-2 text-sm">
          <input
            type="checkbox"
            checked={form.is_default}
            onChange={(e) =>
              setForm((f) => ({ ...f, is_default: e.target.checked }))
            }
          />
          Set as default
        </label>
        {error && <p className="text-sm text-red-600">{error}</p>}
        <Button type="submit" loading={create.isPending}>
          Save address
        </Button>
      </form>
    </div>
  );
}
