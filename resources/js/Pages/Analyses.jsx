import { Suspense, lazy } from "react";
import AppLayout from "../components/layout/AppLayout";
import { SERIES_BG } from "../components/charts/chartTheme";
import PageHeader from "../components/ui/PageHeader";
import { chipClass, iconClass, toneClasses, toneFor, toneForColor } from "../components/ui/status";
import { Deferred } from "@inertiajs/react";
import { TrendingUp, AlertTriangle, Sparkles } from "lucide-react";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import KpiCardSkeleton from "../components/logistics-dashboard/KpiCardSkeleton";
import { ForecastChartSkeleton } from "../components/logistics-dashboard/ChartSkeletons";
import { useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { analysesDict } from "../i18n/pages/analytics";

// recharts (~348 kB raw / ~103 kB gzipped) is code-split away from this
// page's first paint; ForecastChartSkeleton holds its footprint meanwhile.
const ForecastChart = lazy(() => import("../components/logistics-dashboard/ForecastChart"));

/**
 * "Analyses" page — /analyses (App\Http\Controllers\AnalyticsController).
 *
 * Shell copied verbatim from resources/js/Pages/Forecast.jsx. SidebarNav no
 * longer takes `active`/`onSelect`: real navigation only.
 *
 * Content below the header is copied from
 * resources/js/components/logistics-dashboard/pages/AnalyticsPage.jsx
 * unchanged in JSX/classes. `ForecastChart` is unchanged and self-contained
 * (it already reads its own mock `forecastData` import directly, same as
 * every other page that embeds it).
 *
 * Prompt 21 (business plan §11) — ALL THREE data props below are now real,
 * computed by App\Services\Geographie\GeographieAnalysisService:
 * `analyticsStats`, `categoryPerformance` and `analyticsInsights` no longer
 * import from resources/js/data/dashboardData.js (removed there) — they
 * arrive as genuine Inertia props, each deferred independently (same
 * multi-deferred-prop pattern already established by
 * resources/js/Pages/LogisticsDashboard.jsx's `kpis`/`alertsFeed`/`narrative`).
 * The "Performance par catégorie" heading below was renamed to "Performance
 * par zone" — approved explicitly before this change, per CLAUDE.md's design
 * freeze on visible labels.
 */
const insightIcons = { TrendingUp, AlertTriangle, Sparkles };


// Categorical series colours (components/charts/chartTheme.js).
const barColors = SERIES_BG;

export default function Analyses({ analyticsStats, categoryPerformance, analyticsInsights }) {
  const t = useT(analysesDict);
  const common = useT(dashboardDict);

  return (
    <AppLayout>
          <PageHeader title={t.title} description={t.subtitle} />

          <Deferred
            data="analyticsStats"
            fallback={
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {[0, 1, 2, 3].map((i) => (
                  <KpiCardSkeleton key={i} />
                ))}
              </div>
            }
          >
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              {(analyticsStats ?? []).map((kpi) => (
                <KpiCard key={kpi.key} kpi={kpi} />
              ))}
            </div>
          </Deferred>

          <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div className="lg:col-span-2">
              <Suspense fallback={<ForecastChartSkeleton />}>
                <ForecastChart />
              </Suspense>
            </div>

            <div className="rounded-md border border-line bg-surface p-4">
              <h2 className="flex items-center gap-2 text-body font-semibold text-fg mb-4">
                <Sparkles className="h-4 w-4 text-accent-text" />
                {t.insights}
              </h2>
              <Deferred
                data="analyticsInsights"
                fallback={
                  <ul className="space-y-3 animate-pulse">
                    {[0, 1, 2].map((i) => (
                      <li key={i} className="flex items-start gap-3">
                        <span className="h-8 w-8 shrink-0 rounded-md bg-pressed" />
                        <div className="flex-1 space-y-2">
                          <div className="h-3 w-3/4 rounded-sm bg-pressed" />
                          <div className="h-2.5 w-1/2 rounded-sm bg-pressed" />
                        </div>
                      </li>
                    ))}
                  </ul>
                }
              >
                <ul className="space-y-3">
                  {(analyticsInsights ?? []).map((insight) => {
                    const Icon = insightIcons[insight.icon];
                    return (
                      <li key={insight.title} className="flex items-start gap-3">
                        <span className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-md ${iconClass(toneForColor(insight.color))}`}>
                          <Icon className="h-4.5 w-4.5" />
                        </span>
                        <div>
                          <p className="text-body font-medium text-fg">{tr(common, insight.title)}</p>
                          <p className="text-label text-fg-muted">{tr(common, insight.subtitle)}</p>
                        </div>
                      </li>
                    );
                  })}
                </ul>
              </Deferred>
            </div>
          </div>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.byZone}</h2>
            <Deferred
              data="categoryPerformance"
              fallback={
                <ul className="space-y-3 animate-pulse">
                  {[0, 1, 2, 3, 4].map((i) => (
                    <li key={i}>
                      <div className="flex items-center justify-between mb-1">
                        <div className="h-3 w-24 rounded-sm bg-pressed" />
                        <div className="h-3 w-16 rounded-sm bg-pressed" />
                      </div>
                      <div className="h-2 rounded-sm bg-hover" />
                    </li>
                  ))}
                </ul>
              }
            >
              <ul className="space-y-3">
                {(categoryPerformance ?? []).map((c, i) => (
                  <li key={c.label}>
                    <div className="flex items-center justify-between text-body mb-1">
                      <span className="text-fg-secondary">{c.label}</span>
                      <span className="font-medium text-fg">
                        <span className="num">{c.revenue}</span> <span className="text-fg-muted">· <span className="num">{c.value}%</span></span>
                      </span>
                    </div>
                    <div className="h-2 rounded-sm bg-hover overflow-hidden">
                      <div className={`h-full rounded-sm ${barColors[i % barColors.length]}`} style={{ width: `${c.value}%` }} />
                    </div>
                  </li>
                ))}
              </ul>
            </Deferred>
          </div>
        </AppLayout>
  );
}
