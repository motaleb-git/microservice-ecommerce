"use client";

import Link from "next/link";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Spinner } from "@/components/ui/Spinner";
import { useCartMutations, useCartQuery } from "@/hooks/useCartQuery";
import { ApiClientError } from "@/lib/api";
import { formatMoney } from "@/lib/format";
import { useState } from "react";

export default function CartPage() {
  const { data, isLoading, error, refetch } = useCartQuery();
  const { updateItem, removeItem, clearCart, applyCoupon, removeCoupon } =
    useCartMutations();
  const [coupon, setCoupon] = useState("");
  const [msg, setMsg] = useState<string | null>(null);

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner />
      </div>
    );
  }

  if (error) {
    return (
      <EmptyState
        title="Cart unavailable"
        description={
          error instanceof ApiClientError
            ? error.message
            : "We could not load your cart."
        }
        action={
          <Button variant="secondary" onClick={() => refetch()}>
            Retry
          </Button>
        }
      />
    );
  }

  const items = data?.items ?? [];
  const totals = data?.totals;

  if (items.length === 0) {
    return (
      <EmptyState
        title="Your cart is empty"
        description="Add something from the shop to get started."
        action={
          <Link
            href="/shop"
            className="text-sm font-semibold text-[color:var(--color-accent)]"
          >
            Continue shopping
          </Link>
        }
      />
    );
  }

  const currency = totals?.currency || "USD";

  return (
    <div className="page-pad">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="page-title">Cart</h1>
          <p className="page-lead">
            {totals?.item_count ?? items.length} item
            {(totals?.item_count ?? items.length) === 1 ? "" : "s"}
          </p>
        </div>
        <Button
          variant="ghost"
          loading={clearCart.isPending}
          onClick={() => clearCart.mutate()}
        >
          Clear cart
        </Button>
      </div>

      <div className="mt-10 grid gap-10 lg:grid-cols-[1fr_320px]">
        <ul className="space-y-6">
          {items.map((item) => (
            <li
              key={item.id}
              className="flex flex-wrap items-center justify-between gap-4 border-b border-[color:var(--color-ink)]/10 pb-6"
            >
              <div>
                <p className="font-display text-lg font-semibold">
                  {item.product_name}
                </p>
                <p className="mt-1 text-sm text-[color:var(--color-ink)]/60">
                  {formatMoney(currency, item.unit_price)} each
                </p>
              </div>
              <div className="flex items-center gap-3">
                <input
                  type="number"
                  min={1}
                  className="w-20 rounded-md border border-[color:var(--color-ink)]/15 px-2 py-2 text-sm"
                  value={item.quantity}
                  onChange={(e) => {
                    const quantity = Math.max(1, Number(e.target.value) || 1);
                    updateItem.mutate({ id: item.id, quantity });
                  }}
                />
                <p className="min-w-[5rem] text-right text-sm font-medium">
                  {formatMoney(currency, item.line_total)}
                </p>
                <button
                  type="button"
                  className="text-sm text-[color:var(--color-warm)]"
                  onClick={() => removeItem.mutate(item.id)}
                >
                  Remove
                </button>
              </div>
            </li>
          ))}
        </ul>

        <aside className="h-fit space-y-4 bg-[color:var(--color-mist)] p-6">
          <h2 className="font-display text-xl font-semibold">Summary</h2>
          <dl className="space-y-2 text-sm">
            <div className="flex justify-between">
              <dt>Subtotal</dt>
              <dd>{formatMoney(currency, totals?.subtotal ?? 0)}</dd>
            </div>
            <div className="flex justify-between">
              <dt>Discount</dt>
              <dd>-{formatMoney(currency, totals?.discount ?? 0)}</dd>
            </div>
            <div className="flex justify-between">
              <dt>Tax</dt>
              <dd>{formatMoney(currency, totals?.tax ?? 0)}</dd>
            </div>
            <div className="flex justify-between">
              <dt>Shipping (est.)</dt>
              <dd>{formatMoney(currency, totals?.shipping_estimate ?? 0)}</dd>
            </div>
            <div className="flex justify-between border-t border-[color:var(--color-ink)]/10 pt-3 text-base font-semibold">
              <dt>Total</dt>
              <dd>{formatMoney(currency, totals?.total ?? 0)}</dd>
            </div>
          </dl>

          <div className="space-y-2 pt-2">
            {data?.cart?.coupon_code ? (
              <div className="flex items-center justify-between text-sm">
                <span>Coupon: {data.cart.coupon_code}</span>
                <button
                  type="button"
                  className="text-[color:var(--color-warm)]"
                  onClick={() => removeCoupon.mutate()}
                >
                  Remove
                </button>
              </div>
            ) : (
              <form
                className="flex gap-2"
                onSubmit={async (e) => {
                  e.preventDefault();
                  setMsg(null);
                  try {
                    await applyCoupon.mutateAsync(coupon.trim());
                    setCoupon("");
                    setMsg("Coupon applied");
                  } catch (err) {
                    setMsg(
                      err instanceof ApiClientError
                        ? err.message
                        : "Invalid coupon",
                    );
                  }
                }}
              >
                <Input
                  name="coupon"
                  placeholder="Coupon code"
                  value={coupon}
                  onChange={(e) => setCoupon(e.target.value)}
                />
                <Button type="submit" variant="secondary" loading={applyCoupon.isPending}>
                  Apply
                </Button>
              </form>
            )}
            {msg && <p className="text-xs text-[color:var(--color-accent)]">{msg}</p>}
          </div>

          <Link
            href="/checkout"
            className="mt-4 inline-flex w-full items-center justify-center rounded-md bg-[color:var(--color-accent)] px-4 py-3 text-sm font-semibold text-white hover:brightness-110"
          >
            Checkout
          </Link>
        </aside>
      </div>
    </div>
  );
}
