import { Suspense, lazy } from "react";
import { ArrowUp } from "lucide-react";
import { revenueKpi as revenueKpiMock } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

// recharts is the heaviest dependency in the app and this card sits above
// the fold, so only the sparkline is deferred: the label and the figure paint
// immediately, and the fixed `h-8` wrapper below reserves the plot's space so
// nothing shifts when it arrives.
const RevenueSparkline = lazy(() => import("./RevenueSparkline"));

export default function RevenueKpiCard({ revenueKpi = revenueKpiMock }) {
  const t = useT(dashboardDict);
  const data = revenueKpi.sparkline.map((v, i) => ({ i, v }));

  return (
    <div className="flex flex-wrap items-end gap-x-6 gap-y-2 rounded-md border border-line bg-surface p-4">
      <div className="min-w-0">
        <p className="label-caps text-fg-muted">{tr(t, revenueKpi.label)}</p>
        <div className="mt-2 flex items-baseline gap-2">
          <p className="text-display font-semibold text-fg">
            <span className="num">{revenueKpi.value}</span>
          </p>
          <span className="num inline-flex items-center gap-0.5 text-meta font-medium text-fg-secondary">
            <ArrowUp aria-hidden="true" className="h-3.5 w-3.5" />
            {revenueKpi.change}
          </span>
        </div>
      </div>

      <div className="h-8 min-w-40 flex-1">
        <Suspense fallback={null}>
          <RevenueSparkline data={data} />
        </Suspense>
      </div>
    </div>
  );
}
