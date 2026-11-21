import { ArrowUp, ArrowDown } from "lucide-react";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";
import { cx } from "../ui/cx";

/**
 * One cell of a KPI row (see KpiRow): 11px uppercase label, large tabular
 * value, delta with direction, and the note. No icon tile, halo, shadow or
 * hover lift. The cell has a fixed height (note clamped to two lines, full
 * text in `title`) so KpiCardSkeleton reserves exactly the same space.
 * `kpi.highlight` (an at-risk metric) gets a 2px warning bar on top.
 */
export default function KpiCard({ kpi }) {
  const t = useT(dashboardDict);
  const note = tr(t, kpi.note);

  return (
    <div className="relative flex min-w-0 flex-col bg-surface p-4">
      {kpi.highlight && <span aria-hidden="true" className="absolute inset-x-0 top-0 h-0.5 bg-warning" />}
      <p className="label-caps truncate text-fg-muted">{tr(t, kpi.label)}</p>
      <p className="mt-2 whitespace-nowrap text-display font-semibold text-fg">
        <span className="num">{tr(t, kpi.value)}</span>
      </p>
      <span
        className={cx(
          "num mt-1 inline-flex h-4.5 self-start items-center gap-0.5 whitespace-nowrap text-meta font-medium",
          kpi.changeGood ? "text-success" : "text-danger"
        )}
      >
        {kpi.changeDirection === "up" ? (
          <ArrowUp aria-hidden="true" className="h-3.5 w-3.5" />
        ) : (
          <ArrowDown aria-hidden="true" className="h-3.5 w-3.5" />
        )}
        {kpi.change}
      </span>
      <p title={note} className="mt-1 line-clamp-2 h-9 text-meta text-fg-muted">
        {note}
      </p>
    </div>
  );
}

/**
 * KpiRow — the one container for a row of KPI cells: a single bordered block
 * with 1px dividers (gap-px over the line colour, which works in both reading
 * directions and when the row wraps).
 */
const COLS = { 2: "sm:grid-cols-2", 3: "sm:grid-cols-3", 4: "sm:grid-cols-2 xl:grid-cols-4", 5: "sm:grid-cols-3 xl:grid-cols-5", 6: "sm:grid-cols-3 xl:grid-cols-6" };

export function KpiRow({ count = 4, className, children }) {
  return (
    <div className={cx("grid grid-cols-1 gap-px overflow-hidden rounded-md border border-line bg-line", COLS[count] ?? COLS[4], className)}>
      {children}
    </div>
  );
}
