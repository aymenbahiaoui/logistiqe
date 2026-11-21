import { useState } from "react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import { X } from "lucide-react";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { dlcDict } from "../i18n/pages/dlc";

// Reuses the exact same 4 badge hues already established by
// resources/js/Pages/Stock.jsx's `statusStyles` (emerald/amber/red/blue) —
// no prior mock exists for this brand-new page (confirmed against
// docs/frontend-inventory.md), so per CLAUDE.md's fallback convention the
// closest sibling's exact classes are copied verbatim rather than
// inventing a new visual style. Destockage and Liquidation both double up
// on red (both are "will not clear in time without action" situations),
// the same doubling-up precedent Stock.jsx itself already sets for its own
// extra statuses beyond the original ok/low/critical mock.
const escalationStyles = {
  vente_normale_renforcee: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  promotion: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  destockage: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
  liquidation: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
};

/**
 * "Suivi DLC" page — /dlc (App\Http\Controllers\DlcController). Brand-new
 * page: no prior mock screen exists for a DLC/expiry tracking view (checked
 * against docs/frontend-inventory.md before writing this), so this is
 * newly-commissioned UI, not a modification of frozen design — per
 * CLAUDE.md's own carve-out for that case.
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) and the
 * KPI-grid + table layout below are copied verbatim from
 * resources/js/Pages/Stock.jsx (itself following the same shell precedent
 * from Forecast.jsx / LogisticsDashboard.jsx) — the closest conceptual
 * sibling (same "inventory health table with a KPI header row" shape),
 * with only the columns adapted to this module's data: lot, DLC, jours
 * restants, quantité/valeur à risque, niveau d'escalade, action
 * recommandée, in place of Stock.jsx's warehouse/stock/proposition columns.
 */
export default function Dlc({ dlcStats, dlcLots, dlcEscalationLabels }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const t = useT(dlcDict);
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
          <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.title}</h1>
              <p className="text-sm text-slate-500 dark:text-slate-400">{t.subtitle}</p>
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {dlcStats.map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.atRisk}</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">SKU</th>
                    <th className="pb-2 font-medium">{t.product}</th>
                    <th className="pb-2 font-medium">{t.lot}</th>
                    <th className="pb-2 font-medium">{t.dlc}</th>
                    <th className="pb-2 font-medium text-end">{t.daysLeft}</th>
                    <th className="pb-2 font-medium text-end">{t.qtyAtRisk}</th>
                    <th className="pb-2 font-medium text-end">{t.valueAtRisk}</th>
                    <th className="pb-2 font-medium text-end">{t.level}</th>
                    <th className="pb-2 font-medium">{t.action}</th>
                  </tr>
                </thead>
                <tbody>
                  {dlcLots.map((lot) => (
                    <DlcRow key={lot.id} lot={lot} dlcEscalationLabels={dlcEscalationLabels} />
                  ))}
                  {dlcLots.length === 0 && (
                    <tr>
                      <td colSpan={9} className="py-10 text-center text-slate-400 dark:text-slate-500">
                        {t.empty}
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}

function DlcRow({ lot, dlcEscalationLabels }) {
  const { locale } = useLanguage();
  const d = useT(dashboardDict);

  return (
    <tr className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100">
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{lot.sku}</td>
      <td className="py-2.5 text-slate-700 dark:text-slate-200">{lot.product}</td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{lot.lot}</td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{lot.dlc}</td>
      <td className="py-2.5 text-end font-medium text-slate-900 dark:text-white whitespace-nowrap">
        {lot.joursRestants}
      </td>
      <td className="py-2.5 text-end text-slate-700 dark:text-slate-200 whitespace-nowrap">
        {lot.quantiteNonEcoulee.toLocaleString(locale)}
      </td>
      <td className="py-2.5 text-end font-medium text-slate-900 dark:text-white whitespace-nowrap">
        {lot.valeurARisque.toLocaleString(locale)} €
      </td>
      <td className="py-2.5 text-end">
        <span
          className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${escalationStyles[lot.niveauEscalade]}`}
        >
          {tr(d, dlcEscalationLabels[lot.niveauEscalade])}
        </span>
      </td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 max-w-xs">{tr(d, lot.actionRecommandee)}</td>
    </tr>
  );
}
