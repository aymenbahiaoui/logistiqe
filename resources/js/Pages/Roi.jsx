import { useState } from "react";
import { Deferred } from "@inertiajs/react";
import { X, TrendingUp, ShoppingCart, Truck, Warehouse } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import KpiCard from "../components/logistics-dashboard/KpiCard";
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
const barColors = ["bg-blue-800", "bg-blue-800/70", "bg-blue-800/50", "bg-blue-800/30", "bg-slate-400", "bg-slate-300"];

export default function Roi({ roiStats, roiEvolution, roiGains, roiDomaines }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const t = useT(roiDict);
  const common = useT(dashboardDict);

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
              aria-label={common.closeMenu}
              className="absolute top-3 start-[212px] rounded-lg bg-white p-2 text-slate-600 shadow-lg dark:bg-navy-800 dark:text-slate-300"
            >
              <X className="h-4 w-4" />
            </button>
          </div>
        )}

        <main scroll-region="" className="flex-1 overflow-y-auto p-4 space-y-4">
          <div>
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.title}</h1>
            <p className="text-sm text-slate-500 dark:text-slate-400">{t.subtitle}</p>
          </div>

          <Deferred
            data="roiStats"
            fallback={
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {[0, 1, 2, 3].map((i) => (
                  <KpiCardSkeleton key={i} />
                ))}
              </div>
            }
          >
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              {(roiStats ?? []).map((kpi) => (
                <KpiCard key={kpi.key} kpi={kpi} />
              ))}
            </div>
          </Deferred>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white mb-4">
              <TrendingUp className="h-4 w-4 text-brand-500" />
              {t.monthly}
            </h2>
            <Deferred
              data="roiEvolution"
              fallback={
                <ul className="space-y-3 animate-pulse">
                  {[0, 1, 2].map((i) => (
                    <li key={i}>
                      <div className="h-3 w-24 rounded bg-slate-200 dark:bg-white/10 mb-1" />
                      <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10" />
                    </li>
                  ))}
                </ul>
              }
            >
              <EvolutionMensuelle evolution={roiEvolution ?? []} />
            </Deferred>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.byDomain}</h2>
            <Deferred
              data="roiDomaines"
              fallback={<div className="h-24 animate-pulse rounded-xl bg-slate-100 dark:bg-white/10" />}
            >
              <DomaineKpis domaines={roiDomaines} />
            </Deferred>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.gains}</h2>
            <Deferred
              data="roiGains"
              fallback={
                <ul className="space-y-3 animate-pulse">
                  {[0, 1, 2, 3].map((i) => (
                    <li key={i} className="h-10 rounded-lg bg-slate-100 dark:bg-white/10" />
                  ))}
                </ul>
              }
            >
              <GainsDetailles gains={roiGains ?? []} />
            </Deferred>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}

