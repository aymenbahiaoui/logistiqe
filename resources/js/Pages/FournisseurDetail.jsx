
import AppLayout from "../components/layout/AppLayout";
import Panel from "../components/ui/Panel";
import Tabs from "../components/ui/Tabs";
import Skeleton from "../components/ui/Skeleton";
import { Table, Th, Td } from "../components/ui/table/Table";
import { chipClass, iconClass, toneClasses, toneFor, toneForColor } from "../components/ui/status";
import { Link, Deferred } from "@inertiajs/react";

import KpiCard, { KpiRow } from "../components/logistics-dashboard/KpiCard";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { supplierDetailDict } from "../i18n/pages/supplierDetail";

// Same 6-value status palette as resources/js/Pages/Achats.jsx's
// statusStyles — copied verbatim rather than re-invented, per CLAUDE.md's
// "reuse the closest sibling's exact classes" instruction for new screens.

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
  const t = useT(supplierDetailDict);
  const d = useT(dashboardDict);
  const { locale } = useLanguage();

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
      label: t.scoreLabel,
      value: fiabilite.score !== null ? `${fiabilite.score}/100` : "—",
      change: "—",
      changeDirection: "up",
      changeGood: true,
      note: t.confidence(tr(d, fiabilite.confidenceLabel)),
      icon: "PackageCheck",
      color: "blue",
      highlight: fiabilite.score !== null && fiabilite.score < 50,
    },
    {
      key: "ecart",
      label: t.gapLabel,
      value: fiabilite.ecartMoyenJours !== null ? `${fiabilite.ecartMoyenJours} ${t.d}` : "—",
      change: "—",
      changeDirection: "up",
      changeGood: true,
      note: t.gapNote,
      icon: "Clock3",
      color: "amber",
    },
    {
      key: "retard",
      label: t.lateLabel,
      value: fiabilite.tauxRetard !== null ? `${fiabilite.tauxRetard}%` : "—",
      change: "—",
      changeDirection: "up",
      changeGood: false,
      note: t.lateNote,
      icon: "AlertTriangle",
      color: "violet",
    },
    {
      key: "incidents",
      label: t.incidentsLabel,
      value: String(fiabilite.nombreIncidents),
      change: "—",
      changeDirection: "up",
      changeGood: fiabilite.nombreIncidents === 0,
      note: t.incidentsNote,
      icon: "ClipboardList",
      color: "cyan",
    },
  ];

  return (
    <AppLayout>
      <FlashBanner />

      {/* Header: identifier, status, key facts line */}
      <div>
        <Link href={route("fournisseurs.index")} className="inline-flex items-center gap-1 text-meta text-fg-muted hover:text-fg">
          {t.back}
        </Link>
        <div className="mt-1 flex flex-wrap items-center gap-3">
          <h1 className="text-title font-semibold text-fg">{fournisseur.nom}</h1>
          <span className={chipClass(fournisseur.actif ? "success" : "neutral")}>
            {fournisseur.actif ? t.active : t.inactive}
          </span>
        </div>
        <p className="text-body text-fg-muted">
          {fournisseur.contact || "—"} · {fournisseur.conditionsPaiement || "—"}
        </p>
      </div>

      {/* Definition row: lead times + order conditions */}
      <section className="grid grid-cols-1 gap-px overflow-hidden rounded-md border border-line bg-line lg:grid-cols-5">
        <div className="bg-surface p-4 lg:col-span-2">
          <h2 className="label-caps mb-3 text-fg-muted">{t.leadTitle}</h2>
          <dl className="grid grid-cols-2 gap-4">
            <div>
              <dt className="text-meta text-fg-muted">{t.announced}</dt>
              <dd className="num text-heading font-semibold text-fg">{t.daysN(delaiAnnonceJours)}</dd>
            </div>
            <div>
              <dt className="text-meta text-fg-muted">{t.actual}</dt>
              <dd className="num text-heading font-semibold text-fg">
                {delaiReelConstateJours !== null ? t.daysN(delaiReelConstateJours) : "—"}
              </dd>
              <dd className="mt-1 text-meta text-fg-muted">
                {delaiReelConstateJours !== null ? t.actualNote : t.notEnough(echantillonMinimumDelai)}
              </dd>
            </div>
          </dl>
        </div>
        <div className="bg-surface p-4 lg:col-span-3">
          <h2 className="label-caps mb-3 text-fg-muted">{t.conditions}</h2>
          <dl className="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
              <dt className="text-meta text-fg-muted">{t.minOrder}</dt>
              <dd className="num text-heading font-semibold text-fg">
                {fournisseur.montantMinimumCommande !== null ? `${fournisseur.montantMinimumCommande.toLocaleString(locale)} ${t.dh}` : "—"}
              </dd>
            </div>
            <div>
              <dt className="text-meta text-fg-muted">{t.minQty}</dt>
              <dd className="num text-heading font-semibold text-fg">
                {fournisseur.quantiteMinimumCommande !== null ? fournisseur.quantiteMinimumCommande : "—"}
              </dd>
            </div>
            <div>
              <dt className="text-meta text-fg-muted">{t.franco}</dt>
              <dd className="num text-heading font-semibold text-fg">
                {fournisseur.francoDePortDh !== null ? `${fournisseur.francoDePortDh.toLocaleString(locale)} ${t.dh}` : "—"}
              </dd>
            </div>
          </dl>
        </div>
      </section>

      {/* Reliability: the score is never shown without its breakdown */}
      <section className="space-y-3">
        <h2 className="text-heading font-semibold text-fg">{t.reliability}</h2>
        <KpiRow count={fiabiliteStats.length}>
          {fiabiliteStats.map((kpi) => (
            <KpiCard key={kpi.key} kpi={kpi} />
          ))}
        </KpiRow>
        <p className="max-w-4xl text-body text-fg-secondary">{tr(d, fiabilite.explication)}</p>
      </section>

      {/* Related records */}
      <Panel>
        <Tabs
          tabs={[
            {
              key: "products",
              label: t.products,
              count: produits.length,
              content: (
                <Table inset>
                  <thead>
                    <tr>
                      <Th>SKU</Th>
                      <Th>{t.product}</Th>
                      <Th align="end">{t.buyPrice}</Th>
                    </tr>
                  </thead>
                  <tbody>
                    {produits.map((p) => (
                      <tr key={p.id} className="transition-colors duration-150 hover:bg-hover">
                        <Td className="whitespace-nowrap font-mono text-meta text-fg-secondary">{p.reference}</Td>
                        <Td>{p.designation}</Td>
                        <Td className="whitespace-nowrap text-end font-medium">
                          {p.prixAchat.toLocaleString(locale)} €
                        </Td>
                      </tr>
                    ))}
                    {produits.length === 0 && (
                      <tr>
                        <Td colSpan={3} className="py-10 text-center text-fg-muted">
                          {t.noProducts}
                        </Td>
                      </tr>
                    )}
                  </tbody>
                </Table>
              ),
            },
            {
              key: "price",
              label: t.priceTrend,
              content: (
                <Deferred
                  data="evolutionPrix"
                  fallback={
                    <div aria-hidden="true" className="space-y-2">
                      {[0, 1, 2].map((i) => (
                        <Skeleton key={i} className="h-10 w-full" />
                      ))}
                    </div>
                  }
                >
                  <EvolutionPrixTable produits={evolutionPrix ?? []} />
                </Deferred>
              ),
            },
            {
              key: "incidents",
              label: t.incidentsTitle,
              count: incidents.length,
              content: (
                <Table inset>
                  <thead>
                    <tr>
                      <Th>{t.order}</Th>
                      <Th>{t.date}</Th>
                      <Th>{t.product}</Th>
                      <Th>{t.reason}</Th>
                    </tr>
                  </thead>
                  <tbody>
                    {incidents.map((incident, i) => (
                      <tr key={i} className="transition-colors duration-150 hover:bg-hover">
                        <Td className="whitespace-nowrap font-mono text-meta text-fg-secondary">{incident.commande}</Td>
                        <Td className="whitespace-nowrap text-fg-secondary">{incident.date || "—"}</Td>
                        <Td>{incident.produit}</Td>
                        <Td className="text-fg-secondary">{incident.motif || "—"}</Td>
                      </tr>
                    ))}
                    {incidents.length === 0 && (
                      <tr>
                        <Td colSpan={4} className="py-10 text-center text-fg-muted">
                          {t.noIncidents}
                        </Td>
                      </tr>
                    )}
                  </tbody>
                </Table>
              ),
            },
            {
              key: "history",
              label: t.history,
              count: commandes.length,
              content: (
                <Table inset>
                  <thead>
                    <tr>
                      <Th>{t.orderNo}</Th>
                      <Th>{t.status}</Th>
                      <Th>{t.orderDate}</Th>
                      <Th>{t.promised}</Th>
                      <Th>{t.receivedDate}</Th>
                      <Th>{t.lines}</Th>
                    </tr>
                  </thead>
                  <tbody>
                    {commandes.map((c) => (
                      <tr key={c.id} className="align-top transition-colors duration-150 hover:bg-hover">
                        <Td className="whitespace-nowrap font-mono text-meta text-fg-secondary">{c.po}</Td>
                        <Td>
                          <span className={chipClass(toneFor("purchaseOrder", c.statut))}>
                            {tr(d, purchaseOrderStatusLabels[c.statut])}
                          </span>
                        </Td>
                        <Td className="whitespace-nowrap text-fg-secondary">{c.dateCommande || "—"}</Td>
                        <Td className="whitespace-nowrap text-fg-secondary">{c.datePromise || "—"}</Td>
                        <Td className="whitespace-nowrap text-fg-secondary">{c.dateReceptionReelle || "—"}</Td>
                        <Td className="py-2 text-fg-secondary">
                          {c.lignes.map((l, i) => (
                            <div key={i} className="whitespace-nowrap">
                              {l.produit} : {l.quantiteCommandee} / {l.quantiteRecue}
                              {l.incident && <span className="ms-1 font-medium text-danger">{t.incidentTag}</span>}
                            </div>
                          ))}
                        </Td>
                      </tr>
                    ))}
                    {commandes.length === 0 && (
                      <tr>
                        <Td colSpan={6} className="py-10 text-center text-fg-muted">
                          {t.noOrders}
                        </Td>
                      </tr>
                    )}
                  </tbody>
                </Table>
              ),
            },
          ]}
        />
      </Panel>
    </AppLayout>
  );
}

function EvolutionPrixTable({ produits }) {
  const t = useT(supplierDetailDict);
  const disponibles = produits.filter((p) => p.disponible);

  if (disponibles.length === 0) {
    return <p className="text-body text-fg-muted">{t.noPriceHistory}</p>;
  }

  return (
    <ul className="divide-y divide-line-subtle">
      {disponibles.map((p) => (
        <li key={p.productId} className="flex items-center justify-between gap-3 py-3">
          <span className="text-body text-fg-secondary">{p.productNom}</span>
          <span
            className={`text-body font-semibold whitespace-nowrap ${
              p.hausseDurable ? "text-warning" : "text-fg-muted"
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
