"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useMemo, useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Spinner } from "@/components/ui/Spinner";
import { useCartMutations, useCartQuery } from "@/hooks/useCartQuery";
import { api, ApiClientError } from "@/lib/api";
import { PAYMENT_GATEWAYS, type PaymentGatewayId } from "@/lib/constants";
import { createIdempotencyKey, formatMoney } from "@/lib/format";
import { useAuthStore } from "@/stores/auth-store";
import type { Address } from "@/types/auth";
import type { Order, OrderAddress } from "@/types/order";

type Step = "address" | "shipping" | "coupon" | "summary" | "payment";

const STEPS: Step[] = ["address", "shipping", "coupon", "summary", "payment"];

type ShippingMethod = {
  code: string;
  name: string;
  price?: number;
  estimated_days?: string | number;
  [key: string]: unknown;
};

const emptyAddress: OrderAddress = {
  first_name: "",
  last_name: "",
  phone: "",
  address_line_1: "",
  address_line_2: "",
  city: "",
  state: "",
  postal_code: "",
  country: "US",
};

export default function CheckoutPage() {
  const router = useRouter();
  const accessToken = useAuthStore((s) => s.accessToken);
  const { data: cart, isLoading, error } = useCartQuery();
  const { applyCoupon, removeCoupon } = useCartMutations();

  const [step, setStep] = useState<Step>("address");
  const [shippingAddress, setShippingAddress] =
    useState<OrderAddress>(emptyAddress);
  const [billingSame, setBillingSame] = useState(true);
  const [billingAddress, setBillingAddress] =
    useState<OrderAddress>(emptyAddress);
  const [shippingMethod, setShippingMethod] = useState<string>("");
  const [coupon, setCoupon] = useState("");
  const [gateway, setGateway] = useState<PaymentGatewayId>("stripe");
  const [busy, setBusy] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);

  const addressesQuery = useQuery({
    queryKey: ["addresses"],
    enabled: Boolean(accessToken),
    queryFn: async () => {
      const data = await api.get<Address[]>("/users/me/addresses");
      return Array.isArray(data) ? data : [];
    },
  });

  const shippingQuery = useQuery({
    queryKey: ["shipping-methods", shippingAddress.country, cart?.totals?.total],
    enabled: step === "shipping" && Boolean(shippingAddress.country),
    queryFn: async () => {
      try {
        const methods = await api.get<ShippingMethod[]>("/shipping/methods");
        if (Array.isArray(methods) && methods.length) return methods;
      } catch {
        /* fall through to rates */
      }
      try {
        const rates = await api.post<ShippingMethod[]>("/shipping/rates", {
          country: shippingAddress.country,
          order_amount: cart?.totals?.total ?? 0,
        });
        return Array.isArray(rates) ? rates : [];
      } catch {
        return [
          { code: "standard", name: "Standard shipping", price: 0 },
          { code: "express", name: "Express shipping", price: 0 },
        ];
      }
    },
  });

  const stepIndex = STEPS.indexOf(step);
  const currency = cart?.totals?.currency || "USD";

  const canContinue = useMemo(() => {
    if (step === "address") {
      return Boolean(
        shippingAddress.first_name &&
          shippingAddress.last_name &&
          shippingAddress.address_line_1 &&
          shippingAddress.city &&
          shippingAddress.postal_code &&
          shippingAddress.country,
      );
    }
    if (step === "shipping") return Boolean(shippingMethod);
    return true;
  }, [step, shippingAddress, shippingMethod]);

  if (!accessToken) {
    return (
      <EmptyState
        title="Sign in to checkout"
        description="Orders require an authenticated account."
        action={
          <Link
            href="/login?next=/checkout"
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

  if (error || !cart?.items?.length || !cart.cart?.id) {
    return (
      <EmptyState
        title="Nothing to checkout"
        description={
          error instanceof ApiClientError
            ? error.message
            : "Add items to your cart first."
        }
        action={
          <Link href="/cart" className="text-sm font-semibold text-[color:var(--color-accent)]">
            View cart
          </Link>
        }
      />
    );
  }

  const updateShip = (field: keyof OrderAddress, value: string) =>
    setShippingAddress((prev) => ({ ...prev, [field]: value }));

  const updateBill = (field: keyof OrderAddress, value: string) =>
    setBillingAddress((prev) => ({ ...prev, [field]: value }));

  const placeOrder = async () => {
    setBusy(true);
    setFormError(null);
    try {
      const order = await api.post<Order>(
        "/orders",
        {
          cart_id: cart.cart!.id,
          shipping_address: shippingAddress,
          billing_address: billingSame ? shippingAddress : billingAddress,
        },
        { idempotencyKey: createIdempotencyKey() },
      );

      const payment = await api.post<{
        id: string;
        checkout_url?: string | null;
        status?: string;
      }>(
        "/payments",
        { order_id: order.id, gateway },
        { idempotencyKey: createIdempotencyKey() },
      );

      if (payment?.id) {
        try {
          await api.post(`/payments/${payment.id}/verify`);
        } catch {
          /* verify may be async for some gateways */
        }
      }

      if (payment?.checkout_url && gateway !== "cod") {
        window.location.href = payment.checkout_url;
        return;
      }

      router.push(`/order/success?order_id=${order.id}`);
    } catch (err) {
      setFormError(
        err instanceof ApiClientError
          ? err.message
          : "Checkout failed. Please try again.",
      );
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="page-pad max-w-3xl">
      <h1 className="page-title">Checkout</h1>
      <p className="page-lead">Complete your order in a few steps.</p>

      <ol className="mt-8 flex flex-wrap gap-2 text-xs font-semibold uppercase tracking-wider">
        {STEPS.map((s, i) => (
          <li
            key={s}
            className={
              i <= stepIndex
                ? "text-[color:var(--color-accent)]"
                : "text-[color:var(--color-ink)]/35"
            }
          >
            {i + 1}. {s}
            {i < STEPS.length - 1 ? " ·" : ""}
          </li>
        ))}
      </ol>

      <div className="mt-8 space-y-6 animate-fade-up">
        {step === "address" && (
          <div className="space-y-4">
            {addressesQuery.data && addressesQuery.data.length > 0 && (
              <label className="block text-sm">
                Use saved address
                <select
                  className="mt-1 w-full rounded-md border border-[color:var(--color-ink)]/15 bg-white px-3 py-2"
                  defaultValue=""
                  onChange={(e) => {
                    const addr = addressesQuery.data?.find(
                      (a) => a.id === e.target.value,
                    );
                    if (!addr) return;
                    setShippingAddress({
                      first_name: addr.first_name,
                      last_name: addr.last_name,
                      phone: addr.phone ?? "",
                      address_line_1: addr.address_line_1,
                      address_line_2: addr.address_line_2 ?? "",
                      city: addr.city,
                      state: addr.state ?? "",
                      postal_code: addr.postal_code,
                      country: addr.country,
                    });
                  }}
                >
                  <option value="">Select…</option>
                  {addressesQuery.data.map((a) => (
                    <option key={a.id} value={a.id}>
                      {a.label || `${a.first_name} ${a.last_name}`} — {a.city}
                    </option>
                  ))}
                </select>
              </label>
            )}
            <div className="grid gap-3 sm:grid-cols-2">
              <Input
                label="First name"
                value={shippingAddress.first_name || ""}
                onChange={(e) => updateShip("first_name", e.target.value)}
              />
              <Input
                label="Last name"
                value={shippingAddress.last_name || ""}
                onChange={(e) => updateShip("last_name", e.target.value)}
              />
            </div>
            <Input
              label="Phone"
              value={shippingAddress.phone || ""}
              onChange={(e) => updateShip("phone", e.target.value)}
            />
            <Input
              label="Address line 1"
              value={shippingAddress.address_line_1 || ""}
              onChange={(e) => updateShip("address_line_1", e.target.value)}
            />
            <Input
              label="Address line 2"
              value={shippingAddress.address_line_2 || ""}
              onChange={(e) => updateShip("address_line_2", e.target.value)}
            />
            <div className="grid gap-3 sm:grid-cols-3">
              <Input
                label="City"
                value={shippingAddress.city || ""}
                onChange={(e) => updateShip("city", e.target.value)}
              />
              <Input
                label="State"
                value={shippingAddress.state || ""}
                onChange={(e) => updateShip("state", e.target.value)}
              />
              <Input
                label="Postal code"
                value={shippingAddress.postal_code || ""}
                onChange={(e) => updateShip("postal_code", e.target.value)}
              />
            </div>
            <Input
              label="Country (ISO)"
              value={shippingAddress.country || ""}
              onChange={(e) =>
                updateShip("country", e.target.value.toUpperCase().slice(0, 2))
              }
              maxLength={2}
            />
            <label className="flex items-center gap-2 text-sm">
              <input
                type="checkbox"
                checked={billingSame}
                onChange={(e) => setBillingSame(e.target.checked)}
              />
              Billing address same as shipping
            </label>
            {!billingSame && (
              <div className="space-y-3 border-t border-[color:var(--color-ink)]/10 pt-4">
                <p className="text-sm font-semibold">Billing address</p>
                <div className="grid gap-3 sm:grid-cols-2">
                  <Input
                    label="First name"
                    value={billingAddress.first_name || ""}
                    onChange={(e) => updateBill("first_name", e.target.value)}
                  />
                  <Input
                    label="Last name"
                    value={billingAddress.last_name || ""}
                    onChange={(e) => updateBill("last_name", e.target.value)}
                  />
                </div>
                <Input
                  label="Address line 1"
                  value={billingAddress.address_line_1 || ""}
                  onChange={(e) =>
                    updateBill("address_line_1", e.target.value)
                  }
                />
                <div className="grid gap-3 sm:grid-cols-3">
                  <Input
                    label="City"
                    value={billingAddress.city || ""}
                    onChange={(e) => updateBill("city", e.target.value)}
                  />
                  <Input
                    label="Postal code"
                    value={billingAddress.postal_code || ""}
                    onChange={(e) =>
                      updateBill("postal_code", e.target.value)
                    }
                  />
                  <Input
                    label="Country"
                    value={billingAddress.country || ""}
                    onChange={(e) =>
                      updateBill(
                        "country",
                        e.target.value.toUpperCase().slice(0, 2),
                      )
                    }
                    maxLength={2}
                  />
                </div>
              </div>
            )}
          </div>
        )}

        {step === "shipping" && (
          <div className="space-y-3">
            {shippingQuery.isLoading && <Spinner />}
            {(shippingQuery.data ?? []).map((method) => (
              <label
                key={method.code}
                className="flex cursor-pointer items-center justify-between gap-4 border border-[color:var(--color-ink)]/10 px-4 py-3"
              >
                <span className="flex items-center gap-3 text-sm">
                  <input
                    type="radio"
                    name="shipping"
                    checked={shippingMethod === method.code}
                    onChange={() => setShippingMethod(method.code)}
                  />
                  {method.name || method.code}
                </span>
                {typeof method.price === "number" && (
                  <span className="text-sm">
                    {formatMoney(currency, method.price)}
                  </span>
                )}
              </label>
            ))}
            {!shippingQuery.isLoading &&
              (shippingQuery.data?.length ?? 0) === 0 && (
                <p className="text-sm text-[color:var(--color-ink)]/60">
                  No shipping methods returned. You can still continue.
                </p>
              )}
          </div>
        )}

        {step === "coupon" && (
          <div className="space-y-4">
            {cart.cart?.coupon_code ? (
              <div className="flex items-center justify-between text-sm">
                <span>Applied: {cart.cart.coupon_code}</span>
                <Button variant="ghost" onClick={() => removeCoupon.mutate()}>
                  Remove
                </Button>
              </div>
            ) : (
              <form
                className="flex gap-2"
                onSubmit={async (e) => {
                  e.preventDefault();
                  setFormError(null);
                  try {
                    await applyCoupon.mutateAsync(coupon.trim());
                  } catch (err) {
                    setFormError(
                      err instanceof ApiClientError
                        ? err.message
                        : "Coupon failed",
                    );
                  }
                }}
              >
                <Input
                  placeholder="Coupon code"
                  value={coupon}
                  onChange={(e) => setCoupon(e.target.value)}
                />
                <Button type="submit" variant="secondary">
                  Apply
                </Button>
              </form>
            )}
            <p className="text-sm text-[color:var(--color-ink)]/55">
              Coupons are optional — continue when ready.
            </p>
          </div>
        )}

        {step === "summary" && (
          <div className="space-y-4 bg-[color:var(--color-mist)] p-6">
            <h2 className="font-display text-xl font-semibold">Order summary</h2>
            <ul className="space-y-2 text-sm">
              {cart.items.map((item) => (
                <li key={item.id} className="flex justify-between gap-4">
                  <span>
                    {item.product_name} × {item.quantity}
                  </span>
                  <span>{formatMoney(currency, item.line_total)}</span>
                </li>
              ))}
            </ul>
            <dl className="space-y-1 border-t border-[color:var(--color-ink)]/10 pt-3 text-sm">
              <div className="flex justify-between">
                <dt>Subtotal</dt>
                <dd>{formatMoney(currency, cart.totals.subtotal)}</dd>
              </div>
              <div className="flex justify-between">
                <dt>Discount</dt>
                <dd>-{formatMoney(currency, cart.totals.discount)}</dd>
              </div>
              <div className="flex justify-between">
                <dt>Tax</dt>
                <dd>{formatMoney(currency, cart.totals.tax)}</dd>
              </div>
              <div className="flex justify-between font-semibold">
                <dt>Total</dt>
                <dd>{formatMoney(currency, cart.totals.total)}</dd>
              </div>
            </dl>
            <p className="text-xs text-[color:var(--color-ink)]/50">
              Ship to {shippingAddress.first_name} {shippingAddress.last_name},{" "}
              {shippingAddress.city} · Method: {shippingMethod || "—"}
            </p>
          </div>
        )}

        {step === "payment" && (
          <div className="space-y-3">
            <p className="text-sm text-[color:var(--color-ink)]/65">
              Choose a payment gateway. Final amounts come from the server.
            </p>
            {PAYMENT_GATEWAYS.map((g) => (
              <label
                key={g.id}
                className="flex cursor-pointer items-center gap-3 border border-[color:var(--color-ink)]/10 px-4 py-3 text-sm"
              >
                <input
                  type="radio"
                  name="gateway"
                  checked={gateway === g.id}
                  onChange={() => setGateway(g.id)}
                />
                {g.label}
              </label>
            ))}
          </div>
        )}
      </div>

      {formError && (
        <p className="mt-4 text-sm text-red-600">{formError}</p>
      )}

      <div className="mt-8 flex flex-wrap gap-3">
        {stepIndex > 0 && (
          <Button
            variant="ghost"
            onClick={() => setStep(STEPS[stepIndex - 1])}
            disabled={busy}
          >
            Back
          </Button>
        )}
        {step !== "payment" ? (
          <Button
            onClick={() => setStep(STEPS[stepIndex + 1])}
            disabled={!canContinue && step !== "coupon" && step !== "summary"}
          >
            Continue
          </Button>
        ) : (
          <Button onClick={placeOrder} loading={busy} variant="warm">
            Place order & pay
          </Button>
        )}
      </div>
    </div>
  );
}
