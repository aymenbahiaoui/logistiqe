import { useState } from "react";
import AppLayout from "../components/layout/AppLayout";
import { Table, Th, Td } from "../components/ui/table/Table";
import { chipClass } from "../components/ui/status";
import { IconButton, labelProps } from "../components/ui/Button";
import PageHeader from "../components/ui/PageHeader";
import { useForm, Link } from "@inertiajs/react";
import { Plus, Pencil, Trash2 } from "lucide-react";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useT } from "../i18n/LanguageContext";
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
  "h-8 rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

const primaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:pointer-events-none disabled:opacity-50";

const secondaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:pointer-events-none disabled:opacity-50";

export default function Fournisseurs({ fournisseurs }) {
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(fournisseursDict);
  const c = useT(commonDict);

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
              <h2 className="text-heading font-semibold text-fg mb-3">{t.newSupplier}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <div>
                  <input
                    value={ajoutForm.data.nom}
                    onChange={(e) => ajoutForm.setData("nom", e.target.value)}
                    placeholder={c.name}
                    className={inputClass}
                  />
                  {ajoutForm.errors.nom && <p className="text-label text-danger mt-1">{ajoutForm.errors.nom}</p>}
                </div>
                <div>
                  <input
                    value={ajoutForm.data.contact}
                    onChange={(e) => ajoutForm.setData("contact", e.target.value)}
                    placeholder={t.contact}
                    className={inputClass}
                  />
                  {ajoutForm.errors.contact && <p className="text-label text-danger mt-1">{ajoutForm.errors.contact}</p>}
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
                    <p className="text-label text-danger mt-1">{ajoutForm.errors.delai_annonce_jours}</p>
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
                    <p className="text-label text-danger mt-1">{ajoutForm.errors.conditions_paiement}</p>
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
                    <p className="text-label text-danger mt-1">{ajoutForm.errors.montant_minimum_commande}</p>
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
                    <p className="text-label text-danger mt-1">{ajoutForm.errors.quantite_minimum_commande}</p>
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
                    <p className="text-label text-danger mt-1">{ajoutForm.errors.franco_de_port_dh}</p>
                  )}
                </div>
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
            <h2 className="text-heading font-semibold text-fg mb-4">{t.directory}</h2>
            <div className="overflow-x-auto">
              <Table inset>
                <thead>
                  <tr>
                    <Th>{c.supplier}</Th>
                    <Th>{t.contact}</Th>
                    <Th align="end">{t.leadTime}</Th>
                    <Th>{t.payment}</Th>
                    <Th align="end">{c.status}</Th>
                    <Th align="end">{c.actions}</Th>
                  </tr>
                </thead>
                <tbody>
                  {fournisseurs.map((f) => (
                    <FournisseurRow key={f.id} fournisseur={f} />
                  ))}
                  {fournisseurs.length === 0 && (
                    <tr>
                      <Td colSpan={6} className="py-10 text-center text-fg-muted">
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
      <tr className="">
        <Td colSpan={6} className="py-3">
          <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
            <div>
              <input
                value={editForm.data.nom}
                onChange={(e) => editForm.setData("nom", e.target.value)}
                placeholder={c.name}
                className={inputClass}
              />
              {editForm.errors.nom && <p className="text-label text-danger mt-1">{editForm.errors.nom}</p>}
            </div>
            <div>
              <input
                value={editForm.data.contact}
                onChange={(e) => editForm.setData("contact", e.target.value)}
                placeholder={t.contact}
                className={inputClass}
              />
              {editForm.errors.contact && <p className="text-label text-danger mt-1">{editForm.errors.contact}</p>}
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
                <p className="text-label text-danger mt-1">{editForm.errors.delai_annonce_jours}</p>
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
                <p className="text-label text-danger mt-1">{editForm.errors.conditions_paiement}</p>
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
                <p className="text-label text-danger mt-1">{editForm.errors.montant_minimum_commande}</p>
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
                <p className="text-label text-danger mt-1">{editForm.errors.quantite_minimum_commande}</p>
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
                <p className="text-label text-danger mt-1">{editForm.errors.franco_de_port_dh}</p>
              )}
            </div>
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
      <Td className="text-fg-secondary whitespace-nowrap">{fournisseur.nom}</Td>
      <Td className="text-fg-muted whitespace-nowrap">{fournisseur.contact || "—"}</Td>
      <Td className="text-end text-fg-muted whitespace-nowrap">
        {fournisseur.delaiAnnonceJours} {t.days}
      </Td>
      <Td className="text-fg-muted whitespace-nowrap">
        {fournisseur.conditionsPaiement || "—"}
      </Td>
      <Td className="text-end">
        <span
          className={chipClass(fournisseur.actif ? "success" : "neutral")}
        >
          {fournisseur.actif ? t.active : t.inactive}
        </span>
      </Td>
      <Td className="text-end">
        <div className="flex justify-end gap-2">
          <Link href={route("fournisseurs.show", fournisseur.id)} className={secondaryButtonClass}>
            {t.view}
          </Link>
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
