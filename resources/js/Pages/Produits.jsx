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
import { produitsDict } from "../i18n/pages/catalog";

/**
 * "Produits" page — /produits (App\Http\Controllers\ProductController).
 *
 * No existing mock screen covers this entity (see
 * docs/frontend-inventory.md — Produits/Clients were never mocked in the
 * pre-built design). This page was built new, copying the shell from
 * resources/js/Pages/Stock.jsx/AlertsJournal.jsx, and the card/table classes
 * verbatim from resources/js/components/logistics-dashboard/pages/
 * SuppliersPage.jsx (closest sibling: a plain card with a title + directory
 * table) — no new visual language introduced. Add/edit/delete follow the
 * same inline-`useForm` convention as AlertsJournal.jsx.
 */
const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

const primaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60";

const secondaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors";

function ChampsProduit({ form, fournisseurs }) {
  const t = useT(produitsDict);

  return (
    <>
      <div>
        <input
          value={form.data.reference}
          onChange={(e) => form.setData("reference", e.target.value)}
          placeholder={t.reference}
          className={`${inputClass} w-32`}
        />
        {form.errors.reference && <p className="text-[11px] text-red-500 mt-1">{form.errors.reference}</p>}
      </div>
      <div>
        <input
          value={form.data.designation}
          onChange={(e) => form.setData("designation", e.target.value)}
          placeholder={t.designation}
          className={`${inputClass} w-48`}
        />
        {form.errors.designation && <p className="text-[11px] text-red-500 mt-1">{form.errors.designation}</p>}
      </div>
      <div>
        <input
          value={form.data.gamme}
          onChange={(e) => form.setData("gamme", e.target.value)}
          placeholder={t.range}
          className={`${inputClass} w-32`}
        />
        {form.errors.gamme && <p className="text-[11px] text-red-500 mt-1">{form.errors.gamme}</p>}
      </div>
      <div>
        <input
          value={form.data.marque}
          onChange={(e) => form.setData("marque", e.target.value)}
          placeholder={t.brand}
          className={`${inputClass} w-32`}
        />
        {form.errors.marque && <p className="text-[11px] text-red-500 mt-1">{form.errors.marque}</p>}
      </div>
      <div>
        <input
          value={form.data.unite}
          onChange={(e) => form.setData("unite", e.target.value)}
          placeholder={t.unit}
          className={`${inputClass} w-24`}
        />
        {form.errors.unite && <p className="text-[11px] text-red-500 mt-1">{form.errors.unite}</p>}
      </div>
      <div>
        <input
          type="number"
          step="0.01"
          min="0"
          value={form.data.prix_achat}
          onChange={(e) => form.setData("prix_achat", e.target.value)}
          placeholder={t.buyPrice}
          className={`${inputClass} w-28`}
        />
        {form.errors.prix_achat && <p className="text-[11px] text-red-500 mt-1">{form.errors.prix_achat}</p>}
      </div>
      <div>
        <input
          type="number"
          step="0.01"
          min="0"
          value={form.data.prix_vente}
          onChange={(e) => form.setData("prix_vente", e.target.value)}
          placeholder={t.sellPrice}
          className={`${inputClass} w-28`}
        />
        {form.errors.prix_vente && <p className="text-[11px] text-red-500 mt-1">{form.errors.prix_vente}</p>}
      </div>
      <div>
        <select
          value={form.data.supplier_id || ""}
          onChange={(e) => form.setData("supplier_id", e.target.value || "")}
          className={`${inputClass} w-40`}
        >
          <option value="">{t.noSupplier}</option>
          {fournisseurs.map((f) => (
            <option key={f.id} value={f.id}>
              {f.nom}
            </option>
          ))}
        </select>
        {form.errors.supplier_id && <p className="text-[11px] text-red-500 mt-1">{form.errors.supplier_id}</p>}
      </div>
    </>
  );
}

export default function Produits({ produits, fournisseurs }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(produitsDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  const ajoutForm = useForm({
    reference: "",
    designation: "",
    gamme: "",
    marque: "",
    unite: "",
    prix_achat: "",
    prix_vente: "",
    supplier_id: "",
  });

  const soumettreAjout = (e) => {
    e.preventDefault();
    ajoutForm.post(route("produits.store"), {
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
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-3">{t.newProduct}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <ChampsProduit form={ajoutForm} fournisseurs={fournisseurs} />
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
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.catalog}</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">{t.reference}</th>
                    <th className="pb-2 font-medium">{t.designation}</th>
                    <th className="pb-2 font-medium">{t.rangeBrand}</th>
                    <th className="pb-2 font-medium text-end">{t.buyPrice}</th>
                    <th className="pb-2 font-medium text-end">{t.sellPrice}</th>
                    <th className="pb-2 font-medium">{c.supplier}</th>
                    <th className="pb-2 font-medium text-end">{c.status}</th>
                    <th className="pb-2 font-medium text-end">{c.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {produits.map((p) => (
                    <ProduitRow key={p.id} produit={p} fournisseurs={fournisseurs} />
                  ))}
                  {produits.length === 0 && (
                    <tr>
                      <td colSpan={8} className="py-10 text-center text-slate-400 dark:text-slate-500">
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

function ProduitRow({ produit, fournisseurs }) {
  const [modifierOuvert, setModifierOuvert] = useState(false);
  const t = useT(produitsDict);
  const c = useT(commonDict);
  const { locale } = useLanguage();

  const editForm = useForm({
    reference: produit.reference,
    designation: produit.designation,
    gamme: produit.gamme,
    marque: produit.marque,
    unite: produit.unite,
    prix_achat: produit.prixAchat,
    prix_vente: produit.prixVente,
    supplier_id: produit.supplierId || "",
    actif: produit.actif,
    perissable: produit.perissable,
    duree_vie_jours: produit.dureeVieJours || "",
  });

  const deleteForm = useForm({});

  const soumettreModifier = (e) => {
    e.preventDefault();
    editForm.put(route("produits.update", produit.id), {
      preserveScroll: true,
      onSuccess: () => setModifierOuvert(false),
    });
  };

  const supprimer = (e) => {
    e.preventDefault();
    if (window.confirm(c.confirmDelete(t.kind, produit.designation))) {
      deleteForm.delete(route("produits.destroy", produit.id), { preserveScroll: true });
    }
  };

  if (modifierOuvert) {
    return (
      <tr className="border-t border-slate-100 dark:border-white/5">
        <td colSpan={8} className="py-3">
          <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
            <ChampsProduit form={editForm} fournisseurs={fournisseurs} />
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
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{produit.reference}</td>
      <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{produit.designation}</td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">
        {produit.gamme} · {produit.marque}
      </td>
      <td className="py-2.5 text-end text-slate-700 dark:text-slate-200 whitespace-nowrap">
        {produit.prixAchat.toLocaleString(locale)} €
      </td>
      <td className="py-2.5 text-end text-slate-700 dark:text-slate-200 whitespace-nowrap">
        {produit.prixVente.toLocaleString(locale)} €
      </td>
      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{produit.supplierNom || "—"}</td>
      <td className="py-2.5 text-end">
        <span
          className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${
            produit.actif
              ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
              : "bg-slate-200 text-slate-600 dark:bg-white/10 dark:text-slate-300"
          }`}
        >
          {produit.actif ? t.active : t.inactive}
        </span>
      </td>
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
