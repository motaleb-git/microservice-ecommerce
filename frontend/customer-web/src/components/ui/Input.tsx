import clsx from "clsx";
import type { InputHTMLAttributes } from "react";

type InputProps = InputHTMLAttributes<HTMLInputElement> & {
  label?: string;
  error?: string;
};

export function Input({ label, error, className, id, ...props }: InputProps) {
  const inputId = id || props.name;
  return (
    <label className="block space-y-1.5">
      {label && (
        <span className="text-sm font-medium text-[color:var(--color-ink)]/80">
          {label}
        </span>
      )}
      <input
        id={inputId}
        className={clsx(
          "w-full rounded-md border border-[color:var(--color-ink)]/15 bg-white px-3 py-2.5 text-sm text-[color:var(--color-ink)] outline-none transition focus:border-[color:var(--color-accent)] focus:ring-2 focus:ring-[color:var(--color-accent)]/20",
          error && "border-red-500",
          className,
        )}
        {...props}
      />
      {error && <span className="block text-xs text-red-600">{error}</span>}
    </label>
  );
}
