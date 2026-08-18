import clsx from "clsx";

export function Spinner({ className }: { className?: string }) {
  return (
    <div
      className={clsx(
        "h-8 w-8 animate-spin rounded-full border-2 border-[color:var(--color-ink)]/15 border-t-[color:var(--color-accent)]",
        className,
      )}
      role="status"
      aria-label="Loading"
    />
  );
}
