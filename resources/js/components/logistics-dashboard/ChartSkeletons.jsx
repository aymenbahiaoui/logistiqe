import Skeleton from "../ui/Skeleton";
import { PLOT_HEIGHT_CLASS } from "../charts/chartTheme";

/**
 * Loading placeholders for the chart panels: the `<Suspense>` fallback while
 * the lazily imported recharts chunk arrives, and the `Deferred` fallback
 * while the data does (LogisticsDashboard.jsx, Forecast.jsx, Analyses.jsx).
 *
 * Each one is built from the same Panel and the same fixed heights as the
 * chart it stands in for (ChartFrame: header, 24px legend row, 224px plot;
 * StockDonut: 176px ring), so nothing moves when the real chart replaces it.
 * The skeleton heights are on the 4px scale and contain no copy.
 */
const BAR_HEIGHTS = ["h-2/5", "h-3/5", "h-1/2", "h-4/5", "h-1/2", "h-3/4", "h-2/5", "h-3/5", "h-3/4", "h-1/2", "h-3/5", "h-1/2"];

function TitleBar({ width = "w-40" }) {
  // Matches Panel's header (min-h-12, one 22px heading line) without copy.
  return (
    <header className="flex min-h-12 items-center border-b border-line-subtle px-4 py-3">
      <Skeleton className={`h-4 ${width}`} />
    </header>
  );
}

function ChartBody() {
  return (
    <div className="p-4">
      <div className="mb-3 flex h-6 items-center gap-2">
        <Skeleton className="h-6 w-24" />
        <Skeleton className="h-6 w-24" />
      </div>
      <div className={`flex items-end gap-2 ${PLOT_HEIGHT_CLASS}`}>
        {BAR_HEIGHTS.map((h, i) => (
          <Skeleton key={i} className={`flex-1 ${h}`} />
        ))}
      </div>
    </div>
  );
}

/** Stands in for DemandChart. */
export function DemandChartSkeleton() {
  return (
    <section aria-hidden="true" className="rounded-md border border-line bg-surface">
      <TitleBar width="w-48" />
      <ChartBody />
    </section>
  );
}

/** Stands in for ForecastChart. */
export function ForecastChartSkeleton() {
  return (
    <section aria-hidden="true" className="rounded-md border border-line bg-surface">
      <TitleBar width="w-56" />
      <ChartBody />
    </section>
  );
}

/** Stands in for StockDonut (ring + legend rows of the dataset's length). */
export function DonutPanelSkeleton({ rows = 5 }) {
  return (
    <section aria-hidden="true" className="rounded-md border border-line bg-surface">
      <TitleBar width="w-28" />
      <div className="p-4">
        <Skeleton className="mx-auto h-44 w-44 rounded-full" />
        <div className="mt-4 space-y-2">
          {Array.from({ length: rows }, (_, i) => (
            <Skeleton key={i} className="h-5 w-full" />
          ))}
        </div>
      </div>
    </section>
  );
}
