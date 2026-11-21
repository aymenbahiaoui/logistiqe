import { useState } from "react";
import AppLayout from "../components/layout/AppLayout";
import { Table, Th, Td } from "../components/ui/table/Table";
import { IconButton, labelProps } from "../components/ui/Button";
import PageHeader from "../components/ui/PageHeader";
import { useForm } from "@inertiajs/react";
import { Plus, Pencil, Trash2 } from "lucide-react";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useLanguage, useT } from "../i18n/LanguageContext";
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
  "h-8 rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

const primaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:pointer-events-none disabled:opacity-50";

const secondaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:pointer-events-none disabled:opacity-50";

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
        {form.errors.nom && <p className="text-label text-danger mt-1">{form.errors.nom}</p>}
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
        {form.errors.capacite && <p className="text-label text-danger mt-1">{form.errors.capacite}</p>}
      </div>
      <div>
        <input
          value={form.data.type}
          onChange={(e) => form.setData("type", e.target.value)}
          placeholder={t.type}
          className={`${inputClass} w-32`}
        />
        {form.errors.type && <p className="text-label text-danger mt-1">{form.errors.type}</p>}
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
        {form.errors.cout_par_km_dh && <p className="text-label text-danger mt-1">{form.errors.cout_par_km_dh}</p>}
      </div>
    </>
  );
}

export default function Vehicules({ vehicules }) {
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(vehiculesDict);
  const c = useT(commonDict);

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
              <h2 className="text-heading font-semibold text-fg mb-3">{t.newVehicle}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <ChampsVehicule form={ajoutForm} />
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
            <h2 className="text-heading font-semibold text-fg mb-4">{t.fleet}</h2>
            <div className="overflow-x-auto">
              <Table inset>
                <thead>
                  <tr>
                    <Th>{t.vehicle}</Th>
                    <Th align="end">{t.capacity}</Th>
                    <Th>{t.type}</Th>
                    <Th align="end">{c.actions}</Th>
                  </tr>
                </thead>
                <tbody>
                  {vehicules.map((v) => (
                    <VehiculeRow key={v.id} vehicule={v} />
                  ))}
                  {vehicules.length === 0 && (
                    <tr>
                      <Td colSpan={4} className="py-10 text-center text-fg-muted">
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
      <tr className="">
        <Td colSpan={4} className="py-3">
          <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
            <ChampsVehicule form={editForm} />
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
      <Td className="text-fg-secondary font-medium whitespace-nowrap">{vehicule.nom}</Td>
      <Td className="text-end text-fg-muted whitespace-nowrap">
        {vehicule.capacite.toLocaleString(locale)}
      </Td>
      <Td className="text-fg-muted whitespace-nowrap">{vehicule.type}</Td>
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
