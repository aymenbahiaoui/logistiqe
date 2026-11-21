import { useState } from "react";
import { router, useForm } from "@inertiajs/react";
import { X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { commonDict } from "../i18n/pages/common";
import { stockDict } from "../i18n/pages/stock";

// Reuses the same 4 badge hues already established across this design
// system (emerald/amber/red/blue — see the mock StockPage.jsx,
// PurchasingPage.jsx, TransportPage.jsx), doubling up on red (both
// time-critical/danger statuses) and blue (both cash-efficiency, no hard
// deadline statuses) rather than inventing two new colors for the two
// extra statuses Agent Stock introduces beyond the mock's ok/low/critical.
const statusStyles = {
  stock_normal: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  stock_faible: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  risque_rupture: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
  surstock: "bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300",
  rotation_faible: "bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300",
  dlc_proche: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
};

const selectClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

/**
 * "Stocks" page (Agent Stock) — /stock
 * (App\Http\Controllers\StockClassificationController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied
 * verbatim from resources/js/Pages/Forecast.jsx, which itself copied it
 * from LogisticsDashboard.jsx (see that file's docblock) — the pattern
 * every standalone Inertia page in this design system follows, there being
 * no extracted layout component to reuse instead.
 *
 * KPI grid + table below are copied from
 * resources/js/components/logistics-dashboard/pages/StockPage.jsx
 * (untouched, left in place — same precedent as ForecastPage.jsx), with
 * hardcoded data replaced by real Inertia props and the following minimal,
 * documented extensions (mock had no equivalent to reuse for these):
 *
 *  - `status` now covers Agent Stock's 6 statuses instead of the mock's 3
 *    (ok/low/critical) — see `statusStyles` above.
 *  - a "Proposition" column shows the costed order proposal for
 *    RisqueRupture rows (quantité suggérée, fournisseur, échéance, coût) and
 *    an "Accepter" button wired to a real `useForm`/`router.post`. The
 *    button reuses the exact `rounded-full bg-brand-600 hover:bg-brand-500
 *    ... text-white transition-colors disabled:opacity-60` submit-button
 *    family used on every other form in this app (Imports/*, Auth/*), sized
 *    down (px-3 py-1.5 text-xs) to fit a table cell.
 *  - a filter bar (statut / gamme / fournisseur / zone) was added above the
 *    table, since CLAUDE.md requires server-side filtering and the mock had
 *    no filter UI at all. The "statut" segmented buttons reuse the pattern
 *    already established by components/dashboard/CompaniesPage.jsx's
 *    active/suspended filter (`rounded-xl border ... p-1` container,
 *    `bg-brand-600 text-white` active state); gamme/fournisseur/zone reuse a
 *    `<select>` styled like this app's existing form inputs (rounded-lg
 *    border border-slate-200 bg-slate-50 ..., see Imports/Create.jsx).
 *    Selecting a filter performs a real Inertia visit
 *    (`router.get(route('stock.index'), ...)`), not client-side filtering.
 *  - a "Recalculer le classement" button in the page header posts to
 *    `stock.recalculer`, reusing the same submit-button family.
 */
export default function Stock({ stockStats, stockItems, stockStatusLabels, filtres, filtreOptions }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const recalculerForm = useForm({});
  const t = useT(stockDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  const appliquerFiltre = (cle, valeur) => {
    router.get(
      route("stock.index"),
      { ...filtres, [cle]: valeur || undefined },
      { preserveState: true, preserveScroll: true, replace: true }
    );
  };

  const recalculer = (e) => {
    e.preventDefault();
    recalculerForm.post(route("stock.recalculer"), { preserveScroll: true });
  };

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
              aria-label={d.closeMenu}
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
            <button
              onClick={recalculer}
              disabled={recalculerForm.processing}
              className="inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-4 py-2 text-xs font-semibold text-white transition-colors disabled:opacity-60 shrink-0"
            >
              {t.recalc}
            </button>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {stockStats.map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <div className="flex flex-col lg:flex-row lg:items-center gap-3 mb-4">
              <div className="flex flex-wrap rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/5 p-1 text-xs font-medium w-fit">
                <button
                  onClick={() => appliquerFiltre("statut", "")}
                  className={`rounded-lg px-3 py-1.5 transition-colors ${
                    !filtres.statut
                      ? "bg-brand-600 text-white"
                      : "text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                  }`}
                >
                  {c.all}
                </button>
                {filtreOptions.statuts.map((s) => (
                  <button
                    key={s.value}
                    onClick={() => appliquerFiltre("statut", s.value)}
                    className={`rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap ${
                      filtres.statut === s.value
                        ? "bg-brand-600 text-white"
                        : "text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                    }`}
                  >
                    {tr(d, s.label)}
                  </button>
                ))}
              </div>

              <div className="flex flex-wrap gap-2 lg:ms-auto">
                <select
                  value={filtres.gamme || ""}
                  onChange={(e) => appliquerFiltre("gamme", e.target.value)}
                  className={selectClass}
                >
                  <option value="">{t.allRanges}</option>
                  {filtreOptions.gammes.map((g) => (
                    <option key={g} value={g}>
                      {g}
                    </option>
                  ))}
                </select>

                <select
                  value={filtres.fournisseur || ""}
                  onChange={(e) => appliquerFiltre("fournisseur", e.target.value)}
                  className={selectClass}
                >
                  <option value="">{t.allSuppliers}</option>
                  {filtreOptions.fournisseurs.map((f) => (
                    <option key={f.id} value={f.id}>
                      {f.nom}
                    </option>
                  ))}
                </select>

                <select
                  value={filtres.zone || ""}
                  onChange={(e) => appliquerFiltre("zone", e.target.value)}
                  className={selectClass}
                >
                  <option value="">{t.allZones}</option>
                  {filtreOptions.zones.map((z) => (
                    <option key={z.id} value={z.id}>
                      {z.nom}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.inventory}</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">SKU</th>
                    <th className="pb-2 font-medium">{c.product}</th>
                    <th className="pb-2 font-medium">{c.warehouse}</th>
                    <th className="pb-2 font-medium text-end">{t.stock}</th>
                    <th className="pb-2 font-medium text-end">{c.status}</th>
                    <th className="pb-2 font-medium text-end">{t.proposal}</th>
                  </tr>
                </thead>
                <tbody>
                  {stockItems.map((item) => (
                    <StockRow key={item.sku} item={item} stockStatusLabels={stockStatusLabels} />
                  ))}
                  {stockItems.length === 0 && (
                    <tr>
                      <td colSpan={6} className="py-10 text-center text-slate-400 dark:text-slate-500">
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

function StockRow({ item, stockStatusLabels }) {
  const form = useForm({});
  const t = useT(stockDict);
  const d = useT(dashboardDict);
  const { locale } = useLanguage();

  const accepter = (e) => {
    e.preventDefault();
    form.post(route("stock.accepter-proposition", item.proposition.classificationId), { preserveScroll: true });
  };

  return (
    <tr className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100">
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{item.sku}</td>
      <td className="py-2.5 text-slate-700 dark:text-slate-200">{item.product}</td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{item.warehouse}</td>
      <td className="py-2.5 text-end font-medium text-slate-900 dark:text-white whitespace-nowrap">
        {item.stock.toLocaleString(locale)}
      </td>
      <td className="py-2.5 text-end">
        <span
          className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${statusStyles[item.status]}`}
        >
          {tr(d, stockStatusLabels[item.status])}
        </span>
      </td>
      <td className="py-2.5 text-end">
        {item.proposition ? (
          <div className="flex flex-col items-end gap-1">
            <span className="text-[11px] text-slate-500 dark:text-slate-400 whitespace-nowrap">
              {item.proposition.quantiteSuggeree !== null ? item.proposition.quantiteSuggeree.toLocaleString(locale) : "—"} {t.unit}
              {item.proposition.echeance ? t.before(item.proposition.echeance) : ""}
              {item.proposition.fournisseurNom ? ` · ${item.proposition.fournisseurNom}` : ""}
              {item.proposition.coutEstime !== null ? ` · ${item.proposition.coutEstime.toLocaleString(locale)} €` : ""}
            </span>
            <button
              onClick={accepter}
              disabled={form.processing}
              className="inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60"
            >
              {t.accept}
            </button>
          </div>
        ) : (
          <span className="text-slate-400 dark:text-slate-500">—</span>
        )}
      </td>
    </tr>
  );
}
