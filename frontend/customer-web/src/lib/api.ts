import { API_URL } from "@/lib/constants";
import type { ApiErrorBody, ApiSuccess } from "@/types/api";

type TokenGetter = () => string | null | undefined;

let accessTokenGetter: TokenGetter = () => null;
let guestTokenGetter: TokenGetter = () => null;

export function setAuthTokenGetter(getter: TokenGetter): void {
  accessTokenGetter = getter;
}

export function setGuestTokenGetter(getter: TokenGetter): void {
  guestTokenGetter = getter;
}

export class ApiClientError extends Error {
  status: number;
  errors: Record<string, string[] | string> | string[] | null;
  body: unknown;

  constructor(
    message: string,
    status: number,
    errors: Record<string, string[] | string> | string[] | null = null,
    body: unknown = null,
  ) {
    super(message);
    this.name = "ApiClientError";
    this.status = status;
    this.errors = errors;
    this.body = body;
  }
}

function requestId(): string {
  if (typeof crypto !== "undefined" && crypto.randomUUID) {
    return crypto.randomUUID();
  }
  return `req-${Date.now()}-${Math.random().toString(36).slice(2)}`;
}

type RequestOptions = {
  params?: Record<string, string | number | boolean | undefined | null>;
  body?: unknown;
  idempotencyKey?: string;
  headers?: Record<string, string>;
  signal?: AbortSignal;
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

async function requestEnvelope<T>(
  method: string,
  path: string,
  options: RequestOptions = {},
): Promise<ApiSuccess<T>> {
  const headers: Record<string, string> = {
    Accept: "application/json",
    "X-Request-ID": requestId(),
    ...options.headers,
  };

  const accessToken = accessTokenGetter();
  if (accessToken) {
    headers.Authorization = `Bearer ${accessToken}`;
  }

  const guestToken = guestTokenGetter();
  if (guestToken) {
    headers["X-Guest-Cart-Token"] = guestToken;
  }

  if (options.idempotencyKey) {
    headers["Idempotency-Key"] = options.idempotencyKey;
  }

  let body: string | undefined;
  if (options.body !== undefined && options.body !== null) {
    headers["Content-Type"] = "application/json";
    body = JSON.stringify(options.body);
  }

  let response: Response;
  try {
    response = await fetch(buildUrl(path, options.params), {
      method,
      headers,
      body,
      signal: options.signal,
    });
  } catch (error) {
    throw new ApiClientError(
      error instanceof Error ? error.message : "Network request failed",
      0,
    );
  }

  const contentType = response.headers.get("content-type") ?? "";
  const isJson = contentType.includes("application/json");
  const payload = isJson ? await response.json().catch(() => null) : null;

  if (!response.ok) {
    const err = (payload ?? {}) as ApiErrorBody;
    throw new ApiClientError(
      err.message || `Request failed with status ${response.status}`,
      response.status,
      err.errors ?? null,
      payload,
    );
  }

  if (payload && typeof payload === "object" && "data" in payload) {
    return payload as ApiSuccess<T>;
  }

  return {
    success: true,
    message: "",
    data: payload as T,
    meta: null,
  };
}

async function request<T>(
  method: string,
  path: string,
  options: RequestOptions = {},
): Promise<T> {
  const envelope = await requestEnvelope<T>(method, path, options);
  return envelope.data;
}

export const api = {
  get<T>(path: string, options?: Omit<RequestOptions, "body">) {
    return request<T>("GET", path, options);
  },
  getEnvelope<T>(path: string, options?: Omit<RequestOptions, "body">) {
    return requestEnvelope<T>("GET", path, options);
  },
  post<T>(path: string, body?: unknown, options?: Omit<RequestOptions, "body">) {
    return request<T>("POST", path, { ...options, body });
  },
  put<T>(path: string, body?: unknown, options?: Omit<RequestOptions, "body">) {
    return request<T>("PUT", path, { ...options, body });
  },
  patch<T>(path: string, body?: unknown, options?: Omit<RequestOptions, "body">) {
    return request<T>("PATCH", path, { ...options, body });
  },
  delete<T>(path: string, options?: Omit<RequestOptions, "body">) {
    return request<T>("DELETE", path, options);
  },
};
