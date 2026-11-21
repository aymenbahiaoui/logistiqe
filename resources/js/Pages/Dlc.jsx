
import AppLayout from "../components/layout/AppLayout";
import { Table, Th, Td } from "../components/ui/table/Table";
import PageHeader from "../components/ui/PageHeader";
import { chipClass, iconClass, toneClasses, toneFor, toneForColor } from "../components/ui/status";
import KpiCard, { KpiRow } from "../components/logistics-dashboard/KpiCard";

import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { dlcDict } from "../i18n/pages/dlc";

// Reuses the exact same 4 badge hues already established by
// resources/js/Pages/Stock.jsx's `statusStyles` (emerald/amber/red/blue) —
// no prior mock exists for this brand-new page (confirmed against
// docs/frontend-inventory.md), so per CLAUDE.md's fallback convention the
// closest sibling's exact classes are copied verbatim rather than
// inventing a new visual style. Destockage and Liquidation both double up
// on red (both are "will not clear in time without action" situations),
// the same doubling-up precedent Stock.jsx itself already sets for its own
// extra statuses beyond the original ok/low/critical mock.

/**
 * "Suivi DLC" page — /dlc (App\Http\Controllers\DlcController). Brand-new
 * page: no prior mock screen exists for a DLC/expiry tracking view (checked
 * against docs/frontend-inventory.md before writing this), so this is
 * newly-commissioned UI, not a modification of frozen design — per
 * CLAUDE.md's own carve-out for that case.
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) and the
 * KPI-grid + table layout below are copied verbatim from
 * resources/js/Pages/Stock.jsx (itself following the same shell precedent
 * from Forecast.jsx / LogisticsDashboard.jsx) — the closest conceptual
 * sibling (same "inventory health table with a KPI header row" shape),
 * with only the columns adapted to this module's data: lot, DLC, jours
 * restants, quantité/valeur à risque, niveau d'escalade, action
 * recommandée, in place of Stock.jsx's warehouse/stock/proposition columns.
 */
export default function Dlc({ dlcStats, dlcLots, dlcEscalationLabels }) {
  const t = useT(dlcDict);

  return (
    <AppLayout>
          <div className="flex flex-wrap items-start justify-between gap-3">
            <PageHeader title={t.title} description={t.subtitle} />
          </div>

          <KpiRow count={dlcStats.length}>
            {dlcStats.map((kpi) => (
              <KpiCard key={kpi.key} kpi={kpi} />
            ))}
          </KpiRow>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.atRisk}</h2>
            <div className="overflow-x-auto">
              <Table inset>
                <thead>
                  <tr>
                    <Th>SKU</Th>
                    <Th>{t.product}</Th>
                    <Th>{t.lot}</Th>
                    <Th>{t.dlc}</Th>
                    <Th align="end">{t.daysLeft}</Th>
                    <Th align="end">{t.qtyAtRisk}</Th>
                    <Th align="end">{t.valueAtRisk}</Th>
                    <Th align="end">{t.level}</Th>
                    <Th>{t.action}</Th>
                  </tr>
                </thead>
                <tbody>
                  {dlcLots.map((lot) => (
                    <DlcRow key={lot.id} lot={lot} dlcEscalationLabels={dlcEscalationLabels} />
                  ))}
                  {dlcLots.length === 0 && (
                    <tr>
                      <Td colSpan={9} className="py-10 text-center text-fg-muted">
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

function DlcRow({ lot, dlcEscalationLabels }) {
  const { locale } = useLanguage();
  const d = useT(dashboardDict);

  return (
    <tr className="hover:bg-hover transition-colors duration-150">
      <Td className="text-fg-muted whitespace-nowrap">{lot.sku}</Td>
      <Td className="whitespace-nowrap text-fg-secondary">{lot.product}</Td>
      <Td className="text-fg-muted whitespace-nowrap">{lot.lot}</Td>
      <Td className="text-fg-muted whitespace-nowrap">{lot.dlc}</Td>
      <Td className="text-end font-medium text-fg whitespace-nowrap">
        {lot.joursRestants}
      </Td>
      <Td className="text-end text-fg-secondary whitespace-nowrap">
        {lot.quantiteNonEcoulee.toLocaleString(locale)}
      </Td>
      <Td className="text-end font-medium text-fg whitespace-nowrap">
        {lot.valeurARisque.toLocaleString(locale)} €
      </Td>
      <Td className="text-end">
        <span
          className={chipClass(toneFor("dlcEscalation", lot.niveauEscalade))}
        >
          {tr(d, dlcEscalationLabels[lot.niveauEscalade])}
        </span>
      </Td>
      <Td className="text-fg-muted max-w-xs">{tr(d, lot.actionRecommandee)}</Td>
    </tr>
  );
}
