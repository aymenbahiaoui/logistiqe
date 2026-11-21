import { useState } from "react";
import AppLayout from "../components/layout/AppLayout";
import { toneClasses } from "../components/ui/status";
import { Table, Th, Td } from "../components/ui/table/Table";
import { Pencil, Trash2 } from "lucide-react";
import { IconButton, labelProps } from "../components/ui/Button";
import PageHeader from "../components/ui/PageHeader";
import { useForm } from "@inertiajs/react";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";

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
  "h-8 rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

const primaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:pointer-events-none disabled:opacity-50";

const secondaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:pointer-events-none disabled:opacity-50";

// Achievement-rate thresholds stay here; the colours come from the shared vocabulary.
function tauxBadgeClass(taux) {
  const tone = taux === null ? "neutral" : taux < 80 ? "danger" : taux < 100 ? "warning" : "success";
  return `border ${toneClasses(tone).chip}`;
}

export default function Objectifs({ objectifsStats, objectifs, scopes, gammes, marques, produits }) {
  const [formulaireOuvert, setFormulaireOuvert] = useState(false);
  const t = useT(objectifsDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  return (
    <AppLayout>
          <FlashBanner />

          <div className="flex items-start justify-between gap-4">
            <PageHeader title={t.title} description={t.subtitle} />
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

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.monthTitle}</h2>
            <div className="overflow-x-auto">
              <Table inset>
                <thead>
                  <tr>
                    <Th>{t.scope}</Th>
                    <Th>{t.reference}</Th>
                    <Th align="end">{t.target}</Th>
                    <Th align="end">{t.achieved}</Th>
                    <Th align="end">{t.rate}</Th>
                    <Th align="end">{c.actions}</Th>
                  </tr>
                </thead>
                <tbody>
                  {objectifs.map((o) => (
                    <ObjectifRow key={o.id} objectif={o} />
                  ))}
                  {objectifs.length === 0 && (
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
      <tr className="hover:bg-hover transition-colors duration-150">
        <Td className="text-fg-secondary whitespace-nowrap">{tr(d, objectif.porteeLabel)}</Td>
        <Td className="text-fg-muted whitespace-nowrap">{objectif.porteeReference}</Td>
        <Td className="text-end text-fg whitespace-nowrap">
          {objectif.montantCibleDh ? tr(d, objectif.montantCibleDh) : "—"}
          {objectif.quantiteCible !== null && (
            <div className="text-label font-normal text-fg-muted">
              {objectif.quantiteCible.toLocaleString(locale)} {t.units}
            </div>
          )}
        </Td>
        <Td className="text-end text-fg-muted whitespace-nowrap">{tr(d, objectif.montantRealiseDh)}</Td>
        <Td className="text-end">
          <span className={`inline-flex rounded-sm px-3 py-1 text-meta font-medium whitespace-nowrap ${tauxBadgeClass(objectif.tauxAtteintePourcentage)}`}>
            {objectif.tauxAtteintePourcentage !== null ? `${objectif.tauxAtteintePourcentage}%` : t.na}
          </span>
        </Td>
        <Td className="text-end">
          <div className="flex justify-end flex-wrap gap-2">
            <IconButton size="sm" variant="ghost" onClick={() => setEditionOuverte((o) => !o)} {...labelProps(c.edit)}>
            <Pencil className="h-4 w-4" />
          </IconButton>
            <IconButton size="sm" variant="ghost" onClick={supprimer} disabled={destroyForm.processing} {...labelProps(c.delete)} className="hover:text-danger">
            <Trash2 className="h-4 w-4" />
          </IconButton>
          </div>
        </Td>
      </tr>
      {editionOuverte && (
        <tr className="">
          <Td colSpan={6} className="py-3">
            <EditionObjectifForm objectif={objectif} onDone={() => setEditionOuverte(false)} />
          </Td>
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
    <form onSubmit={soumettre} className="flex flex-wrap items-end gap-2 rounded-md border border-line p-3">
      <div>
        <label className="label-caps text-fg-muted">{t.targetQty}</label>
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
        <label className="label-caps text-fg-muted">{t.targetAmount}</label>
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
        <p className="w-full text-meta text-danger">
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
    <form onSubmit={soumettre} className="rounded-md border border-line bg-surface p-4 space-y-3">
      <h2 className="text-heading font-semibold text-fg">{t.newTarget}</h2>
      <div className="flex flex-wrap items-end gap-2">
        <div>
          <label className="label-caps text-fg-muted">{t.month}</label>
          <input
            type="month"
            value={form.data.periode.slice(0, 7)}
            onChange={(e) => form.setData("periode", e.target.value + "-01")}
            className={`${inputClass} block mt-1`}
          />
        </div>
        <div>
          <label className="label-caps text-fg-muted">{t.scope}</label>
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
            <label className="label-caps text-fg-muted">{c.product}</label>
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
            <label className="label-caps text-fg-muted">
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
          <label className="label-caps text-fg-muted">{t.targetQty}</label>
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
          <label className="label-caps text-fg-muted">{t.targetAmount}</label>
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
        <p className="text-meta text-danger">{Object.values(form.errors)[0]}</p>
      )}
    </form>
  );
}
