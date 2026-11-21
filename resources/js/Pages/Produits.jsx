import { useState } from "react";
import AppLayout from "../components/layout/AppLayout";
import { chipClass } from "../components/ui/status";
import { IconButton, labelProps } from "../components/ui/Button";
import { Table, Th, Td } from "../components/ui/table/Table";
import PageHeader from "../components/ui/PageHeader";
import { useForm } from "@inertiajs/react";
import { Plus, Pencil, Trash2 } from "lucide-react";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useLanguage, useT } from "../i18n/LanguageContext";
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
  "h-8 rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

const primaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:pointer-events-none disabled:opacity-50";

const secondaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:pointer-events-none disabled:opacity-50";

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
        {form.errors.reference && <p className="text-label text-danger mt-1">{form.errors.reference}</p>}
      </div>
      <div>
        <input
          value={form.data.designation}
          onChange={(e) => form.setData("designation", e.target.value)}
          placeholder={t.designation}
          className={`${inputClass} w-48`}
        />
        {form.errors.designation && <p className="text-label text-danger mt-1">{form.errors.designation}</p>}
      </div>
      <div>
        <input
          value={form.data.gamme}
          onChange={(e) => form.setData("gamme", e.target.value)}
          placeholder={t.range}
          className={`${inputClass} w-32`}
        />
        {form.errors.gamme && <p className="text-label text-danger mt-1">{form.errors.gamme}</p>}
      </div>
      <div>
        <input
          value={form.data.marque}
          onChange={(e) => form.setData("marque", e.target.value)}
          placeholder={t.brand}
          className={`${inputClass} w-32`}
        />
        {form.errors.marque && <p className="text-label text-danger mt-1">{form.errors.marque}</p>}
      </div>
      <div>
        <input
          value={form.data.unite}
          onChange={(e) => form.setData("unite", e.target.value)}
          placeholder={t.unit}
          className={`${inputClass} w-24`}
        />
        {form.errors.unite && <p className="text-label text-danger mt-1">{form.errors.unite}</p>}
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
        {form.errors.prix_achat && <p className="text-label text-danger mt-1">{form.errors.prix_achat}</p>}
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
        {form.errors.prix_vente && <p className="text-label text-danger mt-1">{form.errors.prix_vente}</p>}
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
        {form.errors.supplier_id && <p className="text-label text-danger mt-1">{form.errors.supplier_id}</p>}
      </div>
    </>
  );
}

export default function Produits({ produits, fournisseurs }) {
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(produitsDict);
  const c = useT(commonDict);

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
    <AppLayout>
          <FlashBanner />

          <div className="flex flex-wrap items-start justify-between gap-3">
            <PageHeader title={t.title} description={t.subtitle} />
            <button
              onClick={() => setAjoutOuvert((o) => !o)}
              className="inline-flex items-center justify-center gap-2 rounded-sm bg-accent hover:bg-accent-hover px-4 py-2 text-meta font-semibold text-accent-fg transition-colors disabled:opacity-60 shrink-0"
            >
              <Plus className="h-3.5 w-3.5" />
              {t.add}
            </button>
          </div>

          {ajoutOuvert && (
            <div className="rounded-md border border-line bg-surface p-4">
              <h2 className="text-heading font-semibold text-fg mb-3">{t.newProduct}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <ChampsProduit form={ajoutForm} fournisseurs={fournisseurs} />
                <div className="flex gap-2 pt-1">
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

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.catalog}</h2>
            <div className="overflow-x-auto">
              <Table inset>
                <thead>
                  <tr>
                    <Th>{t.reference}</Th>
                    <Th>{t.designation}</Th>
                    <Th>{t.rangeBrand}</Th>
                    <Th align="end">{t.buyPrice}</Th>
                    <Th align="end">{t.sellPrice}</Th>
                    <Th>{c.supplier}</Th>
                    <Th align="end">{c.status}</Th>
                    <Th align="end">{c.actions}</Th>
                  </tr>
                </thead>
                <tbody>
                  {produits.map((p) => (
                    <ProduitRow key={p.id} produit={p} fournisseurs={fournisseurs} />
                  ))}
                  {produits.length === 0 && (
                    <tr>
                      <Td colSpan={8} className="py-10 text-center text-fg-muted">
                        {t.empty}
                      </Td>
                    </tr>
                  )}
                </tbody>
              </Table>
            </div>
          </div>
        </AppLayout>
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
      <tr className="">
        <Td colSpan={8} className="py-3">
          <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
            <ChampsProduit form={editForm} fournisseurs={fournisseurs} />
            <label className="flex items-center gap-2 text-meta text-fg-secondary pt-2">
              <input
                type="checkbox"
                checked={editForm.data.actif}
                onChange={(e) => editForm.setData("actif", e.target.checked)}
                className="h-3.5 w-3.5 rounded-sm border-line-strong text-accent"
              />
              {t.active}
            </label>
            <div className="flex gap-2 pt-1">
              <button type="submit" disabled={editForm.processing} className={primaryButtonClass}>
                {c.save}
              </button>
              <button type="button" onClick={() => setModifierOuvert(false)} className={secondaryButtonClass}>
                {c.cancel}
              </button>
            </div>
          </form>
        </Td>
      </tr>
    );
  }

  return (
    <tr className="hover:bg-hover transition-colors duration-150">
      <Td className="text-fg-muted whitespace-nowrap">{produit.reference}</Td>
      <Td className="text-fg-secondary whitespace-nowrap">{produit.designation}</Td>
      <Td className="text-fg-muted whitespace-nowrap">
        {produit.gamme} · {produit.marque}
      </Td>
      <Td className="text-end text-fg-secondary whitespace-nowrap">
        {produit.prixAchat.toLocaleString(locale)} €
      </Td>
      <Td className="text-end text-fg-secondary whitespace-nowrap">
        {produit.prixVente.toLocaleString(locale)} €
      </Td>
      <Td className="text-fg-muted whitespace-nowrap">{produit.supplierNom || "—"}</Td>
      <Td className="text-end">
        <span
          className={chipClass(produit.actif ? "success" : "neutral")}
        >
          {produit.actif ? t.active : t.inactive}
        </span>
      </Td>
      <Td className="text-end">
        <div className="flex justify-end gap-2">
          <IconButton size="sm" variant="ghost" onClick={() => setModifierOuvert(true)} {...labelProps(c.edit)}>
            <Pencil className="h-4 w-4" />
          </IconButton>
          <IconButton size="sm" variant="ghost" onClick={supprimer} disabled={deleteForm.processing} {...labelProps(c.delete)} className="hover:text-danger">
            <Trash2 className="h-4 w-4" />
          </IconButton>
        </div>
      </Td>
    </tr>
  );
}
