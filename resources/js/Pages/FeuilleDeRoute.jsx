import { useState } from "react";
import { X, Truck } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { routeSheetDict } from "../i18n/pages/analytics";

/**
 * "Feuille de route" — /livraisons/{delivery}/feuille-de-route
 * (App\Http\Controllers\DeliveryController::feuilleDeRoute()).
 *
 * A dedicated, print-friendly page per vehicle/day rather than a toggle on
 * Livraisons.jsx, so a driver/dispatcher can open exactly one tournée in a
 * new tab and print just that. Shell (TopBar / SidebarNav / Footer /
 * mobile-nav handling) and the visible card/table content are copied
 * verbatim from resources/js/Pages/Livraisons.jsx's "Détail des tournées"
 * section — the established convention in this design system (see e.g.
 * Forecast.jsx/Achats.jsx's own docblocks for the same "shell copied
 * verbatim" precedent).
 *
 * Printing itself is a genuinely NEW concern with no existing precedent to
 * copy from anywhere in this codebase (see docs/frontend-inventory.md — no
 * prior page renders a `@media print` rule), so per CLAUDE.md's fallback
 * allowance for real data/behaviour that doesn't fit the frozen design, only
 * the print behaviour is new: Tailwind's built-in `print:hidden` utility
 * (shipped by default, no config/CSS file change needed) hides the
 * navigation chrome (TopBar, SidebarNav, Footer, the "Feuille de route"
 * button itself) when printing, leaving just the ordered stop list and a
 * plain-text header — no new global stylesheet was touched.
 */
export default function FeuilleDeRoute({ tournee }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const t = useT(routeSheetDict);
  const common = useT(dashboardDict);
  const { locale } = useLanguage();

  return (
    <div className="flex h-screen flex-col bg-slate-50 dark:bg-navy-950 print:h-auto print:block print:bg-white">
      <div className="print:hidden">
        <TopBar onMenuClick={() => setMobileNavOpen(true)} />
      </div>

      <div className="flex flex-1 overflow-hidden print:block print:overflow-visible">
        <div className="print:hidden">
          <SidebarNav className="hidden lg:flex" />
        </div>

        {mobileNavOpen && (
          <div className="fixed inset-0 z-50 lg:hidden print:hidden">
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

        <main scroll-region="" className="flex-1 overflow-y-auto p-4 space-y-4 print:overflow-visible print:p-0">
          <div className="print:mb-4">
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white print:text-black">
              {t.title} · {tournee.ref}
            </h1>
            <p className="text-sm text-slate-500 dark:text-slate-400 print:text-black">
              {t.vehicle} : {tournee.vehicleNom} · {t.zone} : {tournee.zoneNom} · {t.date} : {tournee.date} · {t.status} :{" "}
              {tr(common, tournee.statutLabel)} · {t.fill} : {tournee.tauxRemplissage.toLocaleString(locale, { maximumFractionDigits: 1 })} % ({tournee.quantiteTotale} / {tournee.capacite})
            </p>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03] print:border-0 print:p-0 print:rounded-none">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4 print:hidden">
              {t.stops}
            </h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap print:text-black">
                    <th className="pb-2 font-medium">{t.order}</th>
                    <th className="pb-2 font-medium">{t.customer}</th>
                    <th className="pb-2 font-medium">{t.city}</th>
                    <th className="pb-2 font-medium text-end">{t.qty}</th>
                  </tr>
                </thead>
                <tbody>
                  {tournee.lines.map((ligne) => (
                    <tr key={ligne.id} className="border-t border-slate-100 dark:border-white/5 print:border-slate-300">
                      <td className="py-2.5 text-slate-500 dark:text-slate-400 print:text-black">{ligne.ordre}</td>
                      <td className="py-2.5 text-slate-700 dark:text-slate-200 print:text-black whitespace-nowrap">
                        <span className="inline-flex items-center gap-1.5">
                          <Truck className="h-3.5 w-3.5 text-brand-600 dark:text-brand-400 print:hidden" />
                          {ligne.customerNom}
                        </span>
                      </td>
                      <td className="py-2.5 text-slate-500 dark:text-slate-400 print:text-black whitespace-nowrap">
                        {ligne.ville}
                      </td>
                      <td className="py-2.5 text-end text-slate-500 dark:text-slate-400 print:text-black">
                        {ligne.quantite ?? "—"}
                      </td>
                    </tr>
                  ))}
                  {tournee.lines.length === 0 && (
                    <tr>
                      <td colSpan={4} className="py-10 text-center text-slate-400 dark:text-slate-500">
                        {t.none}
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </main>
      </div>

      <div className="print:hidden">
        <Footer />
      </div>
    </div>
  );
}