function EvolutionMensuelle({ evolution }) {
  const t = useT(roiDict);
  const { locale } = useLanguage();

  if (evolution.length === 0) {
    return <p className="text-sm text-slate-400 dark:text-slate-500">{t.noMonth}</p>;
  }

  const max = Math.max(...evolution.map((m) => m.total), 1);

  return (
    <ul className="space-y-3">
      {evolution.map((mois, i) => (
        <li key={mois.mois}>
          <div className="flex items-center justify-between text-sm mb-1">
            <span className="text-slate-600 dark:text-slate-300">{mois.mois}</span>
            <span className="font-medium text-slate-900 dark:text-white">{mois.total.toLocaleString(locale)} {t.dh}</span>
          </div>
          <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
            <div
              className={`h-full rounded-full ${barColors[i % barColors.length]}`}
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
      <div className="rounded-xl border border-slate-200 p-4 dark:border-white/10">
        <h3 className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-3">
          <ShoppingCart className="h-3.5 w-3.5" />
          {t.purchasing}
        </h3>
        <dl className="space-y-2 text-sm">
          <Ligne label={t.announcedLead} valeur={achats.delaiAnnonceMoyenJours !== null ? `${achats.delaiAnnonceMoyenJours.toFixed(1)} ${t.days}` : null} />
          <Ligne label={t.actualLead} valeur={achats.delaiConstateMoyenJours !== null ? `${achats.delaiConstateMoyenJours} ${t.days}` : null} />
          <Ligne label={t.urgentRate} valeur={achats.tauxCommandesUrgentesPourcentage !== null ? `${achats.tauxCommandesUrgentesPourcentage}%` : null} />
          <Ligne label={t.priceTrend} valeur={null} raison={!achats.evolutionPrixAchatDisponible ? achats.evolutionPrixAchatRaison : null} />
        </dl>
      </div>

      <div className="rounded-xl border border-slate-200 p-4 dark:border-white/10">
        <h3 className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-3">
          <Truck className="h-3.5 w-3.5" />
          {t.transport}
        </h3>
        <dl className="space-y-2 text-sm">
          <Ligne label={t.deliveries30} valeur={String(transport.nombreLivraisons)} />
          <Ligne label={t.avgFill} valeur={transport.tauxRemplissageMoyenPourcentage !== null ? `${transport.tauxRemplissageMoyenPourcentage}%` : null} />
          <Ligne label={t.costPerDelivery} valeur={transport.coutParLivraisonDh !== null ? tr(common, transport.coutParLivraisonDh) : null} />
          <Ligne label={t.totalCost30} valeur={transport.coutTotalDh !== null ? tr(common, transport.coutTotalDh) : null} />
        </dl>
      </div>

      <div className="rounded-xl border border-slate-200 p-4 dark:border-white/10">
        <h3 className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-3">
          <Warehouse className="h-3.5 w-3.5" />
          {t.warehouse}
        </h3>
        {entrepot.disponible ? (
          <dl className="space-y-2 text-sm">
            <Ligne label={t.timePerLine} valeur={entrepot.tempsMoyenParLigneLabel} />
            <Ligne label={t.timePerOrder} valeur={entrepot.tempsMoyenParCommandeLabel} />
            <Ligne label={t.sessions90} valeur={String(entrepot.nombreSessions)} />
          </dl>
        ) : (
          <p className="text-[13px] text-slate-400 dark:text-slate-500">{entrepot.raison}</p>
        )}
      </div>
    </div>
  );
}

function Ligne({ label, valeur, raison }) {
  const t = useT(roiDict);

  return (
    <div className="flex items-start justify-between gap-3">
      <dt className="text-slate-500 dark:text-slate-400">{label}</dt>
      {valeur !== null ? (
        <dd className="font-medium text-slate-900 dark:text-white text-end">{valeur}</dd>
      ) : (
        <dd className="text-end text-[11px] text-slate-400 dark:text-slate-500" title={raison ?? undefined}>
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
    return <p className="text-sm text-slate-400 dark:text-slate-500">{t.noGains}</p>;
  }

  return (
    <ul className="divide-y divide-slate-100 dark:divide-white/10">
      {gains.map((gain) => (
        <li key={gain.id} className="py-3 flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
          <div className="flex-1 pe-4">
            <p className="text-[13px] font-medium text-slate-800 dark:text-slate-100">
              {tr(common, gain.type)} — {gain.periode}
              <span className="ms-2 text-[11px] font-normal text-slate-400 dark:text-slate-500">{tr(common, gain.confiance)}</span>
            </p>
            <p className="text-[11px] text-slate-400 dark:text-slate-500">{tr(common, gain.methode)}</p>
            {gain.sourceUrl ? (
              <a href={gain.sourceUrl} className="text-[11px] text-brand-600 hover:underline dark:text-brand-400">
                {gain.source}
              </a>
            ) : (
              <span className="text-[11px] text-slate-400 dark:text-slate-500">{gain.source}</span>
            )}
          </div>
          <span className="shrink-0 text-sm font-semibold text-slate-900 dark:text-white">{tr(common, gain.montant)}</span>
        </li>
      ))}
    </ul>
  );
}
