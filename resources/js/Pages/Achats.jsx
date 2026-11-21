import { useState } from "react";
import { useForm, Deferred } from "@inertiajs/react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { X } from "lucide-react";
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
const statusStyles = {
  brouillon: "bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300",
  envoyee: "bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300",
  confirmee: "bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300",
  partiellement_recue: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  recue: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  annulee: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
};

const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

const primaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60";

const secondaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors";

export default function Achats({ purchasingStats, purchaseOrders, purchaseOrderStatusLabels, evolutionPrix }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const t = useT(achatsDict);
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

          <div>
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.title}</h1>
            <p className="text-sm text-slate-500 dark:text-slate-400">{t.subtitle}</p>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {purchasingStats.map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.orders}</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">{t.orderNo}</th>
                    <th className="pb-2 font-medium">{t.supplier}</th>
                    <th className="pb-2 font-medium text-end">{t.amount}</th>
                    <th className="pb-2 font-medium text-end">{t.status}</th>
                    <th className="pb-2 font-medium text-end">{t.date}</th>
                    <th className="pb-2 font-medium text-end">{t.actions}</th>
                  </tr>
                </thead>
                <tbody>
                  {purchaseOrders.map((po) => (
                    <PurchaseOrderRow key={po.id} po={po} purchaseOrderStatusLabels={purchaseOrderStatusLabels} />
                  ))}
                  {purchaseOrders.length === 0 && (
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

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.priceTrend}</h2>
            <Deferred
              data="evolutionPrix"
              fallback={<div className="h-16 animate-pulse rounded-lg bg-slate-100 dark:bg-white/5" />}
            >
              <EvolutionPrixListe produits={evolutionPrix ?? []} />
            </Deferred>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}

function EvolutionPrixListe({ produits }) {
  const t = useT(achatsDict);

  if (produits.length === 0) {
    return <p className="text-sm text-slate-400 dark:text-slate-500">{t.noIncrease}</p>;
  }

  return (
    <ul className="divide-y divide-slate-100 dark:divide-white/10">
      {produits.map((p) => (
        <li key={p.productId} className="py-2.5 flex items-center justify-between gap-3">
          <span className="text-sm text-slate-700 dark:text-slate-200">{p.productNom}</span>
          <span className="text-sm font-semibold text-amber-600 dark:text-amber-400 whitespace-nowrap">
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
      <tr className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100">
        <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{po.po}</td>
        <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{po.supplier}</td>
        <td className="py-2.5 text-end font-medium text-slate-900 dark:text-white whitespace-nowrap">
          {tr(d, po.amount)}
          {po.pourcentageMinimum !== null && (
            <div className="text-[11px] font-normal text-slate-400 dark:text-slate-500">
              {t.pctMin(po.pourcentageMinimum)}
            </div>
          )}
          {po.minimumAtteint === false && (
            <div className="text-[11px] font-normal text-amber-600 dark:text-amber-400">
              {po.montantManquantDh && t.missing(tr(d, po.montantManquantDh))}
              {po.montantManquantDh && po.quantiteManquante ? " · " : ""}
              {po.quantiteManquante && t.missingUnits(po.quantiteManquante)}
            </div>
          )}
        </td>
        <td className="py-2.5 text-end">
          <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${statusStyles[po.status]}`}>
            {tr(d, purchaseOrderStatusLabels[po.status])}
          </span>
        </td>
        <td className="py-2.5 text-end text-slate-400 dark:text-slate-500 whitespace-nowrap">{po.date}</td>
        <td className="py-2.5 text-end">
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
              <span className="text-slate-400 dark:text-slate-500">—</span>
            )}
          </div>
        </td>
      </tr>
      {receptionOuverte && (
        <tr className="border-t border-slate-100 dark:border-white/5">
          <td colSpan={6} className="py-3">
            <ReceptionForm po={po} onDone={() => setReceptionOuverte(false)} />
          </td>
        </tr>
      )}
      {prixOuvert && (
        <tr className="border-t border-slate-100 dark:border-white/5">
          <td colSpan={6} className="py-3">
            <PrixForm po={po} onDone={() => setPrixOuvert(false)} />
          </td>
        </tr>
      )}
      {po.minimumAtteint === false && po.produitsSuggeres.length > 0 && (
        <tr className="border-t border-slate-100 dark:border-white/5">
          <td colSpan={6} className="pb-2 text-[11px] text-slate-400 dark:text-slate-500">
            {t.suggested}{" "}
            {po.produitsSuggeres.map((p) => p.designation).join(", ")}
          </td>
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
    <form onSubmit={soumettre} className="space-y-3 rounded-xl border border-slate-200 dark:border-white/10 p-3">
      <div className="space-y-2">
        {po.lines.map((l, i) => (
          <div key={l.id} className="flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 dark:border-white/10 p-2">
            <span className="text-xs text-slate-600 dark:text-slate-300 min-w-[140px]">{l.product}</span>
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
    <form onSubmit={soumettre} className="space-y-3 rounded-xl border border-slate-200 dark:border-white/10 p-3">
      <div>
        <label className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">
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
          <div key={l.id} className="flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 dark:border-white/10 p-2">
            <span className="text-xs text-slate-600 dark:text-slate-300 min-w-[140px]">{l.product}</span>
            <span className="text-[11px] text-slate-400 dark:text-slate-500">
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
            <label className="flex items-center gap-1 text-xs text-slate-600 dark:text-slate-300">
              <input
                type="checkbox"
                checked={form.data.lignes[i].incident}
                onChange={(e) => setLigne(i, "incident", e.target.checked)}
                className="h-3.5 w-3.5 rounded border-slate-300 accent-brand-600 dark:border-white/20"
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
