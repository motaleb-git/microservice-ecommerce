import { cn } from "@/lib/format";
import type { TextareaHTMLAttributes } from "react";

type Props = TextareaHTMLAttributes<HTMLTextAreaElement> & {
  label?: string;
};

export function Textarea({ className, label, id, ...props }: Props) {
  const areaId = id || props.name;
  return (
    <label className="flex w-full flex-col gap-1.5 text-sm">
      {label ? (
        <span className="font-medium text-[var(--ink)]">{label}</span>
      ) : null}
      <textarea
        id={areaId}
        className={cn(
          "min-h-24 rounded-md border border-[var(--border)] bg-white px-3 py-2 text-[var(--ink)] placeholder:text-[var(--ink-faint)] focus:border-[var(--accent)] focus:outline-none focus:ring-2 focus:ring-[var(--accent)]/20",
          className,
        )}
        {...props}
      />
    </label>
  );
}
