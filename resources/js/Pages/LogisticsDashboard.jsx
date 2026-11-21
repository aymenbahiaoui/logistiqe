import { Suspense, lazy, useState } from "react";
import { Deferred } from "@inertiajs/react";
import { X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import KpiCardSkeleton from "../components/logistics-dashboard/KpiCardSkeleton";
import RevenueKpiCard from "../components/logistics-dashboard/RevenueKpiCard";
import TopProducts from "../components/logistics-dashboard/TopProducts";
import SupplierTable from "../components/logistics-dashboard/SupplierTable";
import LogisticsFlow from "../components/logistics-dashboard/LogisticsFlow";
import AiRecommendations from "../components/logistics-dashboard/AiRecommendations";
import {
  DemandChartSkeleton,
  DonutPanelSkeleton,
  ForecastChartSkeleton,
} from "../components/logistics-dashboard/ChartSkeletons";
import AlertsPanel from "../components/logistics-dashboard/AlertsPanel";
import TasksPanel from "../components/logistics-dashboard/TasksPanel";
import ShipmentsPanel from "../components/logistics-dashboard/ShipmentsPanel";
import { kpis as kpisMock } from "../data/dashboardData";
import { useT } from "../i18n/LanguageContext";
import { dashboardDict } from "../i18n/dashboardDict";

// Every recharts-backed panel on this page is code-split: recharts is ~348 kB
// raw / ~103 kB gzipped and used to be downloaded and parsed before the first
// paint, even though all three panels sit below the fold. Each one now waits
// behind a placeholder of its exact footprint (see ChartSkeletons.jsx).
const DemandChart = lazy(() => import("../components/logistics-dashboard/DemandChart"));
const StockDonut = lazy(() => import("../components/logistics-dashboard/StockDonut"));
const ForecastChart = lazy(() => import("../components/logistics-dashboard/ForecastChart"));

/**
 * This page is now dashboard-content-only. It used to also render 10 other
 * mock "pages" (Stock/Warehouses/Purchasing/...) inline, swapped via a local
 * `activeNav` state that SidebarNav's `onSelect` callback drove — a
 * client-side-tab SPA with no real URL per section (see
 * docs/frontend-inventory.md section 0). SidebarNav now performs real routed
 * Inertia navigation on its own (see SidebarNav.jsx): clicking "Stocks",
 * "Entrepôts", etc. navigates to their own real page (/stock,
 * /zones-stockage, ...) instead of swapping content in place here. That made
 * the old `activeNav` state and the 10 mock-page branches permanently
 * unreachable (nothing could ever set `activeNav` away from "dashboard"
 * anymore), so they're removed rather than kept as dead code — this page
 * always renders exactly what it rendered before for the "dashboard" tab
 * (DashboardHome's JSX/classes are untouched), it just no longer has an
 * unreachable alternate-content codepath.
 */
export default function LogisticsDashboard({
  kpis,
  revenueKpi,
  alertsFeed,
  narrative,
  demandChartData,
  defaultActiveChartIndex,
}) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const t = useT(dashboardDict);

  return (
    <div className="flex h-screen flex-col bg-slate-50 dark:bg-navy-950">
      <TopBar onMenuClick={() => setMobileNavOpen(true)} />

      <div className="flex flex-1 overflow-hidden">
        <SidebarNav className="hidden lg:flex" />

        {mobileNavOpen && (
          <div className="fixed inset-0 z-50 lg:hidden">
            <div
              className="absolute inset-0 bg-black/50"
              onClick={() => setMobileNavOpen(false)}
            />
            <div className="absolute inset-y-0 start-0">
              <SidebarNav className="!flex h-full" />
            </div>
            <button
              onClick={() => setMobileNavOpen(false)}
              aria-label={t.closeMenu}
              className="absolute top-3 start-[212px] rounded-lg bg-white p-2 text-slate-600 shadow-lg dark:bg-navy-800 dark:text-slate-300"
            >
              <X className="h-4 w-4" />
            </button>
          </div>
        )}

        <div className="flex flex-1 flex-col min-[1440px]:flex-row overflow-y-auto min-[1440px]:overflow-hidden">
          <main className="flex-1 min-[1440px]:overflow-y-auto p-4 space-y-4">
            <DashboardHome
              kpis={kpis}
              revenueKpi={revenueKpi}
              narrative={narrative}
              demandChartData={demandChartData}
              defaultActiveChartIndex={defaultActiveChartIndex}
            />
          </main>

          <aside className="w-full min-[1440px]:w-[340px] shrink-0 border-t min-[1440px]:border-t-0 min-[1440px]:border-s border-slate-200 dark:border-white/10 p-4 min-[1440px]:overflow-y-auto space-y-4">
            <Deferred
              data="alertsFeed"
              fallback={
                <div className="rounded-2xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03] animate-pulse">
                  <div className="flex items-center justify-between mb-3">
                    <div className="h-3.5 w-32 rounded bg-slate-200 dark:bg-white/10" />
                    <div className="h-3 w-12 rounded bg-slate-200 dark:bg-white/10" />
                  </div>
                  <div className="space-y-3">
                    {[0, 1, 2].map((i) => (
                      <div key={i} className="flex items-start gap-3">
                        <div className="h-9 w-9 shrink-0 rounded-full bg-slate-200 dark:bg-white/10" />
                        <div className="min-w-0 flex-1 space-y-1.5">
                          <div className="h-3 w-3/4 rounded bg-slate-200 dark:bg-white/10" />
                          <div className="h-2.5 w-1/2 rounded bg-slate-200 dark:bg-white/10" />
                        </div>
                        <div className="h-2.5 w-8 shrink-0 rounded bg-slate-200 dark:bg-white/10" />
                      </div>
                    ))}
                  </div>
                </div>
              }
            >
              <AlertsPanel alertsFeed={alertsFeed} />
            </Deferred>
            <TasksPanel />
            <ShipmentsPanel />
          </aside>
        </div>
      </div>

      <Footer />
    </div>
  );
}

