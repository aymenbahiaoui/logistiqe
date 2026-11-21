import { Suspense, lazy } from "react";
import { Deferred } from "@inertiajs/react";
import AppLayout from "../components/layout/AppLayout";
import KpiCard, { KpiRow } from "../components/logistics-dashboard/KpiCard";
import Skeleton from "../components/ui/Skeleton";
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
  return (
    <AppLayout
      aside={
        <>
          {/* Fallback = AlertsPanel's box: header, then 3 rows of 20px + 18px lines with 12px padding. */}
          <Deferred
            data="alertsFeed"
            fallback={
              <section aria-hidden="true" className="rounded-md border border-line bg-surface">
                <header className="flex min-h-12 items-center justify-between border-b border-line-subtle px-4 py-3">
                  <Skeleton className="h-4 w-32" />
                  <Skeleton className="h-3 w-16" />
                </header>
                <ul className="divide-y divide-line-subtle">
                  {[0, 1, 2].map((i) => (
                    <li key={i} className="flex items-start gap-3 px-4 py-3">
                      <Skeleton className="mt-0.5 h-4 w-4 shrink-0" />
                      <div className="min-w-0 flex-1">
                        <div className="flex h-5 items-center">
                          <Skeleton className="h-3 w-3/4" />
                        </div>
                        <div className="flex h-4.5 items-center">
                          <Skeleton className="h-2.5 w-1/2" />
                        </div>
                      </div>
                      <Skeleton className="h-3 w-12 shrink-0" />
                    </li>
                  ))}
                </ul>
              </section>
            }
          >
            <AlertsPanel alertsFeed={alertsFeed} />
          </Deferred>
          <TasksPanel />
          <ShipmentsPanel />
        </>
      }
    >
      <DashboardHome
        kpis={kpis}
        revenueKpi={revenueKpi}
        narrative={narrative}
        demandChartData={demandChartData}
        defaultActiveChartIndex={defaultActiveChartIndex}
      />
    </AppLayout>
  );
}

function DashboardHome({ kpis = kpisMock, revenueKpi, narrative, demandChartData, defaultActiveChartIndex }) {
  return (
    <>
      <PageHeader narrative={narrative} />

      <div className="space-y-4">
        <Deferred
          data="kpis"
          fallback={
            <KpiRow count={4}>
              {[0, 1, 2, 3].map((i) => (
                <KpiCardSkeleton key={i} />
              ))}
            </KpiRow>
          }
        >
          <KpiRow count={4}>
            {(kpis ?? []).map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </KpiRow>
        </Deferred>

        <RevenueKpiCard revenueKpi={revenueKpi} />
      </div>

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

/**
 * Title + the AI narrative (deferred). The narrative slot is a fixed three
 * lines (60px), clamped with the full text in `title`, so its arrival never
 * moves the KPI row below it. The name is hardcoded mock copy
 * (audit/known-debt.md C1), shown as found.
 */
function PageHeader({ narrative }) {
  const t = useT(dashboardDict);
  return (
    <div className="max-w-4xl">
      <h1 className="text-title font-semibold text-fg">{t.greeting} Bahiaoui Aymen</h1>
      <div className="mt-1 h-15">
        <Deferred
          data="narrative"
          fallback={
            <div aria-hidden="true" className="space-y-2 pt-1">
              <Skeleton className="h-3 w-full" />
              <Skeleton className="h-3 w-5/6" />
              <Skeleton className="h-3 w-2/3" />
            </div>
          }
        >
          <NarrativeText text={narrative ?? t.overview} />
        </Deferred>
      </div>
    </div>
  );
}

function NarrativeText({ text }) {
  return (
    <p title={text} className="line-clamp-3 text-body text-fg-muted">
      {text}
    </p>
  );
}
