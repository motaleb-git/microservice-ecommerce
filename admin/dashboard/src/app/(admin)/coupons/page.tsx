"use client";

import { FormEvent, useMemo, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Select } from "@/components/ui/Select";
import { Spinner } from "@/components/ui/Spinner";
import { Badge } from "@/components/ui/Badge";
import { Table } from "@/components/ui/Table";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError } from "@/lib/api";
import { formatCurrency, formatDate } from "@/lib/format";
import type { Coupon } from "@/types";

export default function CouponsPage() {
  const { accessToken } = useAuth();
  const qc = useQueryClient();
  const [lookupCode, setLookupCode] = useState("");
  const [found, setFound] = useState<Coupon | null>(null);
  const [lookupError, setLookupError] = useState<string | null>(null);

  const [form, setForm] = useState({
    code: "",
    name: "",
    type: "percentage",
    value: "",
    is_active: "true",
  });
  const [formMessage, setFormMessage] = useState<string | null>(null);
  const [formError, setFormError] = useState<string | null>(null);

  const list = useQuery({
    queryKey: ["coupons"],
    enabled: Boolean(accessToken),
    queryFn: () => apiRequest<Coupon[]>("/coupons", { token: accessToken }),
  });
  const rows = useMemo(
    () => (Array.isArray(list.data?.data) ? list.data.data : []),
    [list.data],
  );

  const lookup = useMutation({
    mutationFn: (code: string) =>
      apiRequest<Coupon>(`/coupons/${encodeURIComponent(code)}`, {
        token: accessToken,
      }),
    onSuccess: (res) => {
      setFound(res.data);
      setLookupError(null);
    },
    onError: (err) => {
      setFound(null);
      setLookupError(err instanceof ApiClientError ? err.message : "Lookup failed");
    },
  });

  const create = useMutation({
    mutationFn: () =>
      apiRequest<Coupon>("/coupons", {
        method: "POST",
        token: accessToken,
        body: {
          code: form.code.trim(),
          name: form.name.trim(),
          type: form.type,
          value: Number(form.value),
          is_active: form.is_active === "true",
        },
      }),
    onSuccess: (res) => {
      setFormMessage(`Created coupon ${res.data.code}`);
      setFormError(null);
      setFound(res.data);
      void qc.invalidateQueries({ queryKey: ["coupons"] });
    },
    onError: (err) => {
      setFormMessage(null);
      setFormError(err instanceof ApiClientError ? err.message : "Create failed");
    },
  });

  const remove = useMutation({
    mutationFn: (id: string) =>
      apiRequest(`/coupons/${id}`, { method: "DELETE", token: accessToken }),
    onSuccess: () => {
      setFound(null);
      setFormMessage("Coupon deleted.");
      void qc.invalidateQueries({ queryKey: ["coupons"] });
    },
    onError: (err) => {
      setFormError(err instanceof ApiClientError ? err.message : "Delete failed");
    },
  });

  function onLookup(e: FormEvent) {
    e.preventDefault();
    lookup.mutate(lookupCode.trim());
  }

  function onCreate(e: FormEvent) {
    e.preventDefault();
    create.mutate();
  }

  return (
    <div className="space-y-4">
      <Card title="Coupons">
        {list.isLoading ? (
          <div className="flex justify-center py-8">
            <Spinner />
          </div>
        ) : list.isError ? (
          <EmptyState
            title="Could not load coupons"
            description={
              list.error instanceof ApiClientError
                ? list.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={rows}
            rowKey={(r) => r.id}
            empty={<EmptyState title="No coupons" />}
            columns={[
              { key: "code", header: "Code", render: (r) => r.code },
              { key: "name", header: "Name", render: (r) => r.name },
              { key: "type", header: "Type", render: (r) => r.type },
              {
                key: "value",
                header: "Value",
                render: (r) => String(r.value),
              },
              {
                key: "active",
                header: "Status",
                render: (r) => (r.is_active === false ? "inactive" : "active"),
              },
            ]}
          />
        )}
      </Card>
      <Card title="Lookup coupon">
        <p className="mb-3 text-sm text-[var(--ink-muted)]">
          Look up a coupon by code. Seeded: SAVE50, PERCENT10, FREESHIP.
        </p>
        <form onSubmit={onLookup} className="flex max-w-lg gap-2">
          <Input
            placeholder="Coupon code"
            value={lookupCode}
            onChange={(e) => setLookupCode(e.target.value)}
            required
          />
          <Button type="submit" disabled={lookup.isPending}>
            {lookup.isPending ? <Spinner className="h-4 w-4" /> : null}
            Find
          </Button>
        </form>
        {lookupError ? (
          <p className="mt-3 text-sm text-[var(--danger)]">{lookupError}</p>
        ) : null}
        {found ? (
          <div className="mt-4 rounded-md border border-[var(--border)] p-4">
            <div className="flex flex-wrap items-center gap-2">
              <p className="font-[family-name:var(--font-display)] text-lg font-semibold">
                {found.code}
              </p>
              <Badge tone={found.is_active === false ? "neutral" : "success"}>
                {found.is_active === false ? "inactive" : "active"}
              </Badge>
            </div>
            <p className="mt-1 text-sm text-[var(--ink-muted)]">{found.name}</p>
            <dl className="mt-3 grid gap-2 text-sm sm:grid-cols-3">
              <div>
                <dt className="text-[var(--ink-muted)]">Type</dt>
                <dd>{found.type}</dd>
              </div>
              <div>
                <dt className="text-[var(--ink-muted)]">Value</dt>
                <dd>
                  {found.type === "percentage"
                    ? `${found.value}%`
                    : formatCurrency(found.value)}
                </dd>
              </div>
              <div>
                <dt className="text-[var(--ink-muted)]">Expires</dt>
                <dd>{formatDate(found.expires_at)}</dd>
              </div>
            </dl>
            <Button
              className="mt-4"
              size="sm"
              variant="danger"
              onClick={() => {
                if (confirm(`Delete ${found.code}?`)) remove.mutate(found.id);
              }}
            >
              Delete
            </Button>
          </div>
        ) : !lookupError ? (
          <div className="mt-4">
            <EmptyState title="No coupon loaded" description="Search by code to inspect a coupon." />
          </div>
        ) : null}
      </Card>

      <Card title="Create coupon">
        <form onSubmit={onCreate} className="grid max-w-2xl gap-3 sm:grid-cols-2">
          <Input
            label="Code"
            required
            value={form.code}
            onChange={(e) => setForm((f) => ({ ...f, code: e.target.value }))}
          />
          <Input
            label="Name"
            required
            value={form.name}
            onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
          />
          <Select
            label="Type"
            value={form.type}
            onChange={(e) => setForm((f) => ({ ...f, type: e.target.value }))}
            options={[
              { value: "percentage", label: "Percentage" },
              { value: "fixed", label: "Fixed" },
              { value: "free_shipping", label: "Free shipping" },
            ]}
          />
          <Input
            label="Value"
            type="number"
            min="0"
            step="0.01"
            required
            value={form.value}
            onChange={(e) => setForm((f) => ({ ...f, value: e.target.value }))}
          />
          <Select
            label="Active"
            value={form.is_active}
            onChange={(e) => setForm((f) => ({ ...f, is_active: e.target.value }))}
            options={[
              { value: "true", label: "Active" },
              { value: "false", label: "Inactive" },
            ]}
          />
          <div className="sm:col-span-2">
            <Button type="submit" disabled={create.isPending}>
              Create
            </Button>
          </div>
        </form>
        {formMessage ? <p className="mt-3 text-sm text-[var(--accent)]">{formMessage}</p> : null}
        {formError ? <p className="mt-3 text-sm text-[var(--danger)]">{formError}</p> : null}
      </Card>
    </div>
  );
}
