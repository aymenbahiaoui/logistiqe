import { useState } from "react";
import { FileText, Users, Euro, ClipboardList, BarChart3, PackageCheck, Download, FileDown, X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import { reportCategories, recentReports } from "../data/dashboardData";

/**
 * "Rapports" page — /rapports (App\Http\Controllers\ReportController).
 *
 * Shell copied verbatim from resources/js/Pages/Forecast.jsx. SidebarNav no
 * longer takes `active`/`onSelect`: real navigation only.
 *
 * Per this task's explicit scope, there is no "reporting engine" concept
 * anywhere in this codebase yet, so content below is copied UNCHANGED from
 * resources/js/components/logistics-dashboard/pages/ReportsPage.jsx,
 * including its two hardcoded data imports (`reportCategories`,
 * `recentReports`) — no real props are wired here, only a real, navigable
 * route. The "Générer le rapport"/download buttons have no backing route
 * (no report generation feature exists) and are left exactly as inert as
 * they already were in the mock (no `onClick` handler existed there either)
 * — the same "leave a not-yet-wired action inert" convention already
 * established elsewhere in this codebase.
 */
const icons = { FileText, Users, Euro, ClipboardList, BarChart3, PackageCheck };

export default function Rapports() {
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
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Rapports</h1>
            <p className="text-sm text-slate-500 dark:text-slate-400">
              Générez et téléchargez des rapports complets sur votre chaîne logistique.
            </p>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {reportCategories.map((r) => {
              const Icon = icons[r.icon];
              return (
                <div
                  key={r.id}
                  className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]"
                >
                  <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600/15 text-brand-600 dark:text-brand-400">
                    <Icon className="h-5 w-5" />
                  </div>
                  <h3 className="mt-3 text-sm font-semibold text-slate-900 dark:text-white">{r.title}</h3>
                  <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">{r.description}</p>
                  <button className="mt-4 flex items-center gap-1.5 text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors">
                    <Download className="h-3.5 w-3.5" />
                    Générer le rapport
                  </button>
                </div>
              );
            })}
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Rapports récents</h2>
            <ul className="divide-y divide-slate-100 dark:divide-white/5">
              {recentReports.map((r) => (
                <li key={r.name} className="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                  <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400">
                    <FileText className="h-4.5 w-4.5" />
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="text-sm font-medium text-slate-800 dark:text-slate-100 truncate">{r.name}</p>
                    <p className="text-[11px] text-slate-400 dark:text-slate-500">
                      {r.date} · {r.size}
                    </p>
                  </div>
                  <button
                    aria-label={`Télécharger ${r.name}`}
                    className="shrink-0 rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-500 dark:hover:bg-white/5 dark:hover:text-white transition-colors"
                  >
                    <FileDown className="h-4 w-4" />
                  </button>
                </li>
              ))}
            </ul>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}
