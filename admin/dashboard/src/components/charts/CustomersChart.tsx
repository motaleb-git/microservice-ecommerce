"use client";

import {
  CartesianGrid,
  Line,
  LineChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import type { CustomersPoint } from "@/types";
import { formatNumber } from "@/lib/format";

export function CustomersChart({ data }: { data: CustomersPoint[] }) {
  return (
    <div className="h-64 w-full">
      <ResponsiveContainer width="100%" height="100%">
        <LineChart data={data}>
          <CartesianGrid strokeDasharray="3 3" stroke="#E5E9ED" />
          <XAxis dataKey="date" tick={{ fontSize: 11 }} stroke="#6B7A86" />
          <YAxis tick={{ fontSize: 11 }} stroke="#6B7A86" />
          <Tooltip
            formatter={(value) => formatNumber(Number(value ?? 0))}
            contentStyle={{ borderRadius: 8, borderColor: "#E5E9ED" }}
          />
          <Line
            type="monotone"
            dataKey="new_customers"
            stroke="#1F8A7A"
            strokeWidth={2}
            dot={false}
            name="New customers"
          />
          <Line
            type="monotone"
            dataKey="total_customers"
            stroke="#0B1F2A"
            strokeWidth={2}
            dot={false}
            name="Total customers"
          />
        </LineChart>
      </ResponsiveContainer>
    </div>
  );
}
