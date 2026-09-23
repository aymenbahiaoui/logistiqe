import { useState } from "react";
import { useForm, Deferred } from "@inertiajs/react";
import { Truck, X, ChevronUp, ChevronDown, Printer, PackageSearch } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";

/**
 * "Livraisons" page — /livraisons (App\Http\Controllers\DeliveryController).
 *
 * Shell copied verbatim from resources/js/Pages/Forecast.jsx (see that
 * file's docblock) — the established pattern for standalone Inertia pages.
 * SidebarNav no longer takes `active`/`onSelect`: real navigation only.
 *
 * KPI grid + "Toutes les livraisons" list are copied from
 * resources/js/components/logistics-dashboard/pages/DeliveriesPage.jsx
 * unchanged in JSX/classes, with its two hardcoded data imports
 * (deliveryStats, deliveriesFull) replaced by real Inertia props from the
 * `Delivery`/`DeliveryLine` models.
 *
 * ## "Agent Transport, version standard" — planning + tracking, added below
 *
 * A later task added real planning + per-stop tracking mutations. Per
 * CLAUDE.md's design freeze, the original KPI grid + "Toutes les
 * livraisons" list above are left completely untouched — the two new
 * sections below ("Planification" and "Détail des tournées") are pure
 * ADDITIONS, built by copying the exact card shape
 * (`rounded-2xl border ... p-4 sm:p-5`), input/button classes
 * (`inputClass`/`primaryButtonClass`/`secondaryButtonClass`, copied verbatim
 * from Achats.jsx/Fournisseurs.jsx) and per-field error convention
 * (`text-[11px] text-red-500`, copied verbatim from Fournisseurs.jsx)
 * already established elsewhere in this design system — the same precedent
 * as Achats.jsx growing an inline reception form beyond its own original
 * read-only mock. `FlashBanner` is added for the same reason Achats.jsx
 * added it: this page now has mutations whose outcome needs a visible
 * confirmation.
 *
 * No drag-and-drop / reorderable-list component exists anywhere in this
 * frontend (verified against docs/frontend-inventory.md and a repo-wide
 * search) — manual route-order override therefore uses a simple
 * "monter/descendre" (move up/down) pair of icon buttons per stop, reusing
 * `secondaryButtonClass`, rather than building a new drag-and-drop
 * component from scratch (real scope creep for this task).
 */
const dotClass = {
  blue: "bg-blue-500",
  violet: "bg-blue-800",
  amber: "bg-amber-500",
  emerald: "bg-emerald-500",
  red: "bg-red-500",
};

const textClass = {
  blue: "text-blue-600 dark:text-blue-400",
  violet: "text-blue-800 dark:text-blue-400",
  amber: "text-amber-600 dark:text-amber-400",
  emerald: "text-emerald-600 dark:text-emerald-400",
  red: "text-red-600 dark:text-red-400",
};

const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

const primaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60";

const secondaryButtonClass =
  "inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors";

const ligneStatutStyles = {
  en_attente: "bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300",
  livree: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  non_livree: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
  reportee: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
};

