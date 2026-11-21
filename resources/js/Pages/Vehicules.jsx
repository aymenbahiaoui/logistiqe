import { useState } from "react";
import { useForm } from "@inertiajs/react";
import { Plus, X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict } from "../i18n/dashboardDict";
import { commonDict } from "../i18n/pages/common";
import { vehiculesDict } from "../i18n/pages/catalog";

/**
 * "Véhicules" page — /vehicules (App\Http\Controllers\VehicleController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/Stock.jsx / AlertsJournal.jsx.
 *
 * Per the VehicleController docblock, the card/table below reuses
 * resources/js/components/logistics-dashboard/pages/TransportPage.jsx's
 * exact scaffolding (title/subtitle block + a single card containing a
 * directory table) verbatim, but the columns are limited to the real
 * `Vehicle` model's actual fields (nom, capacité, type) — TransportPage.jsx's
 * mock fleet-tracking columns (chauffeur, itinéraire, ETA, statut
 * transit/idle/maintenance) have no backing column on this model and are not
 * reproduced, per CLAUDE.md's rule against inventing data. The KPI cards
 * from the mock (transportStats) are also mock-only aggregate numbers with
 * no backing query here, so they are dropped rather than fabricated; the
 * card/table is kept intact.
 *
 * Add/edit/delete follow the exact inline-`useForm` convention already
 * established by Produits.jsx / Fournisseurs.jsx / AlertsJournal.jsx.
 */
const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

const primaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60";

const secondaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors";

function ChampsVehicule({ form }) {
  const t = useT(vehiculesDict);
  const c = useT(commonDict);

  return (
    <>
      <div>
        <input
          value={form.data.nom}
          onChange={(e) => form.setData("nom", e.target.value)}
          placeholder={c.name}
          className={`${inputClass} w-40`}
        />
        {form.errors.nom && <p className="text-[11px] text-red-500 mt-1">{form.errors.nom}</p>}
      </div>
      <div>
        <input
          type="number"
          step="0.001"
          min="0"
          value={form.data.capacite}
          onChange={(e) => form.setData("capacite", e.target.value)}
          placeholder={t.capacity}
          className={`${inputClass} w-32`}
        />
        {form.errors.capacite && <p className="text-[11px] text-red-500 mt-1">{form.errors.capacite}</p>}
      </div>
      <div>
        <input
          value={form.data.type}
          onChange={(e) => form.setData("type", e.target.value)}
          placeholder={t.type}
          className={`${inputClass} w-32`}
        />
        {form.errors.type && <p className="text-[11px] text-red-500 mt-1">{form.errors.type}</p>}
      </div>
      <div>
        <input
          type="number"
          step="0.01"
          min="0"
          value={form.data.cout_par_km_dh}
          onChange={(e) => form.setData("cout_par_km_dh", e.target.value)}
          placeholder={t.costPerKm}
          className={`${inputClass} w-32`}
        />
        {form.errors.cout_par_km_dh && <p className="text-[11px] text-red-500 mt-1">{form.errors.cout_par_km_dh}</p>}
      </div>
    </>
  );
}

export default function Vehicules({ vehicules }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(vehiculesDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  const ajoutForm = useForm({
    nom: "",
    capacite: "",
    type: "",
    cout_par_km_dh: "",
  });

  const soumettreAjout = (e) => {
    e.preventDefault();
    ajoutForm.post(route("vehicules.store"), {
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
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-3">{t.newVehicle}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <ChampsVehicule form={ajoutForm} />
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

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.fleet}</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">{t.vehicle}</th>
                    <th className="pb-2 font-medium text-end">{t.capacity}</th>
                    <th className="pb-2 font-medium">{t.type}</th>
                    <th className="pb-2 font-medium text-end">{c.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {vehicules.map((v) => (
                    <VehiculeRow key={v.id} vehicule={v} />
                  ))}
                  {vehicules.length === 0 && (
                    <tr>
                      <td colSpan={4} className="py-10 text-center text-slate-400 dark:text-slate-500">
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

function VehiculeRow({ vehicule }) {
  const [modifierOuvert, setModifierOuvert] = useState(false);
  const t = useT(vehiculesDict);
  const c = useT(commonDict);
  const { locale } = useLanguage();

  const editForm = useForm({
    nom: vehicule.nom,
    capacite: vehicule.capacite,
    type: vehicule.type,
    cout_par_km_dh: vehicule.coutParKmDh ?? "",
  });

  const deleteForm = useForm({});

  const soumettreModifier = (e) => {
    e.preventDefault();
    editForm.put(route("vehicules.update", vehicule.id), {
      preserveScroll: true,
      onSuccess: () => setModifierOuvert(false),
    });
  };

  const supprimer = (e) => {
    e.preventDefault();
    if (window.confirm(c.confirmDelete(t.kind, vehicule.nom))) {
      deleteForm.delete(route("vehicules.destroy", vehicule.id), { preserveScroll: true });
    }
  };

  if (modifierOuvert) {
    return (
      <tr className="border-t border-slate-100 dark:border-white/5">
        <td colSpan={4} className="py-3">
          <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
            <ChampsVehicule form={editForm} />
            <div className="flex gap-2 pt-0.5">
              <button type="submit" disabled={editForm.processing} className={primaryButtonClass}>
                {c.save}
              </button>
              <button type="button" onClick={() => setModifierOuvert(false)} className={secondaryButtonClass}>
                {c.cancel}
              </button>
            </div>
          </form>
        </td>
      </tr>
    );
  }

  return (
    <tr className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100">
      <td className="py-2.5 text-slate-700 dark:text-slate-200 font-medium whitespace-nowrap">{vehicule.nom}</td>
      <td className="py-2.5 text-end text-slate-500 dark:text-slate-400 whitespace-nowrap">
        {vehicule.capacite.toLocaleString(locale)}
      </td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{vehicule.type}</td>
      <td className="py-2.5 text-end">
        <div className="flex justify-end gap-2">
          <button onClick={() => setModifierOuvert(true)} className={secondaryButtonClass}>
            {c.edit}
          </button>
          <button onClick={supprimer} disabled={deleteForm.processing} className={secondaryButtonClass}>
            {c.delete}
          </button>
        </div>
      </td>
    </tr>
  );
}
