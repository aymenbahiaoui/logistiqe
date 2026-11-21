/**
 * Loading placeholders for the chart panels, used as the `<Suspense>` fallback
 * wherever a recharts-backed component is now lazily imported (see
 * resources/js/Pages/LogisticsDashboard.jsx, Forecast.jsx and Analyses.jsx).
 *
 * Why these exist: recharts weighs ~348 kB raw / ~103 kB gzipped, and it used
 * to sit on the critical path of /dashboard, /forecast and /analyses because
 * StockDonut, DemandChart, ForecastChart and RevenueKpiCard all imported it
 * statically. Those panels are now code-split, and these placeholders hold
 * their exact footprint while the chunk arrives.
 *
 * Nothing here is new design work. `DemandChartSkeleton` is the markup that
 * was already written inline as the `Deferred` fallback in
 * LogisticsDashboard.jsx and Forecast.jsx, moved here verbatim so the
 * module-wait and the data-wait look identical; the other two reuse the same
 * panel shell and the `animate-pulse` + `bg-slate-200 dark:bg-white/10` idiom
 * already established by KpiCardSkeleton.jsx, at the dimensions their real
 * component declares (the donut's `h-[170px] w-[170px]`, ForecastChart's
 * 230px plot area).
 */
const PANEL = "rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]";
const BAR_HEIGHTS = [40, 65, 50, 80, 55, 70, 45, 60, 75, 50, 65, 55];

function Bars() {
  return BAR_HEIGHTS.map((h, i) => (
    <div key={i} className="flex-1 rounded-t bg-slate-200 dark:bg-white/10" style={{ height: `${h}%` }} />
  ));
}

/** Stands in for DemandChart — markup unchanged from the former inline fallback. */
export function DemandChartSkeleton() {
  return (
    <div className={`${PANEL} h-[280px] animate-pulse flex flex-col justify-end gap-2`}>
      <div className="h-4 w-40 rounded bg-slate-200 dark:bg-white/10 mb-2" />
      <div className="flex-1 flex items-end gap-2">
        <Bars />
      </div>
    </div>
  );
}

/** Stands in for ForecastChart — title row above a 230px plot area. */
export function ForecastChartSkeleton() {
  return (
    <div className={`${PANEL} animate-pulse`}>
      <div className="h-4 w-56 rounded bg-slate-200 dark:bg-white/10 mb-4" />
      <div className="flex items-end gap-2" style={{ height: 230 }}>
        <Bars />
      </div>
    </div>
  );
}

/** Stands in for StockDonut. */
export function DonutPanelSkeleton() {
  return (
    <div className={`${PANEL} animate-pulse`}>
      <div className="h-4 w-28 rounded bg-slate-200 dark:bg-white/10 mb-4" />
      <div className="mx-auto h-[170px] w-[170px] rounded-full bg-slate-200 dark:bg-white/10" />
    </div>
  );
}
