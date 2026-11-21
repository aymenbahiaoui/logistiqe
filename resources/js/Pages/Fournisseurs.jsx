import { useState } from "react";
import { useForm, Link } from "@inertiajs/react";
import { Plus, X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useT } from "../i18n/LanguageContext";
import { dashboardDict } from "../i18n/dashboardDict";
import { commonDict } from "../i18n/pages/common";
import { fournisseursDict } from "../i18n/pages/ops";

/**
 * "Fournisseurs" page — /fournisseurs (App\Http\Controllers\SupplierController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/Stock.jsx / AlertsJournal.jsx — the established
 * pattern for every standalone Inertia page in this design system.
 *
 * The directory card/table below is copied from
 * resources/js/components/logistics-dashboard/pages/SuppliersPage.jsx
 * (kept in place, untouched — same precedent as ForecastPage.jsx/StockPage.jsx),
 * with its onTime/quality/score mock columns (which have no backing column
 * on the real `Supplier` model) replaced by the model's actual fields
 * (nom, contact, délai d'annonce, conditions de paiement, statut actif).
 *
 * Add/edit/delete follow the inline-form convention already established by
 * AlertsJournal.jsx: a toggle-open `useForm` posted via
 * `router`/`form.post|put|delete`, per-field small red error text
 * (`text-[11px] text-red-500`), and the shared
 * `rounded-full bg-brand-600 hover:bg-brand-500 ... text-white
 * transition-colors disabled:opacity-60` submit-button family. Delete uses a
 * plain `window.confirm(...)` guard, since no dedicated confirm-dialog
 * component exists anywhere else in this codebase to reuse.
 */
const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

const primaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60";

const secondaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors";

