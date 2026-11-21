import { router, useForm } from "@inertiajs/react";
import { PackageSearch } from "lucide-react";
import AppLayout from "../components/layout/AppLayout";
import KpiCard, { KpiRow } from "../components/logistics-dashboard/KpiCard";
import PageHeader from "../components/ui/PageHeader";
import Panel from "../components/ui/Panel";
import Button from "../components/ui/Button";
import Select from "../components/ui/Select";
import SegmentedControl from "../components/ui/SegmentedControl";
import EmptyState from "../components/ui/EmptyState";
import { StatusChip } from "../components/ui/Chip";
import DataTable from "../components/ui/table/DataTable";
import { toneFor } from "../components/ui/status";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { commonDict } from "../i18n/pages/common";
import { stockDict } from "../i18n/pages/stock";

// Row edge for the statuses an operator must act on (status chip carries the word).
const ROW_TONE = { risque_rupture: "danger", dlc_proche: "danger", stock_faible: "warning" };

/**
 * "Stocks" page (Agent Stock) — /stock
 * (App\Http\Controllers\StockClassificationController).
 *
 * KPI row, then the inventory table: server-side filters (statut segmented
 * control, gamme / fournisseur / zone selects, each a real Inertia visit via
 * router.get, never client-side filtering) and one row per SKU with the
 * costed order proposal for RisqueRupture rows and its "Accepter" action
 * (useForm post to stock.accepter-proposition). "Recalculer le classement"
 * posts to stock.recalculer.
 */
export default function Stock({ stockStats, stockItems, stockStatusLabels, filtres, filtreOptions }) {
  const recalculerForm = useForm({});
  const t = useT(stockDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);
  const { locale } = useLanguage();

  const appliquerFiltre = (cle, valeur) => {
    router.get(
      route("stock.index"),
      { ...filtres, [cle]: valeur || undefined },
      { preserveState: true, preserveScroll: true, replace: true }
    );
  };

  const recalculer = (e) => {
    e.preventDefault();
    recalculerForm.post(route("stock.recalculer"), { preserveScroll: true });
  };

  const isFiltered = Boolean(filtres.statut || filtres.gamme || filtres.fournisseur || filtres.zone);
  const emptyState = <EmptyState icon={PackageSearch}>{t.empty}</EmptyState>;

  const columns = [
    {
      id: "sku",
      header: <>SKU</>,
      pin: true,
      sortValue: (item) => item.sku,
      cell: (item) => <span className="whitespace-nowrap font-mono text-meta text-fg-secondary">{item.sku}</span>,
    },
    {
      id: "product",
      header: c.product,
      sortValue: (item) => item.product,
      cell: (item) => (
        <span title={item.product} className="block max-w-60 truncate">
          {item.product}
        </span>
      ),
    },
    {
      id: "status",
      header: c.status,
      cell: (item) => (
        <StatusChip tone={toneFor("stock", item.status)}>{tr(d, stockStatusLabels[item.status])}</StatusChip>
      ),
    },
    {
      id: "stock",
      header: t.stock,
      numeric: true,
      sortValue: (item) => item.stock,
      cell: (item) => <span className="font-medium">{item.stock.toLocaleString(locale)}</span>,
    },
    {
      id: "warehouse",
      header: c.warehouse,
      // Multi-location strings can be long: capped, full text on hover.
      cell: (item) => (
        <span title={item.warehouse} className="block max-w-56 truncate text-fg-secondary">
          {item.warehouse}
        </span>
      ),
    },
    {
      id: "proposal",
      header: t.proposal,
      align: "end",
      cell: (item) => <PropositionCell item={item} />,
    },
  ];

  return (
    <AppLayout>
      <PageHeader
        title={t.title}
        description={t.subtitle}
        actions={
          <Button variant="primary" onClick={recalculer} disabled={recalculerForm.processing}>
            {t.recalc}
          </Button>
        }
      />

      <KpiRow count={stockStats.length}>
        {stockStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </KpiRow>

      <Panel flush title={t.inventory}>
        <DataTable
          id="stock-inventory"
          columns={columns}
          rows={stockItems}
          rowKey={(item) => item.sku}
          rowTone={(item) => ROW_TONE[item.status]}
          emptyState={emptyState}
          filteredEmptyState={emptyState}
          isFiltered={isFiltered}
          toolbar={
            <>
              <SegmentedControl
                value={filtres.statut || ""}
                onChange={(v) => appliquerFiltre("statut", v)}
                options={[
                  { value: "", label: c.all },
                  ...filtreOptions.statuts.map((s) => ({ value: s.value, label: tr(d, s.label) })),
                ]}
              />
              <Select size="sm" wrapperClassName="w-44" value={filtres.gamme || ""} onChange={(e) => appliquerFiltre("gamme", e.target.value)}>
                <option value="">{t.allRanges}</option>
                {filtreOptions.gammes.map((g) => (
                  <option key={g} value={g}>
                    {g}
                  </option>
                ))}
              </Select>
              <Select size="sm" wrapperClassName="w-48" value={filtres.fournisseur || ""} onChange={(e) => appliquerFiltre("fournisseur", e.target.value)}>
                <option value="">{t.allSuppliers}</option>
                {filtreOptions.fournisseurs.map((f) => (
                  <option key={f.id} value={f.id}>
                    {f.nom}
                  </option>
                ))}
              </Select>
              <Select size="sm" wrapperClassName="w-44" value={filtres.zone || ""} onChange={(e) => appliquerFiltre("zone", e.target.value)}>
                <option value="">{t.allZones}</option>
                {filtreOptions.zones.map((z) => (
                  <option key={z.id} value={z.id}>
                    {z.nom}
                  </option>
                ))}
              </Select>
            </>
          }
        />
      </Panel>
    </AppLayout>
  );
}

/** Costed order proposal (RisqueRupture rows) and its "Accepter" action, on one line. */
function PropositionCell({ item }) {
  const form = useForm({});
  const t = useT(stockDict);
  const { locale } = useLanguage();

  const accepter = (e) => {
    e.preventDefault();
    form.post(route("stock.accepter-proposition", item.proposition.classificationId), { preserveScroll: true });
  };

  if (!item.proposition) {
    return <span className="text-fg-muted">—</span>;
  }

  return (
    <div className="flex items-center justify-end gap-3 whitespace-nowrap">
      {/* Capped width; the full proposal is copied into `title` from the rendered text. */}
      <span
        ref={(el) => {
          if (el) el.title = el.textContent;
        }}
        className="num block max-w-72 truncate text-meta text-fg-secondary"
      >
        {item.proposition.quantiteSuggeree !== null ? item.proposition.quantiteSuggeree.toLocaleString(locale) : "—"} {t.unit}
        {item.proposition.echeance ? t.before(item.proposition.echeance) : ""}
        {item.proposition.fournisseurNom ? ` · ${item.proposition.fournisseurNom}` : ""}
        {item.proposition.coutEstime !== null ? ` · ${item.proposition.coutEstime.toLocaleString(locale)} €` : ""}
      </span>
      <Button size="xs" variant="primary" onClick={accepter} disabled={form.processing}>
        {t.accept}
      </Button>
    </div>
  );
}
