import { cx } from "./cx";
import { toneClasses } from "./status";

/**
 * StatusChip — 11px label, subtle background, 1px border, optional 6px dot.
 * The tone comes from components/ui/status.js, never from a local map.
 */
export function StatusChip({ tone = "neutral", dot = false, className, children, ...props }) {
  const t = toneClasses(tone);
  return (
    <span
      className={cx(
        "inline-flex h-5 max-w-full items-center gap-1.5 whitespace-nowrap rounded-sm border px-1.5 text-label font-medium",
        t.chip,
        className
      )}
      {...props}
    >
      {dot && <span aria-hidden="true" className={cx("h-1.5 w-1.5 shrink-0 rounded-full", t.dot)} />}
      <span className="truncate">{children}</span>
    </span>
  );
}

/** StatusDot — the dot alone, for dense rows that already carry the label as text. */
export function StatusDot({ tone = "neutral", className }) {
  return <span aria-hidden="true" className={cx("inline-block h-1.5 w-1.5 shrink-0 rounded-full", toneClasses(tone).dot, className)} />;
}

/** Chip — a neutral tag (categories, counts, applied filters). */
export default function Chip({ className, children, ...props }) {
  return (
    <span
      className={cx(
        "inline-flex h-5 items-center gap-1 whitespace-nowrap rounded-sm border border-line bg-raised px-1.5 text-label font-medium text-fg-secondary",
        className
      )}
      {...props}
    >
      {children}
    </span>
  );
}
