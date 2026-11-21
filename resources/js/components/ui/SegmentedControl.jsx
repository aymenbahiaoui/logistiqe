import { cx } from "./cx";

/**
 * SegmentedControl — a row of mutually exclusive options (e.g. a status
 * filter). Each option is a button with aria-pressed; selecting one calls
 * onChange(value). The caller decides what selection does (here: a real
 * Inertia visit, never client-side filtering).
 *
 *   <SegmentedControl value={x} onChange={fn} options={[{ value: "", label: c.all }, ...]} />
 */
export default function SegmentedControl({ value, onChange, options, size = "sm", className, ...props }) {
  return (
    <div
      role="group"
      className={cx(
        "inline-flex max-w-full flex-wrap items-stretch overflow-hidden rounded-sm border border-line-strong bg-surface",
        size === "sm" ? "min-h-8" : "min-h-9",
        className
      )}
      {...props}
    >
      {options.map((opt, i) => {
        const selected = opt.value === value;
        return (
          <button
            key={opt.value ?? i}
            type="button"
            aria-pressed={selected}
            onClick={() => onChange(opt.value)}
            className={cx(
              "inline-flex items-center gap-1.5 whitespace-nowrap px-3 text-body transition-colors duration-150",
              i > 0 && "border-s border-line",
              selected ? "bg-accent-subtle font-medium text-accent-text" : "text-fg-secondary hover:bg-hover hover:text-fg"
            )}
          >
            {opt.label}
            {opt.count !== undefined && <span className="num text-meta text-fg-muted">{opt.count}</span>}
          </button>
        );
      })}
    </div>
  );
}
