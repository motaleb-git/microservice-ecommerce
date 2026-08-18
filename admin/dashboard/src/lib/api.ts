import { API_URL } from "./constants";
import type { ApiEnvelope } from "@/types";

export class ApiClientError extends Error {
  status: number;
  errors?: Record<string, string[]>;
  body?: unknown;

  constructor(
    message: string,
    status: number,
    errors?: Record<string, string[]>,
    body?: unknown,
  ) {
    super(message);
    this.name = "ApiClientError";
    this.status = status;
    this.errors = errors;
    this.body = body;
  }
}

type RequestOptions = {
  method?: string;
  body?: unknown;
  token?: string | null;
  params?: Record<string, string | number | boolean | undefined | null>;
  headers?: Record<string, string>;
};

function buildUrl(path: string, params?: RequestOptions["params"]): string {
  const base = API_URL.replace(/\/$/, "");
  const normalized = path.startsWith("/") ? path : `/${path}`;
  const url = new URL(`${base}${normalized}`);
  if (params) {
    Object.entries(params).forEach(([key, value]) => {
      if (value === undefined || value === null || value === "") return;
      url.searchParams.set(key, String(value));
    });
  }
  return url.toString();
}

export async function apiRequest<T>(
  path: string,
  options: RequestOptions = {},
): Promise<ApiEnvelope<T>> {
  const { method = "GET", body, token, params, headers = {} } = options;

  const init: RequestInit = {
    method,
    headers: {
      Accept: "application/json",
      ...(body !== undefined ? { "Content-Type": "application/json" } : {}),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...headers,
    },
  };

  if (body !== undefined) {
    init.body = JSON.stringify(body);
  }

  const response = await fetch(buildUrl(path, params), init);
  const text = await response.text();
  let payload: ApiEnvelope<T> | null = null;

  if (text) {
    try {
      payload = JSON.parse(text) as ApiEnvelope<T>;
    } catch {
      throw new ApiClientError(
        text || "Invalid JSON response",
        response.status,
        undefined,
        text,
      );
    }
  }

  if (!response.ok || payload?.success === false) {
    throw new ApiClientError(
      payload?.message || response.statusText || "Request failed",
      response.status,
      payload?.errors,
      payload,
    );
  }

  if (!payload) {
    return {
      success: true,
      message: "OK",
      data: null as T,
    };
  }

  return payload;
}

export function unwrapList<T>(data: T | T[] | null | undefined): T[] {
  if (!data) return [];
  if (Array.isArray(data)) return data;
  return [data];
}
