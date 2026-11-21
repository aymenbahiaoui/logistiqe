import { useState } from "react";
import { useForm, Deferred } from "@inertiajs/react";
import { Plus, X, ArrowRight } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { commonDict } from "../i18n/pages/common";
import { zonesDict } from "../i18n/pages/ops";

/**
 * "Zones de stockage" page — /zones-stockage
 * (App\Http\Controllers\StorageZoneController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/Stock.jsx / AlertsJournal.jsx.
 *
 * Per the StorageZoneController docblock, the grid below reuses
 * resources/js/components/logistics-dashboard/pages/WarehousesPage.jsx's
 * exact card-grid scaffolding verbatim (title/subtitle block + a responsive
 * `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4` of
 * `rounded-2xl border ... p-4 sm:p-5` cards, each with a header row + a
 * status-style pill), but the fields are limited to the real `StorageZone`
 * model's actual columns (nom, type/typeLabel, priorité) — WarehousesPage's
 * mock-only utilization %/staff headcount have no backing column here and
 * are dropped rather than fabricated, per CLAUDE.md. The pill's color
 * classes are the same `bg-*-100 text-*-700 dark:bg-*-500/15
 * dark:text-*-300` family already used by WarehousesPage/TransportPage for
 * status badges — no new color is introduced, just reused per `type` instead
 * of per status.
 *
 * Add/edit/delete reuse the exact inline-`useForm` convention already
 * established by Produits.jsx / Fournisseurs.jsx / AlertsJournal.jsx: a
 * toggle-open form (the add form as its own card above the grid; per-card
 * edit swaps the card's content for the same form), small red per-field
 * error text, the shared `rounded-full bg-brand-600 ...` submit-button
 * family, and a plain `window.confirm(...)` delete guard. `type` is a
 * `<select>` populated from the `typeOptions` prop the controller sends
 * (value/label pairs for the 4 StorageZoneType enum values).
 *
 * ## Agent Entrepôt — "Recommandations de réimplantation" section
 *
 * Added below the zones grid rather than as a separate page: it's a
 * "what should move where and why" list ABOUT these same zones (see
 * App\Services\Entrepot\ReimplantationRecommender), not a duplicate of the
 * CRUD grid above — genuinely new UI, not a modification of the frozen
 * zones-grid design. The table layout is copied verbatim from
 * resources/js/Pages/Dlc.jsx's "Lots à risque" table (closest sibling: a
 * ranked list of situations needing action), and the deferred-prop +
 * skeleton-fallback wiring (`<Deferred data="..." fallback={...}>`) is
 * copied verbatim from resources/js/Pages/Forecast.jsx's `demandChartData`
 * usage — this list is deferred (App\Http\Controllers\StorageZoneController)
 * because computing it scans the whole active-product portfolio.
 */
const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

const primaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60";

const secondaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors";

const typeStyles = {
  reception: "bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300",
  picking: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  reserve: "bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300",
  expedition: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
};

