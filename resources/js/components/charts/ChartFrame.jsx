import { cx } from "../ui/cx";
import Panel from "../ui/Panel";
import { PLOT_HEIGHT_CLASS, SERIES_BG, SERIES_BORDER } from "./chartTheme";

/**
 * ChartFrame — the panel around every chart: title in the header (with the
 * unit / time range when the copy provides one), inline legend chips above
 * the plot (click to show or hide a series), and a fixed-height plot area.
 * Recharts-free, so ChartSkeleton can share the exact same footprint.
 *
 *   series: [{ key, label, index (0-5, palette position), dashed? }], hidden: Set<key>, onToggle(key)
 */
export default function ChartFrame({ title, meta, series = [], hidden, onToggle, plotClassName, className, children }) {
  return (
    <Panel title={title} description={meta} className={className}>
      <div className="mb-3 flex h-6 items-center gap-2 overflow-hidden">
        {series.map((s) => {
          const off = hidden?.has(s.key);
          return (
            <button
              key={s.key}
              type="button"
              aria-pressed={!off}
              onClick={() => onToggle?.(s.key)}
              className={cx(
                "inline-flex h-6 shrink-0 items-center gap-1.5 rounded-sm border border-line px-2 text-meta transition-colors duration-150",
                off ? "text-fg-muted line-through" : "text-fg-secondary hover:bg-hover"
              )}
            >
              <span
                aria-hidden="true"
                className={cx("w-3 shrink-0", s.dashed ? cx("border-t-2 border-dashed", SERIES_BORDER[s.index]) : cx("h-0.5", SERIES_BG[s.index]))}
              />
              {s.label}
            </button>
          );
        })}
      </div>
      <div className={cx(PLOT_HEIGHT_CLASS, plotClassName)}>{children}</div>
    </Panel>
  );
}

/** Toggles a key in a Set held in state: setHidden((h) => toggleKey(h, key)). */
export function toggleKey(set, key) {
  const next = new Set(set);
  next.has(key) ? next.delete(key) : next.add(key);
  return next;
}
