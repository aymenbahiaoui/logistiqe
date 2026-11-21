import { Suspense, lazy, useState } from "react";
import { Deferred } from "@inertiajs/react";
import { TrendingUp, AlertTriangle, Sparkles, X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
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

const insightColorMap = {
  emerald: "bg-emerald-500/15 text-emerald-600 dark:text-emerald-400",
  amber: "bg-amber-500/15 text-amber-600 dark:text-amber-400",
  blue: "bg-blue-500/15 text-blue-600 dark:text-blue-400",
};

const barColors = ["bg-blue-800", "bg-blue-800/70", "bg-blue-800/50", "bg-blue-800/30", "bg-slate-400"];

export default function Analyses({ analyticsStats, categoryPerformance, analyticsInsights }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const t = useT(analysesDict);
  const common = useT(dashboardDict);

  return (
    <div className="flex h-screen flex-col bg-slate-50 dark:bg-navy-950">
      <TopBar onMenuClick={() => setMobileNavOpen(true)} />

      <div className="flex flex-1 overflow-hidden">
        <SidebarNav className="hidden lg:flex" />

        {mobileNavOpen && (
          <div className="fixed inset-0 z-50 lg:hidden">
            <div className="absolute inset-0 bg-black/50" onClick={() => setMobileNavOpen(false)} />
            <div className="absolute inset-y-0 start-0">
              <SidebarNav className="!flex h-full" />
            </div>
            <button
              onClick={() => setMobileNavOpen(false)}
              aria-label={common.closeMenu}
              className="absolute top-3 start-[212px] rounded-lg bg-white p-2 text-slate-600 shadow-lg dark:bg-navy-800 dark:text-slate-300"
            >
              <X className="h-4 w-4" />
            </button>
          </div>
        )}

        <main scroll-region="" className="flex-1 overflow-y-auto p-4 space-y-4">
          <div>
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.title}</h1>
            <p className="text-sm text-slate-500 dark:text-slate-400">{t.subtitle}</p>
          </div>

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

            <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
              <h2 className="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white mb-4">
                <Sparkles className="h-4 w-4 text-brand-500" />
                {t.insights}
              </h2>
              <Deferred
                data="analyticsInsights"
                fallback={
                  <ul className="space-y-3 animate-pulse">
                    {[0, 1, 2].map((i) => (
                      <li key={i} className="flex items-start gap-3">
                        <span className="h-9 w-9 shrink-0 rounded-full bg-slate-200 dark:bg-white/10" />
                        <div className="flex-1 space-y-1.5">
                          <div className="h-3 w-3/4 rounded bg-slate-200 dark:bg-white/10" />
                          <div className="h-2.5 w-1/2 rounded bg-slate-200 dark:bg-white/10" />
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
                        <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${insightColorMap[insight.color]}`}>
                          <Icon className="h-4.5 w-4.5" />
                        </span>
                        <div>
                          <p className="text-[13px] font-medium text-slate-800 dark:text-slate-100">{tr(common, insight.title)}</p>
                          <p className="text-[11px] text-slate-400 dark:text-slate-500">{tr(common, insight.subtitle)}</p>
                        </div>
                      </li>
                    );
                  })}
                </ul>
              </Deferred>
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.byZone}</h2>
            <Deferred
              data="categoryPerformance"
              fallback={
                <ul className="space-y-3 animate-pulse">
                  {[0, 1, 2, 3, 4].map((i) => (
                    <li key={i}>
                      <div className="flex items-center justify-between mb-1">
                        <div className="h-3 w-24 rounded bg-slate-200 dark:bg-white/10" />
                        <div className="h-3 w-16 rounded bg-slate-200 dark:bg-white/10" />
                      </div>
                      <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10" />
                    </li>
                  ))}
                </ul>
              }
            >
              <ul className="space-y-3">
                {(categoryPerformance ?? []).map((c, i) => (
                  <li key={c.label}>
                    <div className="flex items-center justify-between text-sm mb-1">
                      <span className="text-slate-600 dark:text-slate-300">{c.label}</span>
                      <span className="font-medium text-slate-900 dark:text-white">
                        {c.revenue} <span className="text-slate-400 dark:text-slate-500">· {c.value}%</span>
                      </span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                      <div className={`h-full rounded-full ${barColors[i % barColors.length]}`} style={{ width: `${c.value}%` }} />
                    </div>
                  </li>
                ))}
              </ul>
            </Deferred>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}
