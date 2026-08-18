import clsx from "clsx";
import type { ButtonHTMLAttributes, ReactNode } from "react";

type Variant = "primary" | "secondary" | "ghost" | "warm";

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: Variant;
  loading?: boolean;
  children: ReactNode;
};

const variants: Record<Variant, string> = {
  primary:
    "bg-[color:var(--color-accent)] text-white hover:brightness-110 disabled:opacity-60",
  secondary:
    "bg-[color:var(--color-ink)] text-[color:var(--color-paper)] hover:opacity-90 disabled:opacity-60",
  ghost:
    "bg-transparent text-[color:var(--color-ink)] border border-[color:var(--color-ink)]/20 hover:border-[color:var(--color-accent)] hover:text-[color:var(--color-accent)]",
  warm: "bg-[color:var(--color-warm)] text-white hover:brightness-110 disabled:opacity-60",
};

export function Button({
  variant = "primary",
  loading,
  className,
  children,
  disabled,
  type = "button",
  ...props
}: ButtonProps) {
  return (
    <button
      type={type}
      className={clsx(
        "inline-flex items-center justify-center gap-2 rounded-md px-4 py-2.5 text-sm font-semibold tracking-wide transition-all duration-200",
        variants[variant],
        className,
      )}
      disabled={disabled || loading}
      {...props}
    >
      {loading ? "Please wait…" : children}
    </button>
  );
}
