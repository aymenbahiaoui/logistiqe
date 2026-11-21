
import AppLayout from "../components/layout/AppLayout";
import { SERIES_BG } from "../components/charts/chartTheme";
import PageHeader from "../components/ui/PageHeader";
import { Deferred } from "@inertiajs/react";
import { TrendingUp, ShoppingCart, Truck, Warehouse } from "lucide-react";
import KpiCard, { KpiRow } from "../components/logistics-dashboard/KpiCard";
import Skeleton from "../components/ui/Skeleton";
import KpiCardSkeleton from "../components/logistics-dashboard/KpiCardSkeleton";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { roiDict } from "../i18n/pages/analytics";

/**
 * "Retour sur investissement" page — /roi (App\Http\Controllers\RoiController,
 * business plan §15). New page, cloning the existing KpiCard component and
 * the section/card shell already established by resources/js/Pages/Analyses.jsx
 * (rounded-2xl bordered panels, the same bar-list pattern for a ranked
 * breakdown) rather than inventing a new visual language.
 *
 * All 4 props (`roiStats`, `roiEvolution`, `roiGains`, `roiDomaines`) are
 * genuinely computed by App\Services\Roi\RoiSummaryService — nothing here
 * is mocked.
 */
// One series (gains per month): one colour, the first chart series.
const barColors = [SERIES_BG[0]];

export default function Roi({ roiStats, roiEvolution, roiGains, roiDomaines }) {
  const t = useT(roiDict);
  const common = useT(dashboardDict);

  return (
    <AppLayout>
          <PageHeader title={t.title} description={t.subtitle} />

          <Deferred
            data="roiStats"
            fallback={
              <KpiRow count={4}>
                {[0, 1, 2, 3].map((i) => (
                  <KpiCardSkeleton key={i} />
                ))}
              </KpiRow>
            }
          >
            <KpiRow count={4}>
              {(roiStats ?? []).map((kpi) => (
                <KpiCard key={kpi.key} kpi={kpi} />
              ))}
            </KpiRow>
          </Deferred>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="mb-4 flex items-center gap-2 text-heading font-semibold text-fg">
              <TrendingUp className="h-4 w-4 text-accent-text" />
              {t.monthly}
            </h2>
            {/* Fixed 224px box (internal scroll): the number of months varies, the box does not. */}
            <div className="h-56 overflow-y-auto">
              <Deferred
                data="roiEvolution"
                fallback={
                  <ul aria-hidden="true" className="space-y-3">
                    {[0, 1, 2, 3, 4].map((i) => (
                      <li key={i} className="space-y-2">
                        <Skeleton className="h-3 w-24" />
                        <Skeleton className="h-2 w-full" />
                      </li>
                    ))}
                  </ul>
                }
              >
                <EvolutionMensuelle evolution={roiEvolution ?? []} />
              </Deferred>
            </div>
          </div>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.byDomain}</h2>
            {/* 168px reserved: the three domain cards render at this height on desktop. */}
            <div className="min-h-42">
              <Deferred
                data="roiDomaines"
                fallback={
                  <div aria-hidden="true" className="grid h-42 grid-cols-1 gap-4 sm:grid-cols-3">
                    {[0, 1, 2].map((i) => (
                      <Skeleton key={i} className="h-full rounded-md" />
                    ))}
                  </div>
                }
              >
                <DomaineKpis domaines={roiDomaines} />
              </Deferred>
            </div>
          </div>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.gains}</h2>
            <Deferred
              data="roiGains"
              fallback={
                <ul className="space-y-3 animate-pulse">
                  {[0, 1, 2, 3].map((i) => (
                    <li key={i} className="h-10 rounded-sm bg-hover" />
                  ))}
                </ul>
              }
            >
              <GainsDetailles gains={roiGains ?? []} />
            </Deferred>
          </div>
        </AppLayout>
  );
}

function EvolutionMensuelle({ evolution }) {
  const t = useT(roiDict);
  const { locale } = useLanguage();

  if (evolution.length === 0) {
    return <p className="text-body text-fg-muted">{t.noMonth}</p>;
  }

  const max = Math.max(...evolution.map((m) => m.total), 1);

  return (
    <ul className="space-y-3">
      {evolution.map((mois, i) => (
        <li key={mois.mois}>
          <div className="flex items-center justify-between text-body mb-1">
            <span className="text-fg-secondary">{mois.mois}</span>
            <span className="font-medium text-fg">{mois.total.toLocaleString(locale)} {t.dh}</span>
          </div>
          <div className="h-2 rounded-sm bg-hover overflow-hidden">
            <div
              className={`h-full rounded-sm ${barColors[i % barColors.length]}`}
              style={{ width: `${Math.max(2, (mois.total / max) * 100)}%` }}
            />
          </div>
        </li>
      ))}
    </ul>
  );
}

