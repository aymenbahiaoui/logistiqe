import { useState } from "react";
import { Deferred } from "@inertiajs/react";
import { X, ArrowLeft } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import KpiCardSkeleton from "../components/logistics-dashboard/KpiCardSkeleton";
import RevenueKpiCard from "../components/logistics-dashboard/RevenueKpiCard";
import DemandChart from "../components/logistics-dashboard/DemandChart";
import StockDonut from "../components/logistics-dashboard/StockDonut";
import TopProducts from "../components/logistics-dashboard/TopProducts";
import SupplierTable from "../components/logistics-dashboard/SupplierTable";
import LogisticsFlow from "../components/logistics-dashboard/LogisticsFlow";
import ForecastChart from "../components/logistics-dashboard/ForecastChart";
import AiRecommendations from "../components/logistics-dashboard/AiRecommendations";
import AlertsPanel from "../components/logistics-dashboard/AlertsPanel";
import TasksPanel from "../components/logistics-dashboard/TasksPanel";
import ShipmentsPanel from "../components/logistics-dashboard/ShipmentsPanel";
import { kpis as kpisMock } from "../data/dashboardData";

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
  viewedCompany,
  onBackToPlatform,
  onSwitchToSupervisor,
  kpis,
  revenueKpi,
  alertsFeed,
  narrative,
}) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);

  return (
    <div className="flex h-screen flex-col bg-slate-50 dark:bg-navy-950">
      {viewedCompany && (
        <div className="flex items-center justify-between gap-3 bg-brand-50 border-b border-brand-200 dark:bg-brand-600/15 dark:border-brand-500/20 px-4 py-2 text-sm shrink-0">
          <span className="text-brand-700 dark:text-brand-200">
            Vue en tant que <strong className="text-slate-900 dark:text-white">{viewedCompany}</strong> · Superviseur global
          </span>
          <button
            onClick={onBackToPlatform}
            className="flex items-center gap-1.5 font-medium text-brand-600 hover:text-slate-900 dark:text-brand-300 dark:hover:text-white transition-colors"
          >
            <ArrowLeft className="h-3.5 w-3.5" />
            Retour à la plateforme
          </button>
        </div>
      )}

      <TopBar onMenuClick={() => setMobileNavOpen(true)} />

      <div className="flex flex-1 overflow-hidden">
        <SidebarNav className="hidden lg:flex" onSwitchToSupervisor={onSwitchToSupervisor} />

        {mobileNavOpen && (
          <div className="fixed inset-0 z-50 lg:hidden">
            <div
              className="absolute inset-0 bg-black/50"
              onClick={() => setMobileNavOpen(false)}
            />
            <div className="absolute inset-y-0 left-0">
              <SidebarNav className="!flex h-full" onSwitchToSupervisor={onSwitchToSupervisor} />
            </div>
            <button
              onClick={() => setMobileNavOpen(false)}
              aria-label="Fermer le menu"
              className="absolute top-3 left-[212px] rounded-lg bg-white p-2 text-slate-600 shadow-lg dark:bg-navy-800 dark:text-slate-300"
            >
              <X className="h-4 w-4" />
            </button>
          </div>
        )}

        <div className="flex flex-1 flex-col min-[1440px]:flex-row overflow-y-auto min-[1440px]:overflow-hidden">
          <main className="flex-1 min-[1440px]:overflow-y-auto p-4 space-y-4">
            <DashboardHome kpis={kpis} revenueKpi={revenueKpi} narrative={narrative} />
          </main>

          <aside className="w-full min-[1440px]:w-[340px] shrink-0 border-t min-[1440px]:border-t-0 min-[1440px]:border-l border-slate-200 dark:border-white/10 p-4 min-[1440px]:overflow-y-auto space-y-4">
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

function DashboardHome({ kpis = kpisMock, revenueKpi, narrative }) {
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
          <DemandChart />
        </div>
        <StockDonut />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <TopProducts />
        <SupplierTable />
      </div>

      <LogisticsFlow />

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div className="lg:col-span-2">
          <ForecastChart />
        </div>
        <AiRecommendations />
      </div>
    </>
  );
}

function PageHeader({ narrative }) {
  return (
    <div>
      <h1 className="text-[26px] font-bold text-slate-900 dark:text-white">Bonjour Ihab 👋</h1>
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
          {narrative ?? "Voici un aperçu global de votre chaîne logistique aujourd'hui."}
        </p>
      </Deferred>
    </div>
  );
}