function ChampsZone({ form, typeOptions }) {
  const t = useT(zonesDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  return (
    <>
      <div>
        <input
          value={form.data.nom}
          onChange={(e) => form.setData("nom", e.target.value)}
          placeholder={c.name}
          className={`${inputClass} w-48`}
        />
        {form.errors.nom && <p className="text-[11px] text-red-500 mt-1">{form.errors.nom}</p>}
      </div>
      <div>
        <select
          value={form.data.type}
          onChange={(e) => form.setData("type", e.target.value)}
          className={`${inputClass} w-40`}
        >
          <option value="">{t.type}</option>
          {typeOptions.map((opt) => (
            <option key={opt.value} value={opt.value}>
              {tr(d, opt.label)}
            </option>
          ))}
        </select>
        {form.errors.type && <p className="text-[11px] text-red-500 mt-1">{form.errors.type}</p>}
      </div>
      <div>
        <input
          type="number"
          min="0"
          value={form.data.priorite}
          onChange={(e) => form.setData("priorite", e.target.value)}
          placeholder={t.priority}
          className={`${inputClass} w-28`}
        />
        {form.errors.priorite && <p className="text-[11px] text-red-500 mt-1">{form.errors.priorite}</p>}
      </div>
    </>
  );
}

function formatDuree(secondes, locale, t) {
  if (secondes === null || secondes === undefined) return "—";
  if (secondes < 60) return `${secondes.toLocaleString(locale, { maximumFractionDigits: 0 })} ${t.sec}`;
  return `${(secondes / 60).toLocaleString(locale, { maximumFractionDigits: 1 })} ${t.min}`;
}

function KpiEntrepot({ kpi }) {
  const t = useT(zonesDict);
  const { locale } = useLanguage();
  const fmt = (s) => formatDuree(s, locale, t);

  if (!kpi || kpi.nombreSessions === 0) {
    return <p className="py-6 text-center text-slate-400 dark:text-slate-500">{t.noSession}</p>;
  }

  return (
    <div className="space-y-4">
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
          <p className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.avgLine}</p>
          <p className="text-lg font-semibold text-slate-900 dark:text-white">{fmt(kpi.tempsMoyenParLigneSecondes)}</p>
        </div>
        <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
          <p className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.avgUnit}</p>
          <p className="text-lg font-semibold text-slate-900 dark:text-white">{fmt(kpi.tempsMoyenParUniteSecondes)}</p>
        </div>
        <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
          <p className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.avgOrder}</p>
          <p className="text-lg font-semibold text-slate-900 dark:text-white">{fmt(kpi.tempsMoyenParCommandeSecondes)}</p>
        </div>
      </div>

      {kpi.zoneLaPlusLenteNom && (
        <p className="text-[11px] text-amber-600 dark:text-amber-400">
          {t.signal(kpi.zoneLaPlusLenteNom, fmt(kpi.zoneLaPlusLenteTempsParLigneSecondes))}
        </p>
      )}

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <h3 className="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">{t.byPicker}</h3>
          <table className="w-full text-sm">
            <tbody>
              {kpi.parPreparateur.map((p, i) => (
                <tr key={`${p.nom}-${i}`} className="border-t border-slate-100 dark:border-white/5">
                  <td className="py-1.5 text-slate-700 dark:text-slate-200">{p.nom}</td>
                  <td className="py-1.5 text-end text-slate-400 dark:text-slate-500">{t.sessions(p.nombreSessions)}</td>
                  <td className="py-1.5 text-end text-slate-500 dark:text-slate-400">{fmt(p.tempsMoyenParLigneSecondes)} {t.perLine}</td>
                </tr>
              ))}
              {kpi.parPreparateur.length === 0 && (
                <tr>
                  <td className="py-3 text-center text-slate-400 dark:text-slate-500">{t.noData}</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <div>
          <h3 className="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">{t.byZone}</h3>
          <table className="w-full text-sm">
            <tbody>
              {kpi.parZone.map((z, i) => (
                <tr key={`${z.nom}-${i}`} className="border-t border-slate-100 dark:border-white/5">
                  <td className="py-1.5 text-slate-700 dark:text-slate-200">{z.nom}</td>
                  <td className="py-1.5 text-end text-slate-400 dark:text-slate-500">{t.sessions(z.nombreSessions)}</td>
                  <td className="py-1.5 text-end text-slate-500 dark:text-slate-400">{fmt(z.tempsMoyenParLigneSecondes)} {t.perLine}</td>
                </tr>
              ))}
              {kpi.parZone.length === 0 && (
                <tr>
                  <td className="py-3 text-center text-slate-400 dark:text-slate-500">{t.noData}</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}

export default function ZonesStockage({ zones, typeOptions, recommandationsReimplantation, kpiEntrepot }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(zonesDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  const ajoutForm = useForm({
    nom: "",
    type: "",
    priorite: "",
  });

  const soumettreAjout = (e) => {
    e.preventDefault();
    ajoutForm.post(route("zones-stockage.store"), {
      preserveScroll: true,
      onSuccess: () => {
        ajoutForm.reset();
        setAjoutOuvert(false);
      },
    });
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
          <FlashBanner />

          <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.title}</h1>
              <p className="text-sm text-slate-500 dark:text-slate-400">{t.subtitle}</p>
            </div>
            <button
              onClick={() => setAjoutOuvert((o) => !o)}
              className="inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-4 py-2 text-xs font-semibold text-white transition-colors disabled:opacity-60 shrink-0"
            >
              <Plus className="h-3.5 w-3.5" />
              {t.add}
            </button>
          </div>

          {ajoutOuvert && (
            <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-3">{t.newZone}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <ChampsZone form={ajoutForm} typeOptions={typeOptions} />
                <div className="flex gap-2 pt-0.5">
                  <button type="submit" disabled={ajoutForm.processing} className={primaryButtonClass}>
                    {c.create}
                  </button>
                  <button type="button" onClick={() => setAjoutOuvert(false)} className={secondaryButtonClass}>
                    {c.cancel}
                  </button>
                </div>
              </form>
            </div>
          )}

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {zones.map((z) => (
              <ZoneCard key={z.id} zone={z} typeOptions={typeOptions} />
            ))}
            {zones.length === 0 && (
              <div className="col-span-full rounded-2xl border border-slate-200 bg-white p-10 text-center text-slate-400 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-500">
                {t.empty}
              </div>
            )}
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.reimpl}</h2>
            <Deferred
              data="recommandationsReimplantation"
              fallback={
                <div className="animate-pulse space-y-2">
                  {[0, 1, 2].map((i) => (
                    <div key={i} className="h-10 rounded-lg bg-slate-100 dark:bg-white/5" />
                  ))}
                </div>
              }
            >
              <RecommandationsReimplantation recommandations={recommandationsReimplantation ?? []} />
            </Deferred>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.kpiTitle}</h2>
            <Deferred
              data="kpiEntrepot"
              fallback={
                <div className="animate-pulse space-y-2">
                  {[0, 1, 2].map((i) => (
                    <div key={i} className="h-10 rounded-lg bg-slate-100 dark:bg-white/5" />
                  ))}
                </div>
              }
            >
              <KpiEntrepot kpi={kpiEntrepot} />
            </Deferred>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}

function RecommandationsReimplantation({ recommandations }) {
  const t = useT(zonesDict);
  const d = useT(dashboardDict);

  return (
    <div className="overflow-x-auto">
      <table className="w-full text-sm">
        <thead>
          <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
            <th className="pb-2 font-medium">{t.reference}</th>
            <th className="pb-2 font-medium">{t.product}</th>
            <th className="pb-2 font-medium">{t.currentZone}</th>
            <th className="pb-2 font-medium">{t.recommendedZone}</th>
            <th className="pb-2 font-medium">{t.why}</th>
          </tr>
        </thead>
        <tbody>
          {recommandations.map((r, i) => (
            <tr
              key={`${r.productId}-${r.type}-${i}`}
              className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
            >
              <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{r.productReference}</td>
              <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{r.productDesignation}</td>
              <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                {r.zoneActuelleNom || "—"}
              </td>
              <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">
                {r.zoneRecommandeeNom ? (
                  <span className="inline-flex items-center gap-1">
                    <ArrowRight className="h-3.5 w-3.5 text-brand-500 rtl:rotate-180" />
                    {r.zoneRecommandeeNom}
                  </span>
                ) : (
                  t.fifo
                )}
              </td>
              <td className="py-2.5 text-slate-500 dark:text-slate-400 max-w-md">{tr(d, r.explication)}</td>
            </tr>
          ))}
          {recommandations.length === 0 && (
            <tr>
              <td colSpan={5} className="py-10 text-center text-slate-400 dark:text-slate-500">
                {t.noReimpl}
              </td>
            </tr>
          )}
        </tbody>
      </table>
    </div>
  );
}

function ZoneCard({ zone, typeOptions }) {
  const [modifierOuvert, setModifierOuvert] = useState(false);
  const t = useT(zonesDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  const editForm = useForm({
    nom: zone.nom,
    type: zone.type,
    priorite: zone.priorite,
  });

  const deleteForm = useForm({});

  const soumettreModifier = (e) => {
    e.preventDefault();
    editForm.put(route("zones-stockage.update", zone.id), {
      preserveScroll: true,
      onSuccess: () => setModifierOuvert(false),
    });
  };

  const supprimer = (e) => {
    e.preventDefault();
    if (window.confirm(c.confirmDelete(t.kind, zone.nom))) {
      deleteForm.delete(route("zones-stockage.destroy", zone.id), { preserveScroll: true });
    }
  };

  if (modifierOuvert) {
    return (
      <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
        <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
          <ChampsZone form={editForm} typeOptions={typeOptions} />
          <div className="flex gap-2 pt-0.5">
            <button type="submit" disabled={editForm.processing} className={primaryButtonClass}>
              {c.save}
            </button>
            <button type="button" onClick={() => setModifierOuvert(false)} className={secondaryButtonClass}>
              {c.cancel}
            </button>
          </div>
        </form>
      </div>
    );
  }

  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-start justify-between">
        <div>
          <h3 className="font-semibold text-slate-900 dark:text-white">{zone.nom}</h3>
          <p className="text-xs text-slate-400 dark:text-slate-500">{t.priorityN(zone.priorite)}</p>
        </div>
        <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${typeStyles[zone.type] || typeStyles.reserve}`}>
          {tr(d, zone.typeLabel)}
        </span>
      </div>

      <div className="mt-4 flex justify-end gap-2">
        <button onClick={() => setModifierOuvert(true)} className={secondaryButtonClass}>
          {c.edit}
        </button>
        <button onClick={supprimer} disabled={deleteForm.processing} className={secondaryButtonClass}>
          {c.delete}
        </button>
      </div>
    </div>
  );
}