export default function Fournisseurs({ fournisseurs }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(fournisseursDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  const ajoutForm = useForm({
    nom: "",
    contact: "",
    delai_annonce_jours: "",
    conditions_paiement: "",
    montant_minimum_commande: "",
    quantite_minimum_commande: "",
    franco_de_port_dh: "",
  });

  const soumettreAjout = (e) => {
    e.preventDefault();
    ajoutForm.post(route("fournisseurs.store"), {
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
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-3">{t.newSupplier}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <div>
                  <input
                    value={ajoutForm.data.nom}
                    onChange={(e) => ajoutForm.setData("nom", e.target.value)}
                    placeholder={c.name}
                    className={inputClass}
                  />
                  {ajoutForm.errors.nom && <p className="text-[11px] text-red-500 mt-1">{ajoutForm.errors.nom}</p>}
                </div>
                <div>
                  <input
                    value={ajoutForm.data.contact}
                    onChange={(e) => ajoutForm.setData("contact", e.target.value)}
                    placeholder={t.contact}
                    className={inputClass}
                  />
                  {ajoutForm.errors.contact && <p className="text-[11px] text-red-500 mt-1">{ajoutForm.errors.contact}</p>}
                </div>
                <div>
                  <input
                    type="number"
                    min="0"
                    value={ajoutForm.data.delai_annonce_jours}
                    onChange={(e) => ajoutForm.setData("delai_annonce_jours", e.target.value)}
                    placeholder={t.leadTimeDays}
                    className={`${inputClass} w-44`}
                  />
                  {ajoutForm.errors.delai_annonce_jours && (
                    <p className="text-[11px] text-red-500 mt-1">{ajoutForm.errors.delai_annonce_jours}</p>
                  )}
                </div>
                <div>
                  <input
                    value={ajoutForm.data.conditions_paiement}
                    onChange={(e) => ajoutForm.setData("conditions_paiement", e.target.value)}
                    placeholder={t.payment}
                    className={`${inputClass} w-48`}
                  />
                  {ajoutForm.errors.conditions_paiement && (
                    <p className="text-[11px] text-red-500 mt-1">{ajoutForm.errors.conditions_paiement}</p>
                  )}
                </div>
                <div>
                  <input
                    type="number"
                    min="0"
                    value={ajoutForm.data.montant_minimum_commande}
                    onChange={(e) => ajoutForm.setData("montant_minimum_commande", e.target.value)}
                    placeholder={t.minAmount}
                    className={`${inputClass} w-48`}
                  />
                  {ajoutForm.errors.montant_minimum_commande && (
                    <p className="text-[11px] text-red-500 mt-1">{ajoutForm.errors.montant_minimum_commande}</p>
                  )}
                </div>
                <div>
                  <input
                    type="number"
                    min="0"
                    value={ajoutForm.data.quantite_minimum_commande}
                    onChange={(e) => ajoutForm.setData("quantite_minimum_commande", e.target.value)}
                    placeholder={t.minQty}
                    className={`${inputClass} w-52`}
                  />
                  {ajoutForm.errors.quantite_minimum_commande && (
                    <p className="text-[11px] text-red-500 mt-1">{ajoutForm.errors.quantite_minimum_commande}</p>
                  )}
                </div>
                <div>
                  <input
                    type="number"
                    min="0"
                    value={ajoutForm.data.franco_de_port_dh}
                    onChange={(e) => ajoutForm.setData("franco_de_port_dh", e.target.value)}
                    placeholder={t.franco}
                    className={`${inputClass} w-44`}
                  />
                  {ajoutForm.errors.franco_de_port_dh && (
                    <p className="text-[11px] text-red-500 mt-1">{ajoutForm.errors.franco_de_port_dh}</p>
                  )}
                </div>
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
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.directory}</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">{c.supplier}</th>
                    <th className="pb-2 font-medium">{t.contact}</th>
                    <th className="pb-2 font-medium text-end">{t.leadTime}</th>
                    <th className="pb-2 font-medium">{t.payment}</th>
                    <th className="pb-2 font-medium text-end">{c.status}</th>
                    <th className="pb-2 font-medium text-end">{c.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {fournisseurs.map((f) => (
                    <FournisseurRow key={f.id} fournisseur={f} />
                  ))}
                  {fournisseurs.length === 0 && (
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

function FournisseurRow({ fournisseur }) {
  const [modifierOuvert, setModifierOuvert] = useState(false);
  const t = useT(fournisseursDict);
  const c = useT(commonDict);

  const editForm = useForm({
    nom: fournisseur.nom,
    contact: fournisseur.contact || "",
    delai_annonce_jours: fournisseur.delaiAnnonceJours,
    conditions_paiement: fournisseur.conditionsPaiement || "",
    montant_minimum_commande: fournisseur.montantMinimumCommande ?? "",
    quantite_minimum_commande: fournisseur.quantiteMinimumCommande ?? "",
    franco_de_port_dh: fournisseur.francoDePortDh ?? "",
    actif: fournisseur.actif,
  });

  const deleteForm = useForm({});

  const soumettreModifier = (e) => {
    e.preventDefault();
    editForm.put(route("fournisseurs.update", fournisseur.id), {
      preserveScroll: true,
      onSuccess: () => setModifierOuvert(false),
    });
  };

  const supprimer = (e) => {
    e.preventDefault();
    if (window.confirm(c.confirmDelete(t.kind, fournisseur.nom))) {
      deleteForm.delete(route("fournisseurs.destroy", fournisseur.id), { preserveScroll: true });
    }
  };

  if (modifierOuvert) {
    return (
      <tr className="border-t border-slate-100 dark:border-white/5">
        <td colSpan={6} className="py-3">
          <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
            <div>
              <input
                value={editForm.data.nom}
                onChange={(e) => editForm.setData("nom", e.target.value)}
                placeholder={c.name}
                className={inputClass}
              />
              {editForm.errors.nom && <p className="text-[11px] text-red-500 mt-1">{editForm.errors.nom}</p>}
            </div>
            <div>
              <input
                value={editForm.data.contact}
                onChange={(e) => editForm.setData("contact", e.target.value)}
                placeholder={t.contact}
                className={inputClass}
              />
              {editForm.errors.contact && <p className="text-[11px] text-red-500 mt-1">{editForm.errors.contact}</p>}
            </div>
            <div>
              <input
                type="number"
                min="0"
                value={editForm.data.delai_annonce_jours}
                onChange={(e) => editForm.setData("delai_annonce_jours", e.target.value)}
                placeholder={t.leadTimeDays}
                className={`${inputClass} w-44`}
              />
              {editForm.errors.delai_annonce_jours && (
                <p className="text-[11px] text-red-500 mt-1">{editForm.errors.delai_annonce_jours}</p>
              )}
            </div>
            <div>
              <input
                value={editForm.data.conditions_paiement}
                onChange={(e) => editForm.setData("conditions_paiement", e.target.value)}
                placeholder={t.payment}
                className={`${inputClass} w-48`}
              />
              {editForm.errors.conditions_paiement && (
                <p className="text-[11px] text-red-500 mt-1">{editForm.errors.conditions_paiement}</p>
              )}
            </div>
            <div>
              <input
                type="number"
                min="0"
                value={editForm.data.montant_minimum_commande}
                onChange={(e) => editForm.setData("montant_minimum_commande", e.target.value)}
                placeholder={t.minAmount}
                className={`${inputClass} w-48`}
              />
              {editForm.errors.montant_minimum_commande && (
                <p className="text-[11px] text-red-500 mt-1">{editForm.errors.montant_minimum_commande}</p>
              )}
            </div>
            <div>
              <input
                type="number"
                min="0"
                value={editForm.data.quantite_minimum_commande}
                onChange={(e) => editForm.setData("quantite_minimum_commande", e.target.value)}
                placeholder={t.minQty}
                className={`${inputClass} w-52`}
              />
              {editForm.errors.quantite_minimum_commande && (
                <p className="text-[11px] text-red-500 mt-1">{editForm.errors.quantite_minimum_commande}</p>
              )}
            </div>
            <div>
              <input
                type="number"
                min="0"
                value={editForm.data.franco_de_port_dh}
                onChange={(e) => editForm.setData("franco_de_port_dh", e.target.value)}
                placeholder={t.franco}
                className={`${inputClass} w-44`}
              />
              {editForm.errors.franco_de_port_dh && (
                <p className="text-[11px] text-red-500 mt-1">{editForm.errors.franco_de_port_dh}</p>
              )}
            </div>
            <label className="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300 pt-2">
              <input
                type="checkbox"
                checked={editForm.data.actif}
                onChange={(e) => editForm.setData("actif", e.target.checked)}
                className="h-3.5 w-3.5 rounded border-slate-300 accent-brand-600 dark:border-white/20"
              />
              {t.active}
            </label>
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
      <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{fournisseur.nom}</td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{fournisseur.contact || "—"}</td>
      <td className="py-2.5 text-end text-slate-500 dark:text-slate-400 whitespace-nowrap">
        {fournisseur.delaiAnnonceJours} {t.days}
      </td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">
        {fournisseur.conditionsPaiement || "—"}
      </td>
      <td className="py-2.5 text-end">
        <span
          className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${
            fournisseur.actif
              ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
              : "bg-slate-200 text-slate-600 dark:bg-white/10 dark:text-slate-300"
          }`}
        >
          {fournisseur.actif ? t.active : t.inactive}
        </span>
      </td>
      <td className="py-2.5 text-end">
        <div className="flex justify-end gap-2">
          <Link href={route("fournisseurs.show", fournisseur.id)} className={secondaryButtonClass}>
            {t.view}
          </Link>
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
