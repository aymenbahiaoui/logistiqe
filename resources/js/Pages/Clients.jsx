import { useState } from "react";
import AppLayout from "../components/layout/AppLayout";
import { Table, Th, Td } from "../components/ui/table/Table";
import { IconButton, labelProps } from "../components/ui/Button";
import PageHeader from "../components/ui/PageHeader";
import { useForm } from "@inertiajs/react";
import { Plus, Pencil, Trash2 } from "lucide-react";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useT } from "../i18n/LanguageContext";
import { commonDict } from "../i18n/pages/common";
import { clientsDict } from "../i18n/pages/stock";

/**
 * "Clients" page — /clients (App\Http\Controllers\CustomerController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/Stock.jsx / AlertsJournal.jsx — the established
 * pattern for every standalone Inertia page in this design system.
 *
 * No existing mock screen covers this entity (see
 * docs/frontend-inventory.md — Produits/Clients were never mocked). Per the
 * CustomerController docblock, the card/table below copies the classes of
 * resources/js/components/logistics-dashboard/pages/SuppliersPage.jsx
 * (closest sibling: a plain card with a title + directory table), and
 * add/edit/delete follow the exact inline-`useForm` convention established
 * by resources/js/Pages/AlertsJournal.jsx / Produits.jsx / Fournisseurs.jsx
 * (toggle-open form, per-field small red error text, the shared
 * `rounded-full bg-brand-600 ...` submit-button family, plain
 * `window.confirm(...)` delete guard).
 *
 * No key in SidebarNav's nav list (see resources/js/data/dashboardData.js)
 * corresponds to "clients", so `active` is left unmatched here (no item
 * highlights) rather than mislabeling this page under an unrelated section —
 * same fallback already used for other entities without a dedicated nav key.
 */
const inputClass =
  "h-8 rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

const primaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:pointer-events-none disabled:opacity-50";

const secondaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:pointer-events-none disabled:opacity-50";

function ChampsClient({ form }) {
  const t = useT(clientsDict);
  const c = useT(commonDict);

  return (
    <>
      <div>
        <input
          value={form.data.nom}
          onChange={(e) => form.setData("nom", e.target.value)}
          placeholder={c.name}
          className={`${inputClass} w-48`}
        />
        {form.errors.nom && <p className="text-label text-danger mt-1">{form.errors.nom}</p>}
      </div>
      <div>
        <input
          value={form.data.ville}
          onChange={(e) => form.setData("ville", e.target.value)}
          placeholder={c.city}
          className={`${inputClass} w-32`}
        />
        {form.errors.ville && <p className="text-label text-danger mt-1">{form.errors.ville}</p>}
      </div>
      <div>
        <input
          value={form.data.zone}
          onChange={(e) => form.setData("zone", e.target.value)}
          placeholder={c.zone}
          className={`${inputClass} w-32`}
        />
        {form.errors.zone && <p className="text-label text-danger mt-1">{form.errors.zone}</p>}
      </div>
      <div>
        <input
          value={form.data.adresse}
          onChange={(e) => form.setData("adresse", e.target.value)}
          placeholder={c.address}
          className={`${inputClass} w-48`}
        />
        {form.errors.adresse && <p className="text-label text-danger mt-1">{form.errors.adresse}</p>}
      </div>
      <div>
        <input
          type="number"
          step="0.0000001"
          value={form.data.latitude}
          onChange={(e) => form.setData("latitude", e.target.value)}
          placeholder={t.latitude}
          className={`${inputClass} w-28`}
        />
        {form.errors.latitude && <p className="text-label text-danger mt-1">{form.errors.latitude}</p>}
      </div>
      <div>
        <input
          type="number"
          step="0.0000001"
          value={form.data.longitude}
          onChange={(e) => form.setData("longitude", e.target.value)}
          placeholder={t.longitude}
          className={`${inputClass} w-28`}
        />
        {form.errors.longitude && <p className="text-label text-danger mt-1">{form.errors.longitude}</p>}
      </div>
    </>
  );
}

export default function Clients({ clients }) {
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(clientsDict);
  const c = useT(commonDict);

  const ajoutForm = useForm({
    nom: "",
    ville: "",
    zone: "",
    adresse: "",
    latitude: "",
    longitude: "",
  });

  const soumettreAjout = (e) => {
    e.preventDefault();
    ajoutForm.post(route("clients.store"), {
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
              <h2 className="text-heading font-semibold text-fg mb-3">{t.newClient}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <ChampsClient form={ajoutForm} />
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
                    <Th>{c.customer}</Th>
                    <Th>{c.city}</Th>
                    <Th>{c.zone}</Th>
                    <Th>{c.address}</Th>
                    <Th align="end">{c.actions}</Th>
                  </tr>
                </thead>
                <tbody>
                  {clients.map((cl) => (
                    <ClientRow key={cl.id} client={cl} />
                  ))}
                  {clients.length === 0 && (
                    <tr>
                      <Td colSpan={5} className="py-10 text-center text-fg-muted">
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

function ClientRow({ client }) {
  const [modifierOuvert, setModifierOuvert] = useState(false);
  const t = useT(clientsDict);
  const c = useT(commonDict);

  const editForm = useForm({
    nom: client.nom,
    ville: client.ville,
    zone: client.zone,
    adresse: client.adresse || "",
    latitude: client.latitude ?? "",
    longitude: client.longitude ?? "",
  });

  const deleteForm = useForm({});

  const soumettreModifier = (e) => {
    e.preventDefault();
    editForm.put(route("clients.update", client.id), {
      preserveScroll: true,
      onSuccess: () => setModifierOuvert(false),
    });
  };

  const supprimer = (e) => {
    e.preventDefault();
    if (window.confirm(c.confirmDelete(t.kind, client.nom))) {
      deleteForm.delete(route("clients.destroy", client.id), { preserveScroll: true });
    }
  };

  if (modifierOuvert) {
    return (
      <tr className="">
        <Td colSpan={5} className="py-3">
          <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
            <ChampsClient form={editForm} />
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
      <Td className="text-fg-secondary whitespace-nowrap">{client.nom}</Td>
      <Td className="text-fg-muted whitespace-nowrap">{client.ville}</Td>
      <Td className="text-fg-muted whitespace-nowrap">{client.zone}</Td>
      <Td className="text-fg-muted whitespace-nowrap">{client.adresse || "—"}</Td>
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