function DomaineKpis({ domaines }) {
  const t = useT(roiDict);
  const common = useT(dashboardDict);
  if (!domaines) return null;
  const { achats, transport, entrepot } = domaines;

  return (
    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div className="rounded-md border border-line p-4">
        <h3 className="flex items-center gap-2 text-meta font-semibold uppercase text-fg-muted mb-3">
          <ShoppingCart className="h-3.5 w-3.5" />
          {t.purchasing}
        </h3>
        <dl className="space-y-2 text-body">
          <Ligne label={t.announcedLead} valeur={achats.delaiAnnonceMoyenJours !== null ? `${achats.delaiAnnonceMoyenJours.toFixed(1)} ${t.days}` : null} />
          <Ligne label={t.actualLead} valeur={achats.delaiConstateMoyenJours !== null ? `${achats.delaiConstateMoyenJours} ${t.days}` : null} />
          <Ligne label={t.urgentRate} valeur={achats.tauxCommandesUrgentesPourcentage !== null ? `${achats.tauxCommandesUrgentesPourcentage}%` : null} />
          <Ligne label={t.priceTrend} valeur={null} raison={!achats.evolutionPrixAchatDisponible ? achats.evolutionPrixAchatRaison : null} />
        </dl>
      </div>

      <div className="rounded-md border border-line p-4">
        <h3 className="flex items-center gap-2 text-meta font-semibold uppercase text-fg-muted mb-3">
          <Truck className="h-3.5 w-3.5" />
          {t.transport}
        </h3>
        <dl className="space-y-2 text-body">
          <Ligne label={t.deliveries30} valeur={String(transport.nombreLivraisons)} />
          <Ligne label={t.avgFill} valeur={transport.tauxRemplissageMoyenPourcentage !== null ? `${transport.tauxRemplissageMoyenPourcentage}%` : null} />
          <Ligne label={t.costPerDelivery} valeur={transport.coutParLivraisonDh !== null ? tr(common, transport.coutParLivraisonDh) : null} />
          <Ligne label={t.totalCost30} valeur={transport.coutTotalDh !== null ? tr(common, transport.coutTotalDh) : null} />
        </dl>
      </div>

      <div className="rounded-md border border-line p-4">
        <h3 className="flex items-center gap-2 text-meta font-semibold uppercase text-fg-muted mb-3">
          <Warehouse className="h-3.5 w-3.5" />
          {t.warehouse}
        </h3>
        {entrepot.disponible ? (
          <dl className="space-y-2 text-body">
            <Ligne label={t.timePerLine} valeur={entrepot.tempsMoyenParLigneLabel} />
            <Ligne label={t.timePerOrder} valeur={entrepot.tempsMoyenParCommandeLabel} />
            <Ligne label={t.sessions90} valeur={String(entrepot.nombreSessions)} />
          </dl>
        ) : (
          <p className="text-body text-fg-muted">{entrepot.raison}</p>
        )}
      </div>
    </div>
  );
}

function Ligne({ label, valeur, raison }) {
  const t = useT(roiDict);

  return (
    <div className="flex items-start justify-between gap-3">
      <dt className="text-fg-muted">{label}</dt>
      {valeur !== null ? (
        <dd className="font-medium text-fg text-end">{valeur}</dd>
      ) : (
        <dd className="text-end text-label text-fg-muted" title={raison ?? undefined}>
          {t.unavailable}
        </dd>
      )}
    </div>
  );
}

function GainsDetailles({ gains }) {
  const t = useT(roiDict);
  const common = useT(dashboardDict);

  if (gains.length === 0) {
    return <p className="text-body text-fg-muted">{t.noGains}</p>;
  }

  return (
    <ul className="divide-y divide-line-subtle">
      {gains.map((gain) => (
        <li key={gain.id} className="py-3 flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
          <div className="flex-1 pe-4">
            <p className="text-body font-medium text-fg">
              {tr(common, gain.type)} — {gain.periode}
              <span className="ms-2 text-label font-normal text-fg-muted">{tr(common, gain.confiance)}</span>
            </p>
            <p className="text-label text-fg-muted">{tr(common, gain.methode)}</p>
            {gain.sourceUrl ? (
              <a href={gain.sourceUrl} className="text-label text-accent-text hover:underline">
                {gain.source}
              </a>
            ) : (
              <span className="text-label text-fg-muted">{gain.source}</span>
            )}
          </div>
          <span className="shrink-0 text-body font-semibold text-fg">{tr(common, gain.montant)}</span>
        </li>
      ))}
    </ul>
  );
}
