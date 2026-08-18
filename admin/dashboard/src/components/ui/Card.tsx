import { cn } from "@/lib/format";
import type { HTMLAttributes, ReactNode } from "react";

type Props = HTMLAttributes<HTMLDivElement> & {
  title?: string;
  action?: ReactNode;
};

export function Card({ className, title, action, children, ...props }: Props) {
  return (
    <div
      className={cn(
        "rounded-lg border border-[var(--border)] bg-white shadow-[0_1px_2px_rgba(11,31,42,0.04)]",
        className,
      )}
      {...props}
    >
      {(title || action) && (
        <div className="flex items-center justify-between gap-3 border-b border-[var(--border)] px-4 py-3">
          {title ? (
            <h3 className="font-[family-name:var(--font-display)] text-base font-semibold text-[var(--ink)]">
              {title}
            </h3>
          ) : (
            <span />
          )}
          {action}
        </div>
      )}
      <div className="p-4">{children}</div>
    </div>
  );
}
