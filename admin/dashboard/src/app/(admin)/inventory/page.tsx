"use client";

import { FormEvent, useMemo, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Select } from "@/components/ui/Select";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { Textarea } from "@/components/ui/Textarea";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import type { StockLevel, Warehouse } from "@/types";

export default function InventoryPage() {
  const { accessToken } = useAuth();
  const qc = useQueryClient();
  const [sku, setSku] = useState("");
  const [lookupSku, setLookupSku] = useState("");
  const [warehouseId, setWarehouseId] = useState("");
  const [qty, setQty] = useState("1");
  const [notes, setNotes] = useState("");
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  const warehouses = useQuery({
    queryKey: ["inventory", "warehouses"],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<Warehouse[]>("/inventory/warehouses", { token: accessToken }),
  });

  const stock = useQuery({
    queryKey: ["inventory", "sku", lookupSku],
    enabled: Boolean(accessToken && lookupSku),
    queryFn: () =>
      apiRequest<StockLevel[]>(`/inventory/products/${encodeURIComponent(lookupSku)}`, {
        token: accessToken,
      }),
  });

  const adjust = useMutation({
    mutationFn: () =>
      apiRequest("/inventory/adjustments", {
        method: "POST",
        token: accessToken,
        body: {
          warehouse_id: warehouseId,
          sku: lookupSku || sku,
          quantity_change: Number(qty),
          notes: notes || undefined,
        },
      }),
    onSuccess: async () => {
      setMessage("Stock adjusted successfully.");
      setError(null);
      await qc.invalidateQueries({ queryKey: ["inventory", "sku"] });
    },
    onError: (err) => {
      setMessage(null);
      setError(err instanceof ApiClientError ? err.message : "Adjustment failed");
    },
  });

  const warehouseRows = useMemo(
    () => unwrapList(warehouses.data?.data),
    [warehouses.data],
  );
  const stockRows = useMemo(() => unwrapList(stock.data?.data), [stock.data]);

  function onLookup(e: FormEvent) {
    e.preventDefault();
    setLookupSku(sku.trim());
    setError(null);
    setMessage(null);
  }

  function onAdjust(e: FormEvent) {
    e.preventDefault();
    adjust.mutate();
  }

  return (
    <div className="space-y-4">
      <Card title="Warehouses">
        {warehouses.isLoading ? (
          <div className="flex justify-center py-8">
            <Spinner />
          </div>
        ) : warehouses.isError ? (
          <EmptyState
            title="Could not load warehouses"
            description={
              warehouses.error instanceof ApiClientError
                ? warehouses.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={warehouseRows}
            rowKey={(r) => r.id}
            empty={<EmptyState title="No warehouses" />}
            columns={[
              { key: "name", header: "Name", render: (r) => r.name },
              { key: "code", header: "Code", render: (r) => r.code || "—" },
              {
                key: "active",
                header: "Active",
                render: (r) => (r.is_active === false ? "No" : "Yes"),
              },
            ]}
          />
        )}
      </Card>

      <Card title="Stock by SKU">
        <form onSubmit={onLookup} className="mb-4 flex max-w-lg gap-2">
          <Input
            placeholder="Enter SKU"
            value={sku}
            onChange={(e) => setSku(e.target.value)}
            required
          />
          <Button type="submit">Lookup</Button>
        </form>

        {!lookupSku ? (
          <EmptyState title="Look up a SKU to view stock levels" />
        ) : stock.isLoading ? (
          <Spinner />
        ) : stock.isError ? (
          <EmptyState
            title="Stock lookup failed"
            description={
              stock.error instanceof ApiClientError
                ? stock.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={stockRows}
            rowKey={(r) => `${r.sku}-${r.warehouse_id ?? r.warehouse?.id ?? r.id}`}
            empty={<EmptyState title="No stock rows for this SKU" />}
            columns={[
              { key: "sku", header: "SKU", render: (r) => r.sku },
              {
                key: "warehouse",
                header: "Warehouse",
                render: (r) => r.warehouse?.name || r.warehouse_id || "—",
              },
              {
                key: "qty",
                header: "Quantity",
                render: (r) => r.quantity ?? "—",
              },
              {
                key: "reserved",
                header: "Reserved",
                render: (r) => r.reserved ?? "—",
              },
              {
                key: "available",
                header: "Available",
                render: (r) => r.available ?? "—",
              },
            ]}
          />
        )}
      </Card>

      <Card title="Adjust stock">
        <form onSubmit={onAdjust} className="grid max-w-2xl gap-3 sm:grid-cols-2">
          <Select
            label="Warehouse"
            required
            value={warehouseId}
            onChange={(e) => setWarehouseId(e.target.value)}
            options={[
              { value: "", label: "Select warehouse" },
              ...warehouseRows.map((w) => ({ value: w.id, label: w.name })),
            ]}
          />
          <Input
            label="SKU"
            required
            value={lookupSku || sku}
            onChange={(e) => {
              setSku(e.target.value);
              setLookupSku(e.target.value);
            }}
          />
          <Input
            label="Quantity change"
            type="number"
            required
            value={qty}
            onChange={(e) => setQty(e.target.value)}
          />
          <Textarea
            label="Notes"
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            className="sm:col-span-2"
          />
          <div className="sm:col-span-2">
            <Button type="submit" disabled={adjust.isPending}>
              Apply adjustment
            </Button>
          </div>
        </form>
        {message ? <p className="mt-3 text-sm text-[var(--accent)]">{message}</p> : null}
        {error ? <p className="mt-3 text-sm text-[var(--danger)]">{error}</p> : null}
      </Card>
    </div>
  );
}
