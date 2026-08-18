"use client";

import {
  Bar,
  BarChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import type { OrdersPoint } from "@/types";
import { formatNumber } from "@/lib/format";

export function OrdersChart({ data }: { data: OrdersPoint[] }) {
  return (
    <div className="h-64 w-full">
      <ResponsiveContainer width="100%" height="100%">
        <BarChart data={data}>
          <CartesianGrid strokeDasharray="3 3" stroke="#E5E9ED" />
          <XAxis dataKey="date" tick={{ fontSize: 11 }} stroke="#6B7A86" />
          <YAxis tick={{ fontSize: 11 }} stroke="#6B7A86" />
          <Tooltip
            formatter={(value) => formatNumber(Number(value ?? 0))}
            contentStyle={{ borderRadius: 8, borderColor: "#E5E9ED" }}
          />
          <Bar dataKey="order_count" fill="#0B1F2A" radius={[4, 4, 0, 0]} name="Orders" />
          <Bar dataKey="paid_order_count" fill="#1F8A7A" radius={[4, 4, 0, 0]} name="Paid" />
        </BarChart>
      </ResponsiveContainer>
    </div>
  );
}
