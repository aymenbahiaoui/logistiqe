import { Suspense, lazy } from "react";
import { ArrowUp } from "lucide-react";
import { revenueKpi as revenueKpiMock } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

// recharts (~348 kB raw / ~103 kB gzipped) is the heaviest dependency in the
// app and this card sits above the fold, so only the sparkline is deferred:
// the label and the figure paint immediately, and the fixed `h-12` wrapper
// below reserves the plot's space so nothing shifts when it arrives.
const RevenueSparkline = lazy(() => import("./RevenueSparkline"));

export default function RevenueKpiCard({ revenueKpi = revenueKpiMock }) {
  const t = useT(dashboardDict);
  const data = revenueKpi.sparkline.map((v, i) => ({ i, v }));

  return (
    <div className="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 transition-all duration-300 ease-out hover:-translate-y-1 hover:border-blue-800/40 hover:shadow-lg hover:shadow-blue-800/10 dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-blue-400/40">
      <span className="absolute inset-x-0 top-0 h-[3px] bg-blue-800 dark:bg-blue-400" />
      <span className="pointer-events-none absolute -top-6 -start-6 h-24 w-24 rounded-full bg-blue-800/20 dark:bg-blue-400/20 blur-2xl" />

      <div className="relative flex items-start justify-between">
        <p className="text-sm text-slate-500 dark:text-slate-400">{tr(t, revenueKpi.label)}</p>
        <span className="flex items-center gap-1 text-xs font-semibold text-blue-800 dark:text-blue-400">
          <ArrowUp className="h-3.5 w-3.5" />
          {revenueKpi.change}
        </span>
      </div>
      <p className="relative text-2xl font-bold text-slate-900 dark:text-white">{revenueKpi.value}</p>

      <div className="relative mt-2 h-12 w-full">
        <Suspense fallback={null}>
          <RevenueSparkline data={data} />
        </Suspense>
      </div>
    </div>
  );
}
