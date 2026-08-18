"use client";

import {
  Area,
  AreaChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import type { RevenuePoint } from "@/types";
import { formatCurrency } from "@/lib/format";

export function RevenueChart({ data }: { data: RevenuePoint[] }) {
  return (
    <div className="h-64 w-full">
      <ResponsiveContainer width="100%" height="100%">
        <AreaChart data={data}>
          <defs>
            <linearGradient id="revenueFill" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0%" stopColor="#1F8A7A" stopOpacity={0.35} />
              <stop offset="100%" stopColor="#1F8A7A" stopOpacity={0.02} />
            </linearGradient>
          </defs>
          <CartesianGrid strokeDasharray="3 3" stroke="#E5E9ED" />
          <XAxis dataKey="date" tick={{ fontSize: 11 }} stroke="#6B7A86" />
          <YAxis tick={{ fontSize: 11 }} stroke="#6B7A86" />
          <Tooltip
            formatter={(value) => formatCurrency(Number(value ?? 0))}
            contentStyle={{ borderRadius: 8, borderColor: "#E5E9ED" }}
          />
          <Area
            type="monotone"
            dataKey="gross_revenue"
            stroke="#1F8A7A"
            fill="url(#revenueFill)"
            strokeWidth={2}
            name="Gross revenue"
          />
        </AreaChart>
      </ResponsiveContainer>
    </div>
  );
}
