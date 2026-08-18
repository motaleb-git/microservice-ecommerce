export type PaginationMeta = {
  page: number;
  limit: number;
  total: number;
};

export type ApiSuccess<T> = {
  success: true;
  message: string;
  data: T;
  meta?: PaginationMeta | null;
};

export type ApiErrorBody = {
  success?: false;
  message?: string;
  errors?: Record<string, string[] | string> | string[] | null;
  data?: unknown;
};

export type ApiError = ApiErrorBody;
