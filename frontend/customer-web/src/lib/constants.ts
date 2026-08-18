export const BRAND_NAME = "Northline";

export const API_URL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

export const PAYMENT_GATEWAYS = [
  { id: "stripe", label: "Stripe" },
  { id: "paypal", label: "PayPal" },
  { id: "sslcommerz", label: "SSLCommerz" },
  { id: "cod", label: "Cash on Delivery" },
] as const;

export type PaymentGatewayId = (typeof PAYMENT_GATEWAYS)[number]["id"];
