export function formatMoney(currency: string, amount: number): string {
  const code = currency || "USD";
  try {
    return new Intl.NumberFormat(undefined, {
      style: "currency",
      currency: code,
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(amount ?? 0);
  } catch {
    return `${code} ${(amount ?? 0).toFixed(2)}`;
  }
}

export function primaryImageUrl(
  images?: Array<{ url: string; is_primary?: boolean }> | null,
): string | null {
  if (!images?.length) return null;
  const primary = images.find((img) => img.is_primary) ?? images[0];
  return primary?.url ?? null;
}

export function createIdempotencyKey(): string {
  if (typeof crypto !== "undefined" && crypto.randomUUID) {
    return crypto.randomUUID();
  }
  return `idem-${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

export function isUuid(value: string): boolean {
  return /^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(
    value,
  );
}
