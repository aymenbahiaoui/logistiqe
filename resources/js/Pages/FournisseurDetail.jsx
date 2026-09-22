import { useState } from "react";
import { Link, Deferred } from "@inertiajs/react";
import { X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";

// Same 6-value status palette as resources/js/Pages/Achats.jsx's
// statusStyles — copied verbatim rather than re-invented, per CLAUDE.md's
// "reuse the closest sibling's exact classes" instruction for new screens.
const statusStyles = {
  brouillon: "bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300",
  envoyee: "bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300",
  confirmee: "bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300",
  partiellement_recue: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  recue: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  annulee: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
};

/**
 * "Fiche fournisseur" — /fournisseurs/{supplier}
 * (App\Http\Controllers\SupplierController::show()). Brand-new page: no
 * prior mock covers a per-supplier detail screen (checked against
 * docs/frontend-inventory.md before writing this — only a flat directory,
 * SuppliersPage.jsx, existed), so this is newly-commissioned UI, not a
 * modification of frozen design, per CLAUDE.md's own carve-out for that
 * case.
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) and the
 * card+table layout below are copied verbatim from resources/js/Pages/
 * Stock.jsx / Dlc.jsx (the closest conceptual siblings — "KPI-style stat
 * cards + a detail table" shape), with sections/columns adapted to this
 * page's data: reliability score breakdown (never an opaque number alone —
 * see the product rule "jamais un score opaque"), délai annoncé vs. délai
 * réellement constaté side by side, produits fournis, incidents/retours
 * qualité, and the full order history.
 */
export default function FournisseurDetail({
  fournisseur,
  produits,
  delaiAnnonceJours,
  delaiReelConstateJours,
  echantillonMinimumDelai,
  fiabilite,
  incidents,
  purchaseOrderStatusLabels,
  commandes,
  evolutionPrix,
}) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);

  // icon/color values below are constrained to the fixed sets
  // resources/js/components/logistics-dashboard/KpiCard.jsx actually
  // supports (icons: Boxes/ClipboardList/Truck/AlertTriangle/Euro/
  // RefreshCcw/Warehouse/Users/ShoppingCart/Clock3/PackageCheck/FileClock;
  // colors: blue/violet/cyan/amber/emerald) — reusing that existing
  // component means reusing its existing constraints too, rather than
  // extending it.
  const fiabiliteStats = [
    {
      key: "score",
      label: "Score de fiabilité",
      value: fiabilite.score !== null ? `${fiabilite.score}/100` : "—",
      change: "—",
      changeDirection: "up",
      changeGood: true,
      note: `Confiance : ${fiabilite.confidenceLabel}`,
      icon: "PackageCheck",
      color: "blue",
      highlight: fiabilite.score !== null && fiabilite.score < 50,
    },
    {
      key: "ecart",
      label: "Écart moyen vs. promis",
      value: fiabilite.ecartMoyenJours !== null ? `${fiabilite.ecartMoyenJours} j` : "—",
      change: "—",
      changeDirection: "up",
      changeGood: true,
      note: "Jours de retard (+) ou d'avance (-) en moyenne.",
      icon: "Clock3",
      color: "amber",
    },
    {
      key: "retard",
      label: "Taux de retard",
      value: fiabilite.tauxRetard !== null ? `${fiabilite.tauxRetard}%` : "—",
      change: "—",
      changeDirection: "up",
      changeGood: false,
      note: "Part des commandes réceptionnées livrées en retard.",
      icon: "AlertTriangle",
      color: "violet",
    },
    {
      key: "incidents",
      label: "Incidents qualité/quantité",
      value: String(fiabilite.nombreIncidents),
      change: "—",
      changeDirection: "up",
      changeGood: fiabilite.nombreIncidents === 0,
      note: "Nombre de lignes reçues avec un incident signalé.",
      icon: "ClipboardList",
      color: "cyan",
    },
  ];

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

          <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
              <Link
                href={route("fournisseurs.index")}
                className="text-xs text-slate-500 dark:text-slate-400 hover:text-brand-600 dark:hover:text-brand-400"
              >
                ← Retour aux fournisseurs
              </Link>
              <h1 className="text-[22px] font-bold text-slate-900 dark:text-white mt-1">{fournisseur.nom}</h1>
              <p className="text-sm text-slate-500 dark:text-slate-400">
                {fournisseur.contact || "—"} · {fournisseur.conditionsPaiement || "—"}
              </p>
            </div>
            <span
              className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${
                fournisseur.actif
                  ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                  : "bg-slate-200 text-slate-600 dark:bg-white/10 dark:text-slate-300"
              }`}
            >
              {fournisseur.actif ? "Actif" : "Inactif"}
            </span>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Délai de livraison</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
                <p className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">
                  Délai annoncé
                </p>
                <p className="text-lg font-semibold text-slate-900 dark:text-white">{delaiAnnonceJours} jour(s)</p>
              </div>
              <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
                <p className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">
                  Délai réellement constaté
                </p>
                <p className="text-lg font-semibold text-slate-900 dark:text-white">
                  {delaiReelConstateJours !== null ? `${delaiReelConstateJours} jour(s)` : "—"}
                </p>
                <p className="text-[11px] text-slate-400 dark:text-slate-500 mt-1">
                  {delaiReelConstateJours !== null
                    ? "Moyenne commande → réception réelle sur l'historique de commandes complétées."
                    : `Pas assez de commandes complétées (minimum ${echantillonMinimumDelai}) : délai annoncé retenu par défaut.`}
                </p>
              </div>
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Conditions de commande</h2>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
                <p className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">
                  Minimum de commande
                </p>
                <p className="text-lg font-semibold text-slate-900 dark:text-white">
                  {fournisseur.montantMinimumCommande !== null ? `${fournisseur.montantMinimumCommande.toLocaleString("fr-FR")} DH` : "—"}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
                <p className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">
                  Minimum de commande (quantité)
                </p>
                <p className="text-lg font-semibold text-slate-900 dark:text-white">
                  {fournisseur.quantiteMinimumCommande !== null ? fournisseur.quantiteMinimumCommande : "—"}
                </p>
              </div>
              <div className="rounded-xl border border-slate-200 dark:border-white/10 p-3">
                <p className="text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500">
                  Franco de port
                </p>
                <p className="text-lg font-semibold text-slate-900 dark:text-white">
                  {fournisseur.francoDePortDh !== null ? `${fournisseur.francoDePortDh.toLocaleString("fr-FR")} DH` : "—"}
                </p>
              </div>
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Fiabilité</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
              {fiabiliteStats.map((kpi) => (
                <KpiCard key={kpi.key} kpi={kpi} />
              ))}
            </div>
            <p className="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">{fiabilite.explication}</p>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Produits fournis</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">SKU</th>
                    <th className="pb-2 font-medium">Produit</th>
                    <th className="pb-2 font-medium text-right">Prix d'achat</th>
                  </tr>
                </thead>
                <tbody>
                  {produits.map((p) => (
                    <tr
                      key={p.id}
                      className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
                    >
                      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{p.reference}</td>
                      <td className="py-2.5 text-slate-700 dark:text-slate-200">{p.designation}</td>
                      <td className="py-2.5 text-right font-medium text-slate-900 dark:text-white whitespace-nowrap">
                        {p.prixAchat.toLocaleString("fr-FR")} €
                      </td>
                    </tr>
                  ))}
                  {produits.length === 0 && (
                    <tr>
                      <td colSpan={3} className="py-10 text-center text-slate-400 dark:text-slate-500">
                        Aucun produit fourni par ce fournisseur pour le moment.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Évolution des prix</h2>
            <Deferred
              data="evolutionPrix"
              fallback={<div className="h-16 animate-pulse rounded-lg bg-slate-100 dark:bg-white/5" />}
            >
              <EvolutionPrixTable produits={evolutionPrix ?? []} />
            </Deferred>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Incidents / retours qualité</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">Commande</th>
                    <th className="pb-2 font-medium">Date</th>
                    <th className="pb-2 font-medium">Produit</th>
                    <th className="pb-2 font-medium">Motif</th>
                  </tr>
                </thead>
                <tbody>
                  {incidents.map((incident, i) => (
                    <tr
                      key={i}
                      className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
                    >
                      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{incident.commande}</td>
                      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{incident.date || "—"}</td>
                      <td className="py-2.5 text-slate-700 dark:text-slate-200">{incident.produit}</td>
                      <td className="py-2.5 text-slate-500 dark:text-slate-400">{incident.motif || "—"}</td>
                    </tr>
                  ))}
                  {incidents.length === 0 && (
                    <tr>
                      <td colSpan={4} className="py-10 text-center text-slate-400 dark:text-slate-500">
                        Aucun incident signalé pour ce fournisseur.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Historique des commandes</h2>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 font-medium">N° commande</th>
                    <th className="pb-2 font-medium text-right">Statut</th>
                    <th className="pb-2 font-medium">Date commande</th>
                    <th className="pb-2 font-medium">Date promise</th>
                    <th className="pb-2 font-medium">Date réception réelle</th>
                    <th className="pb-2 font-medium">Lignes (commandé / reçu)</th>
                  </tr>
                </thead>
                <tbody>
                  {commandes.map((c) => (
                    <tr
                      key={c.id}
                      className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
                    >
                      <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{c.po}</td>
                      <td className="py-2.5 text-right">
                        <span
                          className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${statusStyles[c.statut]}`}
                        >
                          {purchaseOrderStatusLabels[c.statut]}
                        </span>
                      </td>
                      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{c.dateCommande || "—"}</td>
                      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{c.datePromise || "—"}</td>
                      <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                        {c.dateReceptionReelle || "—"}
                      </td>
                      <td className="py-2.5 text-slate-500 dark:text-slate-400">
                        {c.lignes.map((l, i) => (
                          <div key={i} className="whitespace-nowrap">
                            {l.produit} : {l.quantiteCommandee} / {l.quantiteRecue}
                            {l.incident && <span className="ml-1 text-red-500">(incident)</span>}
                          </div>
                        ))}
                      </td>
                    </tr>
                  ))}
                  {commandes.length === 0 && (
                    <tr>
                      <td colSpan={6} className="py-10 text-center text-slate-400 dark:text-slate-500">
                        Aucune commande enregistrée pour ce fournisseur.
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

function EvolutionPrixTable({ produits }) {
  const disponibles = produits.filter((p) => p.disponible);

  if (disponibles.length === 0) {
    return (
      <p className="text-sm text-slate-400 dark:text-slate-500">
        Pas assez d'historique de prix pour ce fournisseur pour le moment — les prix ne sont conservés que
        depuis la mise en place de ce suivi.
      </p>
    );
  }

  return (
    <ul className="divide-y divide-slate-100 dark:divide-white/10">
      {disponibles.map((p) => (
        <li key={p.productId} className="py-2.5 flex items-center justify-between gap-3">
          <span className="text-sm text-slate-700 dark:text-slate-200">{p.productNom}</span>
          <span
            className={`text-sm font-semibold whitespace-nowrap ${
              p.hausseDurable ? "text-amber-600 dark:text-amber-400" : "text-slate-500 dark:text-slate-400"
            }`}
          >
            {p.variationPourcentage > 0 ? "+" : ""}
            {p.variationPourcentage}%
          </span>
        </li>
      ))}
    </ul>
  );
}
