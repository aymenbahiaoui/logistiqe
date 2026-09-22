import { useState } from "react";
import { Deferred } from "@inertiajs/react";
import { X, Package } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import DemandChart from "../components/logistics-dashboard/DemandChart";

/**
 * "Prévisions IA" page — /forecast (App\Http\Controllers\ForecastController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/LogisticsDashboard.jsx: that's the only page in
 * this codebase that renders this design system's chrome, and there's no
 * extracted layout component to reuse instead (see docs/frontend-inventory.md
 * — the whole "Company" dashboard is one big client-side-routed SPA with a
 * single Inertia entry point). SidebarNav now performs real routed Inertia
 * navigation entirely on its own (see SidebarNav.jsx) — every nav item is a
 * genuine `<Link>` to its own URL, so this page no longer needs to pass it
 * `active`/`onSelect` props at all.
 *
 * Content below the header (KPI cards, demand chart, "Risque de rupture"
 * list) is copied from
 * resources/js/components/logistics-dashboard/pages/ForecastPage.jsx,
 * unchanged in JSX/classes, with its two hardcoded data imports
 * (forecastPageStats, stockoutRisks) replaced by real Inertia props, and
 * DemandChart now fed the real demandChartData/defaultActiveChartIndex
 * props instead of reading its own hardcoded import (see DemandChart.jsx).
 */
export default function Forecast({ forecastPageStats, stockoutRisks, demandChartData, defaultActiveChartIndex }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);

  return (
    <div className="flex h-screen flex-col bg-slate-50 dark:bg-navy-950">
      <TopBar onMenuClick={() => setMobileNavOpen(true)} />

      <div className="flex flex-1 overflow-hidden">
        <SidebarNav className="hidden lg:flex" />

        {mobileNavOpen && (
          <div className="fixed inset-0 z-50 lg:hidden">
            <div className="absolute inset-0 bg-black/50" onClick={() => setMobileNavOpen(false)} />
            <div className="absolute inset-y-0 left-0">
              <SidebarNav className="!flex h-full" />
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

        <main className="flex-1 overflow-y-auto p-4 space-y-4">
          <div>
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Prévisions IA</h1>
            <p className="text-sm text-slate-500 dark:text-slate-400">
              Prévisions de la demande et recommandations générées par l'IA.
            </p>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {forecastPageStats.map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div className="lg:col-span-2">
              <Deferred
                data="demandChartData"
                fallback={
                  <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03] h-[280px] animate-pulse flex flex-col justify-end gap-2">
                    <div className="h-4 w-40 rounded bg-slate-200 dark:bg-white/10 mb-2" />
                    <div className="flex-1 flex items-end gap-2">
                      {[40, 65, 50, 80, 55, 70, 45, 60, 75, 50, 65, 55].map((h, i) => (
                        <div
                          key={i}
                          className="flex-1 rounded-t bg-slate-200 dark:bg-white/10"
                          style={{ height: `${h}%` }}
                        />
                      ))}
                    </div>
                  </div>
                }
              >
                <DemandChart data={demandChartData ?? []} activeIndex={defaultActiveChartIndex} />
              </Deferred>
            </div>

            <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Risque de rupture</h2>
              {stockoutRisks.length === 0 ? (
                <p className="text-[13px] text-slate-400 dark:text-slate-500">
                  Aucun risque de rupture détecté sur les 90 prochains jours.
                </p>
              ) : (
                <ul className="space-y-3">
                  {stockoutRisks.map((r) => (
                    <li key={r.sku} className="flex items-start gap-3">
                      <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400">
                        <Package className="h-4.5 w-4.5" />
                      </span>
                      <div>
                        <p className="text-[13px] font-medium text-slate-800 dark:text-slate-100">
                          {r.sku} – {r.product}
                        </p>
                        <p className="text-[11px] text-slate-400 dark:text-slate-500">
                          Rupture dans {r.daysLeft} jours · Commander {r.recommendedQty.toLocaleString("fr-FR")} unités
                        </p>
                      </div>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}
