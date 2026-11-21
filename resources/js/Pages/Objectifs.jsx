import { useState } from "react";
import { useForm } from "@inertiajs/react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { X } from "lucide-react";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { commonDict } from "../i18n/pages/common";
import { objectifsDict } from "../i18n/pages/objectifs";

/**
 * "Objectifs" page — /objectifs (App\Http\Controllers\SalesTargetController).
 *
 * No mock page exists for this entity (see docs/frontend-inventory.md).
 * Shell (TopBar/SidebarNav/Footer/mobile-nav/FlashBanner) and the KPI-grid +
 * table + inline-form structure below are copied from
 * resources/js/Pages/Achats.jsx verbatim in JSX/classes — including its own
 * `inputClass`/`primaryButtonClass`/`secondaryButtonClass` constants,
 * reproduced identically here rather than re-invented. Achats.jsx's own
 * docblock documents this exact "extend, don't invent" precedent for a new
 * screen with no prior mock to adapt.
 */
const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

const primaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60";

const secondaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors";

function tauxBadgeClass(taux) {
  if (taux === null) return "bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400";
  if (taux < 80) return "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300";
  if (taux < 100) return "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300";
  return "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300";
}

export default function Objectifs({ objectifsStats, objectifs, scopes, gammes, marques, produits }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const [formulaireOuvert, setFormulaireOuvert] = useState(false);
  const t = useT(objectifsDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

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

          <div className="flex items-start justify-between gap-4">
            <div>
              <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.title}</h1>
              <p className="text-sm text-slate-500 dark:text-slate-400">{t.subtitle}</p>
            </div>
            <button onClick={() => setFormulaireOuvert((o) => !o)} className={primaryButtonClass}>
              {formulaireOuvert ? c.cancel : t.add}
            </button>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {objectifsStats.map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </div>

          {formulaireOuvert && (
            <NouvelObjectifForm
              scopes={scopes}
              gammes={gammes}
              marques={marques}
              produits={produits}
              onDone={() => setFormulaireOuvert(false)}
            />
          )}

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.monthTitle}</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">{t.scope}</th>
                    <th className="pb-2 font-medium">{t.reference}</th>
                    <th className="pb-2 font-medium text-end">{t.target}</th>
                    <th className="pb-2 font-medium text-end">{t.achieved}</th>
                    <th className="pb-2 font-medium text-end">{t.rate}</th>
                    <th className="pb-2 font-medium text-end">{c.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {objectifs.map((o) => (
                    <ObjectifRow key={o.id} objectif={o} />
                  ))}
                  {objectifs.length === 0 && (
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

function ObjectifRow({ objectif }) {
  const [editionOuverte, setEditionOuverte] = useState(false);
  const t = useT(objectifsDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);
  const { locale } = useLanguage();

  const destroyForm = useForm({});

  const supprimer = (e) => {
    e.preventDefault();
    if (window.confirm(t.confirmDelete(tr(d, objectif.porteeLabel), objectif.porteeReference))) {
      destroyForm.delete(route("objectifs.destroy", objectif.id), { preserveScroll: true });
    }
  };

  return (
    <>
      <tr className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100">
        <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{tr(d, objectif.porteeLabel)}</td>
        <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{objectif.porteeReference}</td>
        <td className="py-2.5 text-end text-slate-900 dark:text-white whitespace-nowrap">
          {objectif.montantCibleDh ? tr(d, objectif.montantCibleDh) : "—"}
          {objectif.quantiteCible !== null && (
            <div className="text-[11px] font-normal text-slate-400 dark:text-slate-500">
              {objectif.quantiteCible.toLocaleString(locale)} {t.units}
            </div>
          )}
        </td>
        <td className="py-2.5 text-end text-slate-500 dark:text-slate-400 whitespace-nowrap">{tr(d, objectif.montantRealiseDh)}</td>
        <td className="py-2.5 text-end">
          <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${tauxBadgeClass(objectif.tauxAtteintePourcentage)}`}>
            {objectif.tauxAtteintePourcentage !== null ? `${objectif.tauxAtteintePourcentage}%` : t.na}
          </span>
        </td>
        <td className="py-2.5 text-end">
          <div className="flex justify-end flex-wrap gap-2">
            <button onClick={() => setEditionOuverte((o) => !o)} className={secondaryButtonClass}>
              {c.edit}
            </button>
            <button onClick={supprimer} disabled={destroyForm.processing} className={secondaryButtonClass}>
              {c.delete}
            </button>
          </div>
        </td>
      </tr>
      {editionOuverte && (
        <tr className="border-t border-slate-100 dark:border-white/5">
          <td colSpan={6} className="py-3">
            <EditionObjectifForm objectif={objectif} onDone={() => setEditionOuverte(false)} />
          </td>
        </tr>
      )}
    </>
  );
}

function EditionObjectifForm({ objectif, onDone }) {
  const t = useT(objectifsDict);
  const c = useT(commonDict);
  const form = useForm({
    quantite_cible: objectif.quantiteCible ?? "",
    montant_cible_dh: "",
  });

  const soumettre = (e) => {
    e.preventDefault();
    form.put(route("objectifs.update", objectif.id), {
      preserveScroll: true,
      onSuccess: () => onDone(),
    });
  };

  return (
    <form onSubmit={soumettre} className="flex flex-wrap items-end gap-2 rounded-xl border border-slate-200 dark:border-white/10 p-3">
      <div>
        <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.targetQty}</label>
        <input
          type="number"
          min="0"
          step="0.001"
          value={form.data.quantite_cible}
          onChange={(e) => form.setData("quantite_cible", e.target.value)}
          className={`${inputClass} block mt-1 w-32`}
        />
      </div>
      <div>
        <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.targetAmount}</label>
        <input
          type="number"
          min="0"
          step="0.01"
          value={form.data.montant_cible_dh}
          onChange={(e) => form.setData("montant_cible_dh", e.target.value)}
          className={`${inputClass} block mt-1 w-32`}
        />
      </div>
      <button type="submit" disabled={form.processing} className={primaryButtonClass}>
        {c.save}
      </button>
      <button type="button" onClick={onDone} className={secondaryButtonClass}>
        {c.cancel}
      </button>
      {(form.errors.quantite_cible || form.errors.montant_cible_dh) && (
        <p className="w-full text-xs text-red-600 dark:text-red-400">
          {form.errors.quantite_cible || form.errors.montant_cible_dh}
        </p>
      )}
    </form>
  );
}

function NouvelObjectifForm({ scopes, gammes, marques, produits, onDone }) {
  const t = useT(objectifsDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);
  const form = useForm({
    periode: new Date().toISOString().slice(0, 7) + "-01",
    portee: scopes?.[0]?.value ?? "global",
    portee_reference: "",
    quantite_cible: "",
    montant_cible_dh: "",
  });

  const soumettre = (e) => {
    e.preventDefault();
    form.post(route("objectifs.store"), {
      preserveScroll: true,
      onSuccess: () => onDone(),
    });
  };

  const optionsPourPortee = () => {
    if (form.data.portee === "gamme") return gammes;
    if (form.data.portee === "marque") return marques;
    return null;
  };

  return (
    <form onSubmit={soumettre} className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03] space-y-3">
      <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{t.newTarget}</h2>
      <div className="flex flex-wrap items-end gap-2">
        <div>
          <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.month}</label>
          <input
            type="month"
            value={form.data.periode.slice(0, 7)}
            onChange={(e) => form.setData("periode", e.target.value + "-01")}
            className={`${inputClass} block mt-1`}
          />
        </div>
        <div>
          <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.scope}</label>
          <select
            value={form.data.portee}
            onChange={(e) => {
              form.setData("portee", e.target.value);
              form.setData("portee_reference", "");
            }}
            className={`${inputClass} block mt-1`}
          >
            {scopes.map((s) => (
              <option key={s.value} value={s.value}>
                {tr(d, s.label)}
              </option>
            ))}
          </select>
        </div>

        {form.data.portee === "produit" && (
          <div>
            <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{c.product}</label>
            <select
              value={form.data.portee_reference}
              onChange={(e) => form.setData("portee_reference", e.target.value)}
              className={`${inputClass} block mt-1`}
            >
              <option value="">—</option>
              {produits.map((p) => (
                <option key={p.id} value={p.id}>
                  {p.designation}
                </option>
              ))}
            </select>
          </div>
        )}

        {(form.data.portee === "gamme" || form.data.portee === "marque") && (
          <div>
            <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">
              {form.data.portee === "gamme" ? t.range : t.brand}
            </label>
            <input
              list="objectif-options-portee"
              value={form.data.portee_reference}
              onChange={(e) => form.setData("portee_reference", e.target.value)}
              className={`${inputClass} block mt-1 w-40`}
            />
            <datalist id="objectif-options-portee">
              {(optionsPourPortee() ?? []).map((v) => (
                <option key={v} value={v} />
              ))}
            </datalist>
          </div>
        )}

        <div>
          <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.targetQty}</label>
          <input
            type="number"
            min="0"
            step="0.001"
            value={form.data.quantite_cible}
            onChange={(e) => form.setData("quantite_cible", e.target.value)}
            className={`${inputClass} block mt-1 w-32`}
          />
        </div>
        <div>
          <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">{t.targetAmount}</label>
          <input
            type="number"
            min="0"
            step="0.01"
            value={form.data.montant_cible_dh}
            onChange={(e) => form.setData("montant_cible_dh", e.target.value)}
            className={`${inputClass} block mt-1 w-32`}
          />
        </div>

        <button type="submit" disabled={form.processing} className={primaryButtonClass}>
          {c.create}
        </button>
        <button type="button" onClick={onDone} className={secondaryButtonClass}>
          {c.cancel}
        </button>
      </div>
      {Object.values(form.errors).length > 0 && (
        <p className="text-xs text-red-600 dark:text-red-400">{Object.values(form.errors)[0]}</p>
      )}
    </form>
  );
}
