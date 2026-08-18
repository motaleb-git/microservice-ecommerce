export type AuthTokens = {
  access_token: string;
  refresh_token: string;
  token_type?: string;
  expires_in?: number;
};

export type AuthUser = {
  id: string;
  email: string;
  name: string;
  email_verified_at?: string | null;
  roles?: string[];
  phone?: string | null;
  [key: string]: unknown;
};

export type AuthSessionData = {
  user?: AuthUser;
  tokens?: AuthTokens;
  access_token?: string;
  refresh_token?: string;
  [key: string]: unknown;
};

export type Address = {
  id: string;
  type: "shipping" | "billing" | string;
  label?: string | null;
  first_name: string;
  last_name: string;
  phone?: string | null;
  address_line_1: string;
  address_line_2?: string | null;
  city: string;
  state?: string | null;
  postal_code: string;
  country: string;
  is_default?: boolean;
  created_at?: string;
  updated_at?: string;
};
