import { useState } from "react";
import AppLayout from "../components/layout/AppLayout";
import { Table, Th, Td } from "../components/ui/table/Table";
import PageHeader from "../components/ui/PageHeader";
import { chipClass, iconClass, toneClasses, toneFor, toneForColor } from "../components/ui/status";
import { useForm, Deferred } from "@inertiajs/react";
import KpiCard, { KpiRow } from "../components/logistics-dashboard/KpiCard";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";

import { useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { achatsDict } from "../i18n/pages/achats";

/**
 * "Achats" page — /achats (App\Http\Controllers\AchatController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/Forecast.jsx, which itself copied it from
 * LogisticsDashboard.jsx — the established pattern for every standalone
 * Inertia page in this design system. SidebarNav no longer takes `active`/
 * `onSelect` props: it now performs real routed navigation on its own (see
 * SidebarNav.jsx), deriving the highlighted item from the current URL.
 *
 * KPI grid + table below are copied from
 * resources/js/components/logistics-dashboard/pages/PurchasingPage.jsx
 * unchanged in JSX/classes, with its two hardcoded data imports
 * (purchasingStats, purchaseOrders/purchaseOrderStatusLabels) replaced by
 * real Inertia props from the `PurchaseOrder`/`PurchaseOrderLine` models.
 * `statusStyles` below extends the mock's 4-color mapping to the real
 * `PurchaseOrderStatus` enum's 6 values (brouillon/envoyee/confirmee/
 * partiellement_recue/recue/annulee), reusing the same color families
 * already established across this design system (slate/blue/violet/amber/
 * emerald/red — see Stock.jsx's statusStyles for the same "extend, don't
 * invent" precedent).
 *
 * ## Lifecycle actions — new "Actions" column, buttons + inline reception form
 *
 * A later task added real create/edit-of-state actions (envoyer/confirmer/
 * recevoir/annuler) on top of what was previously a read-only screen. Per
 * CLAUDE.md's design freeze, no existing JSX/classes/labels are altered —
 * the new "Actions" column and the toggle-open reception form below a row
 * are ADDITIONS, built by copying the exact button-family classes already
 * established elsewhere in this design system (`primaryButtonClass`/
 * `secondaryButtonClass`/`inputClass`, copied verbatim from
 * Fournisseurs.jsx) — the same precedent already set when Stock.jsx grew an
 * "Accepter" button and a filter bar beyond its own original mock, and when
 * Fournisseurs.jsx grew its inline add/edit forms beyond SuppliersPage.jsx's
 * read-only directory. `FlashBanner` is added for the same reason
 * Fournisseurs.jsx added it: this page now has mutations whose outcome needs
 * a visible confirmation.
 */

const inputClass =
  "h-8 rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

const primaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:pointer-events-none disabled:opacity-50";

const secondaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:pointer-events-none disabled:opacity-50";

export default function Achats({ purchasingStats, purchaseOrders, purchaseOrderStatusLabels, evolutionPrix }) {
  const t = useT(achatsDict);
  const d = useT(dashboardDict);

  return (
    <AppLayout>
          <FlashBanner />

          <PageHeader title={t.title} description={t.subtitle} />

          <KpiRow count={purchasingStats.length}>
            {purchasingStats.map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </KpiRow>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.orders}</h2>
            <div className="overflow-x-auto">
              <Table inset>
                <thead>
                  <tr>
                    <Th>{t.orderNo}</Th>
                    <Th>{t.supplier}</Th>
                    <Th align="end">{t.amount}</Th>
                    <Th align="end">{t.status}</Th>
                    <Th align="end">{t.date}</Th>
                    <Th align="end">{t.actions}</Th>
                  </tr>
                </thead>
                <tbody>
                  {purchaseOrders.map((po) => (
                    <PurchaseOrderRow key={po.id} po={po} purchaseOrderStatusLabels={purchaseOrderStatusLabels} />
                  ))}
                  {purchaseOrders.length === 0 && (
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

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.priceTrend}</h2>
            <Deferred
              data="evolutionPrix"
              fallback={<div className="h-16 animate-pulse rounded-sm bg-hover" />}
            >
              <EvolutionPrixListe produits={evolutionPrix ?? []} />
            </Deferred>
          </div>
        </AppLayout>
  );
}

function EvolutionPrixListe({ produits }) {
  const t = useT(achatsDict);

  if (produits.length === 0) {
    return <p className="text-body text-fg-muted">{t.noIncrease}</p>;
  }

  return (
    <ul className="divide-y divide-line-subtle">
      {produits.map((p) => (
        <li key={p.productId} className="py-3 flex items-center justify-between gap-3">
          <span className="text-body text-fg-secondary">{p.productNom}</span>
          <span className="text-body font-semibold text-warning whitespace-nowrap">
            +{p.variationPourcentage}%
          </span>
        </li>
      ))}
    </ul>
  );
}

function PurchaseOrderRow({ po, purchaseOrderStatusLabels }) {
  const [receptionOuverte, setReceptionOuverte] = useState(false);
  const [prixOuvert, setPrixOuvert] = useState(false);
  const t = useT(achatsDict);
  const d = useT(dashboardDict);

  const envoyerForm = useForm({});
  const confirmerForm = useForm({});
  const annulerForm = useForm({});

  const envoyer = (e) => {
    e.preventDefault();
    // Blocage souple : le minimum non atteint n'empêche jamais l'envoi, mais
    // ne doit pas passer inaperçu — l'utilisateur passe outre sciemment.
    if (po.minimumAtteint === false) {
      const manque = [po.montantManquantDh ? tr(d, po.montantManquantDh) : null, po.quantiteManquante ? t.unitsLabel(po.quantiteManquante) : null]
        .filter(Boolean)
        .join(" · ");
      if (!window.confirm(t.confirmMin(manque))) {
        return;
      }
    }
    envoyerForm.post(route("achats.envoyer", po.id), { preserveScroll: true });
  };

  const confirmer = (e) => {
    e.preventDefault();
    confirmerForm.post(route("achats.confirmer", po.id), { preserveScroll: true });
  };

  const annuler = (e) => {
    e.preventDefault();
    if (window.confirm(t.confirmCancel(po.po))) {
      annulerForm.post(route("achats.annuler", po.id), { preserveScroll: true });
    }
  };

  const peutAnnuler = ["brouillon", "envoyee", "confirmee"].includes(po.status);
  const peutReceptionner = ["confirmee", "partiellement_recue"].includes(po.status);

  return (
    <>
      <tr className="hover:bg-hover transition-colors duration-150">
        <Td className="text-fg-secondary whitespace-nowrap">{po.po}</Td>
        <Td className="text-fg-muted whitespace-nowrap">{po.supplier}</Td>
        <Td className="text-end font-medium text-fg whitespace-nowrap">
          <span className="num">{tr(d, po.amount)}</span>
          {po.pourcentageMinimum !== null && (
            <div className="text-label font-normal text-fg-muted">
              {t.pctMin(po.pourcentageMinimum)}
            </div>
          )}
          {po.minimumAtteint === false && (
            <div className="text-label font-normal text-warning">
              {po.montantManquantDh && t.missing(tr(d, po.montantManquantDh))}
              {po.montantManquantDh && po.quantiteManquante ? " · " : ""}
              {po.quantiteManquante && t.missingUnits(po.quantiteManquante)}
            </div>
          )}
        </Td>
        <Td className="text-end">
          <span className={chipClass(toneFor("purchaseOrder", po.status))}>
            {tr(d, purchaseOrderStatusLabels[po.status])}
          </span>
        </Td>
        <Td className="text-end text-fg-muted whitespace-nowrap">{po.date}</Td>
        <Td className="text-end">
          <div className="flex justify-end flex-wrap gap-2">
            {po.status === "brouillon" && (
              <button onClick={envoyer} disabled={envoyerForm.processing} className={primaryButtonClass}>
                {t.send}
              </button>
            )}
            {po.status === "brouillon" && (
              <button onClick={() => setPrixOuvert((o) => !o)} className={secondaryButtonClass}>
                {t.editPrice}
              </button>
            )}
            {po.status === "envoyee" && (
              <button onClick={confirmer} disabled={confirmerForm.processing} className={primaryButtonClass}>
                {t.confirm}
              </button>
            )}
            {peutReceptionner && (
              <button onClick={() => setReceptionOuverte((o) => !o)} className={secondaryButtonClass}>
                {t.receive}
              </button>
            )}
            {peutAnnuler && (
              <button onClick={annuler} disabled={annulerForm.processing} className={secondaryButtonClass}>
                {t.cancel}
              </button>
            )}
            {!peutAnnuler && !peutReceptionner && po.status !== "brouillon" && po.status !== "envoyee" && (
              <span className="text-fg-muted">—</span>
            )}
          </div>
        </Td>
      </tr>
      {receptionOuverte && (
        <tr className="">
          <Td colSpan={6} className="py-3">
            <ReceptionForm po={po} onDone={() => setReceptionOuverte(false)} />
          </Td>
        </tr>
      )}
      {prixOuvert && (
        <tr className="">
          <Td colSpan={6} className="py-3">
            <PrixForm po={po} onDone={() => setPrixOuvert(false)} />
          </Td>
        </tr>
      )}
      {po.minimumAtteint === false && po.produitsSuggeres.length > 0 && (
        <tr className="">
          <Td colSpan={6} className="pb-2 text-label text-fg-muted">
            {t.suggested}{" "}
            {po.produitsSuggeres.map((p) => p.designation).join(", ")}
          </Td>
        </tr>
      )}
    </>
  );
}

function PrixForm({ po, onDone }) {
  const t = useT(achatsDict);
  const form = useForm({
    lignes: po.lines.map((l) => ({
      purchase_order_line_id: l.id,
      prix_unitaire_commande: l.prixUnitaireCommande ?? "",
      remise_pourcentage: l.remisePourcentage ?? "",
    })),
  });

  const setLigne = (index, champ, valeur) => {
    const lignes = form.data.lignes.map((ligne, i) => (i === index ? { ...ligne, [champ]: valeur } : ligne));
    form.setData("lignes", lignes);
  };

  const soumettre = (e) => {
    e.preventDefault();
    form.post(route("achats.modifier-prix", po.id), {
      preserveScroll: true,
      onSuccess: () => onDone(),
    });
  };

  return (
    <form onSubmit={soumettre} className="space-y-3 rounded-md border border-line p-3">
      <div className="space-y-2">
        {po.lines.map((l, i) => (
          <div key={l.id} className="flex flex-wrap items-center gap-2 rounded-sm border border-line p-2">
            <span className="text-meta text-fg-secondary min-w-36">{l.product}</span>
            <input
              type="number"
              min="0"
              step="0.01"
              value={form.data.lignes[i].prix_unitaire_commande}
              onChange={(e) => setLigne(i, "prix_unitaire_commande", e.target.value)}
              className={`${inputClass} w-28`}
              placeholder={t.unitPrice}
            />
            <input
              type="number"
              min="0"
              max="100"
              step="0.01"
              value={form.data.lignes[i].remise_pourcentage}
              onChange={(e) => setLigne(i, "remise_pourcentage", e.target.value)}
              className={`${inputClass} w-24`}
              placeholder={t.discount}
            />
          </div>
        ))}
      </div>
      <div className="flex gap-2">
        <button type="submit" disabled={form.processing} className={primaryButtonClass}>
          {t.savePrice}
        </button>
        <button type="button" onClick={onDone} className={secondaryButtonClass}>
          {t.cancel}
        </button>
      </div>
    </form>
  );
}

function ReceptionForm({ po, onDone }) {
  const t = useT(achatsDict);
  const form = useForm({
    date_reception_reelle: new Date().toISOString().slice(0, 10),
    lignes: po.lines.map((l) => ({
      purchase_order_line_id: l.id,
      quantite_recue: l.quantiteRestante,
      incident: false,
      motif_incident: "",
      prix_unitaire_recu: l.prixUnitaireRecu ?? l.prixUnitaireCommande ?? "",
    })),
  });

  const setLigne = (index, champ, valeur) => {
    const lignes = form.data.lignes.map((ligne, i) => (i === index ? { ...ligne, [champ]: valeur } : ligne));
    form.setData("lignes", lignes);
  };

  const soumettre = (e) => {
    e.preventDefault();
    form.post(route("achats.recevoir", po.id), {
      preserveScroll: true,
      onSuccess: () => onDone(),
    });
  };

  return (
    <form onSubmit={soumettre} className="space-y-3 rounded-md border border-line p-3">
      <div>
        <label className="label-caps text-fg-muted">
          {t.receptionDate}
        </label>
        <input
          type="date"
          value={form.data.date_reception_reelle}
          onChange={(e) => form.setData("date_reception_reelle", e.target.value)}
          className={`${inputClass} block mt-1`}
        />
      </div>
      <div className="space-y-2">
        {po.lines.map((l, i) => (
          <div key={l.id} className="flex flex-wrap items-center gap-2 rounded-sm border border-line p-2">
            <span className="text-meta text-fg-secondary min-w-36">{l.product}</span>
            <span className="text-label text-fg-muted">
              {t.ordered(l.quantiteCommandee)} · {t.received(l.quantiteRecue)}
            </span>
            <input
              type="number"
              min="0"
              step="0.001"
              value={form.data.lignes[i].quantite_recue}
              onChange={(e) => setLigne(i, "quantite_recue", e.target.value)}
              className={`${inputClass} w-28`}
              placeholder={t.qtyReceived}
            />
            <input
              type="number"
              min="0"
              step="0.01"
              value={form.data.lignes[i].prix_unitaire_recu}
              onChange={(e) => setLigne(i, "prix_unitaire_recu", e.target.value)}
              className={`${inputClass} w-28`}
              placeholder={t.priceReceived}
            />
            <label className="flex items-center gap-1 text-meta text-fg-secondary">
              <input
                type="checkbox"
                checked={form.data.lignes[i].incident}
                onChange={(e) => setLigne(i, "incident", e.target.checked)}
                className="h-3.5 w-3.5 rounded-sm border-line-strong text-accent"
              />
              {t.incident}
            </label>
            {form.data.lignes[i].incident && (
              <input
                value={form.data.lignes[i].motif_incident}
                onChange={(e) => setLigne(i, "motif_incident", e.target.value)}
                placeholder={t.incidentReason}
                className={`${inputClass} w-56`}
              />
            )}
          </div>
        ))}
      </div>
      <div className="flex gap-2">
        <button type="submit" disabled={form.processing} className={primaryButtonClass}>
          {t.saveReception}
        </button>
        <button type="button" onClick={onDone} className={secondaryButtonClass}>
          {t.cancel}
        </button>
      </div>
    </form>
  );
}