function DashboardHome({ kpis = kpisMock, revenueKpi, narrative, demandChartData, defaultActiveChartIndex }) {
  return (
    <>
      <PageHeader narrative={narrative} />

      <Deferred
        data="kpis"
        fallback={
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {[0, 1, 2, 3].map((i) => (
              <KpiCardSkeleton key={i} />
            ))}
          </div>
        }
      >
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {(kpis ?? []).map((kpi) => (
            <KpiCard key={kpi.key} kpi={kpi} />
          ))}
        </div>
      </Deferred>

      <RevenueKpiCard revenueKpi={revenueKpi} />

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div className="lg:col-span-2">
          <Suspense fallback={<DemandChartSkeleton />}>
            <Deferred data="demandChartData" fallback={<DemandChartSkeleton />}>
              <DemandChart data={demandChartData ?? []} activeIndex={defaultActiveChartIndex} />
            </Deferred>
          </Suspense>
        </div>
        <Suspense fallback={<DonutPanelSkeleton />}>
          <StockDonut />
        </Suspense>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <TopProducts />
        <SupplierTable />
      </div>

      <LogisticsFlow />

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div className="lg:col-span-2">
          <Suspense fallback={<ForecastChartSkeleton />}>
            <ForecastChart />
          </Suspense>
        </div>
        <AiRecommendations />
      </div>
    </>
  );
}

function PageHeader({ narrative }) {
  const t = useT(dashboardDict);
  return (
    <div>
      <h1 className="text-[26px] font-bold text-slate-900 dark:text-white">{t.greeting} Bahiaoui Aymen</h1>
      <Deferred
        data="narrative"
        fallback={
          <div className="mt-1 space-y-1.5 animate-pulse">
            <div className="h-3 w-full max-w-md rounded bg-slate-200 dark:bg-white/10" />
            <div className="h-3 w-2/3 max-w-xs rounded bg-slate-200 dark:bg-white/10" />
          </div>
        }
      >
        <p className="text-sm text-slate-500 dark:text-slate-400">
          {narrative ?? t.overview}
        </p>
      </Deferred>
    </div>
  );
}