export default function Livraisons({
  deliveryStats,
  deliveriesFull,
  tournees,
  vehicules,
  poolParZone,
  aujourdhui,
  deliveryLineStatusLabels,
  coutParZone,
}) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);

  const planifierForm = useForm({ date_livraison: aujourdhui });

  const planifier = (e) => {
    e.preventDefault();
    planifierForm.post(route("livraisons.planifier"), { preserveScroll: true });
  };

  return (
    <div className="flex h-screen flex-col bg-slate-50 dark:bg-navy-950">
      <TopBar onMenuClick={() => setMobileNavOpen(true)} />

      <div className="flex flex-1 overflow-hidden">
        <SidebarNav className="hidden lg:flex" />

        {mobileNavOpen && (
          <div className="fixed inset-0 z-50 lg:hidden">
            <div className="absolute inset-0 bg-black/50" onClick={() => setMobileNavOpen(false)} />
            <div className="absolute inset-y-0 left-0">
              <SidebarNav className="!flex h-full" />
            </div>
            <button
              onClick={() => setMobileNavOpen(false)}
              aria-label="Fermer le menu"
              className="absolute top-3 left-[212px] rounded-lg bg-white p-2 text-slate-600 shadow-lg dark:bg-navy-800 dark:text-slate-300"
            >
              <X className="h-4 w-4" />
            </button>
          </div>
        )}

        <main className="flex-1 overflow-y-auto p-4 space-y-4">
          <FlashBanner />

          <div>
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Livraisons</h1>
            <p className="text-sm text-slate-500 dark:text-slate-400">
              Suivi en temps réel de toutes les livraisons en cours et passées.
            </p>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {deliveryStats.map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Toutes les livraisons</h2>
            <ul className="divide-y divide-slate-100 dark:divide-white/5">
              {deliveriesFull.map((s) => (
                <li key={s.ref} className="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                  <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-600/15 text-brand-600 dark:text-brand-400">
                    <Truck className="h-4.5 w-4.5" />
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="text-sm font-medium text-slate-800 dark:text-slate-100 truncate">
                      {s.ref} · {s.route}
                    </p>
                    <p className="text-[11px] text-slate-400 dark:text-slate-500">{s.date}</p>
                  </div>
                  <span className={`flex shrink-0 items-center gap-1.5 text-xs font-medium ${textClass[s.statusColor]}`}>
                    <span className={`h-1.5 w-1.5 rounded-full ${dotClass[s.statusColor]}`} />
                    {s.status}
                  </span>
                </li>
              ))}
              {deliveriesFull.length === 0 && (
                <li className="py-10 text-center text-slate-400 dark:text-slate-500">
                  Aucune livraison pour le moment.
                </li>
              )}
            </ul>
          </div>

          {/* --- Planification (Agent Transport, version standard) --- */}
          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-1">Planification des tournées</h2>
            <p className="text-[11px] text-slate-400 dark:text-slate-500 mb-4">
              Commandes en attente de livraison, regroupées par zone (ville à défaut de zone renseignée).
            </p>

            <div className="overflow-x-auto mb-4">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">Zone</th>
                    <th className="pb-2 font-medium text-right">Commandes en attente</th>
                    <th className="pb-2 font-medium text-right">Quantité totale</th>
                  </tr>
                </thead>
                <tbody>
                  {poolParZone.map((z) => (
                    <tr key={z.zone} className="border-t border-slate-100 dark:border-white/5">
                      <td className="py-2 text-slate-700 dark:text-slate-200">{z.zone}</td>
                      <td className="py-2 text-right text-slate-500 dark:text-slate-400">{z.nombreCommandes}</td>
                      <td className="py-2 text-right text-slate-500 dark:text-slate-400">{z.quantiteTotale}</td>
                    </tr>
                  ))}
                  {poolParZone.length === 0 && (
                    <tr>
                      <td colSpan={3} className="py-6 text-center text-slate-400 dark:text-slate-500">
                        Aucune commande en attente de livraison.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>

            <p className="text-[11px] text-slate-400 dark:text-slate-500 mb-3">
              {vehicules.length} véhicule(s) disponible(s) pour l'affectation.
            </p>

            <form onSubmit={planifier} className="flex flex-wrap items-end gap-2">
              <div>
                <label className="block text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-1">
                  Date de livraison
                </label>
                <input
                  type="date"
                  value={planifierForm.data.date_livraison}
                  onChange={(e) => planifierForm.setData("date_livraison", e.target.value)}
                  className={inputClass}
                />
                {planifierForm.errors.date_livraison && (
                  <p className="text-[11px] text-red-500 mt-1">{planifierForm.errors.date_livraison}</p>
                )}
              </div>
              <button type="submit" disabled={planifierForm.processing} className={primaryButtonClass}>
                Planifier les tournées
              </button>
            </form>
          </div>

          {/* --- Détail des tournées + suivi --- */}
          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Détail des tournées</h2>
            <div className="space-y-4">
              {tournees.map((t) => (
                <Tournee key={t.id} tournee={t} deliveryLineStatusLabels={deliveryLineStatusLabels} />
              ))}
              {tournees.length === 0 && (
                <p className="py-6 text-center text-slate-400 dark:text-slate-500">Aucune tournée pour le moment.</p>
              )}
            </div>
          </div>

          {/* --- Coût par zone --- */}
          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-1">Coût de livraison par zone</h2>
            <p className="text-[11px] text-slate-400 dark:text-slate-500 mb-4">
              Estimation à vol d'oiseau (distance GPS entre arrêts × coût/km du véhicule), sur les 90 derniers jours —
              non disponible sans coordonnées GPS client ni coût/km renseigné sur le véhicule.
            </p>
            <Deferred
              data="coutParZone"
              fallback={
                <div className="animate-pulse space-y-2">
                  {[0, 1, 2].map((i) => (
                    <div key={i} className="h-10 rounded-lg bg-slate-100 dark:bg-white/5" />
                  ))}
                </div>
              }
            >
              <CoutParZone lignes={coutParZone ?? []} />
            </Deferred>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}

function CoutParZone({ lignes }) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full text-sm">
        <thead>
          <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
            <th className="pb-2 font-medium">Zone</th>
            <th className="pb-2 font-medium text-right">Livraisons</th>
            <th className="pb-2 font-medium text-right">Coût total estimé</th>
            <th className="pb-2 font-medium text-right">Coût moyen / livraison</th>
          </tr>
        </thead>
        <tbody>
          {lignes.map((l) => (
            <tr key={l.zone} className="border-t border-slate-100 dark:border-white/5">
              <td className="py-2 text-slate-700 dark:text-slate-200">{l.zone}</td>
              <td className="py-2 text-right text-slate-500 dark:text-slate-400">{l.nombreLivraisons}</td>
              <td className="py-2 text-right text-slate-500 dark:text-slate-400">{l.coutTotalDh.toLocaleString("fr-FR")} DH</td>
              <td className="py-2 text-right text-slate-500 dark:text-slate-400">{l.coutMoyenParLivraisonDh.toLocaleString("fr-FR")} DH</td>
            </tr>
          ))}
          {lignes.length === 0 && (
            <tr>
              <td colSpan={4} className="py-6 text-center text-slate-400 dark:text-slate-500">
                Aucun coût de livraison estimable pour le moment.
              </td>
            </tr>
          )}
        </tbody>
      </table>
    </div>
  );
}

function Tournee({ tournee, deliveryLineStatusLabels }) {
  const demarrerForm = useForm({});
  const terminerForm = useForm({});

  const demarrer = () => demarrerForm.post(route("livraisons.picking.demarrer", tournee.id), { preserveScroll: true });
  const terminer = () => terminerForm.post(route("livraisons.picking.terminer", tournee.id), { preserveScroll: true });

  return (
    <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
      <div className="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div className="text-sm font-medium text-slate-800 dark:text-slate-100">
          {tournee.ref} · {tournee.vehicleNom} · {tournee.zoneNom}
          <span className="ml-2 text-[11px] font-normal text-slate-400 dark:text-slate-500">{tournee.date}</span>
          <span className="ml-2 text-[11px] font-normal text-slate-400 dark:text-slate-500">
            Remplissage : {tournee.tauxRemplissage.toLocaleString("fr-FR", { maximumFractionDigits: 1 })} % ({tournee.quantiteTotale} / {tournee.capacite})
          </span>
          {tournee.pickingEnCours && (
            <span className="ml-2 inline-flex items-center gap-1 text-[11px] font-normal text-amber-600 dark:text-amber-400">
              <PackageSearch className="h-3 w-3" />
              Préparation en cours
            </span>
          )}
          {!tournee.pickingEnCours && tournee.pickingDerniereDureeLabel && (
            <span className="ml-2 text-[11px] font-normal text-slate-400 dark:text-slate-500">
              Dernière préparation : {tournee.pickingDerniereDureeLabel}
            </span>
          )}
          <span className="ml-2 text-[11px] font-normal text-slate-400 dark:text-slate-500">
            {tournee.coutDh !== null
              ? `Coût estimé : ${tournee.coutDh.toLocaleString("fr-FR", { maximumFractionDigits: 0 })} DH (${tournee.coutDistanceKm.toLocaleString("fr-FR", { maximumFractionDigits: 1 })} km)`
              : "Coût estimé : non disponible"}
          </span>
        </div>
        <div className="flex items-center gap-2">
          {tournee.pickingEnCours ? (
            <button onClick={terminer} disabled={terminerForm.processing} className={secondaryButtonClass}>
              <PackageSearch className="h-3.5 w-3.5" />
              Terminer la préparation
            </button>
          ) : (
            <button onClick={demarrer} disabled={demarrerForm.processing} className={secondaryButtonClass}>
              <PackageSearch className="h-3.5 w-3.5" />
              Démarrer la préparation
            </button>
          )}
          <a
            href={route("livraisons.feuille-de-route", tournee.id)}
            target="_blank"
            rel="noreferrer"
            className={secondaryButtonClass}
          >
            <Printer className="h-3.5 w-3.5" />
            Feuille de route
          </a>
        </div>
      </div>

      <div className="overflow-x-auto">
        <table className="w-full text-sm">
          <thead>
            <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
              <th className="pb-2 font-medium">Ordre</th>
              <th className="pb-2 font-medium">Client</th>
              <th className="pb-2 font-medium">Ville</th>
              <th className="pb-2 font-medium text-right">Quantité</th>
              <th className="pb-2 font-medium text-right">Statut</th>
              <th className="pb-2 font-medium text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            {tournee.lines.map((ligne) => (
              <LigneRow key={ligne.id} ligne={ligne} deliveryLineStatusLabels={deliveryLineStatusLabels} />
            ))}
            {tournee.lines.length === 0 && (
              <tr>
                <td colSpan={6} className="py-6 text-center text-slate-400 dark:text-slate-500">
                  Aucun arrêt.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}

function LigneRow({ ligne, deliveryLineStatusLabels }) {
  const [motifOuvert, setMotifOuvert] = useState(null);

  const marquerForm = useForm({ statut: "", motif: "" });
  const monterForm = useForm({});
  const descendreForm = useForm({});

  const marquer = (statut) => (e) => {
    e.preventDefault();
    if (statut !== "livree" && motifOuvert !== statut) {
      setMotifOuvert(statut);
      marquerForm.setData({ statut, motif: "" });
      return;
    }

    marquerForm.setData("statut", statut);
    marquerForm.post(route("livraisons.lignes.marquer", ligne.id), {
      preserveScroll: true,
      onSuccess: () => setMotifOuvert(null),
    });
  };

  const monter = () => monterForm.post(route("livraisons.lignes.monter", ligne.id), { preserveScroll: true });
  const descendre = () => descendreForm.post(route("livraisons.lignes.descendre", ligne.id), { preserveScroll: true });

  return (
    <>
      <tr className="border-t border-slate-100 dark:border-white/5">
        <td className="py-2.5 text-slate-500 dark:text-slate-400">{ligne.ordre}</td>
        <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{ligne.customerNom}</td>
        <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{ligne.ville}</td>
        <td className="py-2.5 text-right text-slate-500 dark:text-slate-400">{ligne.quantite ?? "—"}</td>
        <td className="py-2.5 text-right">
          <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${ligneStatutStyles[ligne.statut]}`}>
            {deliveryLineStatusLabels[ligne.statut]}
          </span>
          {ligne.motif && <div className="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">{ligne.motif}</div>}
        </td>
        <td className="py-2.5 text-right">
          <div className="flex justify-end flex-wrap items-center gap-1.5">
            <button onClick={monter} className={secondaryButtonClass} aria-label="Monter">
              <ChevronUp className="h-3.5 w-3.5" />
            </button>
            <button onClick={descendre} className={secondaryButtonClass} aria-label="Descendre">
              <ChevronDown className="h-3.5 w-3.5" />
            </button>
            <button onClick={marquer("livree")} disabled={marquerForm.processing} className={primaryButtonClass}>
              Livrée
            </button>
            <button onClick={marquer("non_livree")} className={secondaryButtonClass}>
              Non livrée
            </button>
            <button onClick={marquer("reportee")} className={secondaryButtonClass}>
              Reportée
            </button>
          </div>
        </td>
      </tr>
      {motifOuvert && (
        <tr className="border-t border-slate-100 dark:border-white/5">
          <td colSpan={6} className="py-2">
            <form
              onSubmit={marquer(motifOuvert)}
              className="flex flex-wrap items-start gap-2 rounded-lg border border-slate-200 dark:border-white/10 p-2"
            >
              <div>
                <input
                  value={marquerForm.data.motif}
                  onChange={(e) => marquerForm.setData("motif", e.target.value)}
                  placeholder={motifOuvert === "non_livree" ? "Motif de non-livraison" : "Motif du report"}
                  className={`${inputClass} w-64`}
                />
                {marquerForm.errors.motif && <p className="text-[11px] text-red-500 mt-1">{marquerForm.errors.motif}</p>}
              </div>
              <button type="submit" disabled={marquerForm.processing} className={primaryButtonClass}>
                Confirmer
              </button>
              <button type="button" onClick={() => setMotifOuvert(null)} className={secondaryButtonClass}>
                Annuler
              </button>
            </form>
          </td>
        </tr>
      )}
    </>
  );
}
