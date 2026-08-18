import type { ReactNode } from "react";

export function EmptyState({
  title,
  description,
  action,
}: {
  title: string;
  description?: string;
  action?: ReactNode;
}) {
  return (
    <div className="animate-fade-in mx-auto flex max-w-md flex-col items-center px-4 py-16 text-center">
      <h2 className="font-display text-2xl font-semibold text-[color:var(--color-ink)]">
        {title}
      </h2>
      {description && (
        <p className="mt-3 text-sm leading-relaxed text-[color:var(--color-ink)]/65">
          {description}
        </p>
      )}
      {action && <div className="mt-6">{action}</div>}
    </div>
  );
}
