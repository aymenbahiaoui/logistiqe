import { useState } from "react";
import { useForm, Deferred } from "@inertiajs/react";
import { ChevronUp, ChevronDown, Printer, PackageSearch } from "lucide-react";
import AppLayout from "../components/layout/AppLayout";
import KpiCard, { KpiRow } from "../components/logistics-dashboard/KpiCard";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import PageHeader from "../components/ui/PageHeader";
import Panel from "../components/ui/Panel";
import Button, { IconButton } from "../components/ui/Button";
import Input, { Field, FieldError } from "../components/ui/Input";
import Skeleton from "../components/ui/Skeleton";
import { StatusChip, StatusDot } from "../components/ui/Chip";
import { Table, Th, Tr, Td } from "../components/ui/table/Table";
import { toneClasses, toneFor, toneForColor } from "../components/ui/status";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { livraisonsDict } from "../i18n/pages/livraisons";

/**
 * "Livraisons" page — /livraisons (App\Http\Controllers\DeliveryController).
 *
 * KPI row; all deliveries; planning (pending orders per zone + "Planifier",
 * useForm post); round detail with per-stop tracking (picking start/end,
 * delivered / not delivered / postponed with a reason, manual route order
 * via move up/down — useForm posts, preserveScroll); cost per zone
 * (deferred prop). FlashBanner shows each mutation's outcome as a toast.
 */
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
  const t = useT(livraisonsDict);
  const d = useT(dashboardDict);

  const planifierForm = useForm({ date_livraison: aujourdhui });

  const planifier = (e) => {
    e.preventDefault();
    planifierForm.post(route("livraisons.planifier"), { preserveScroll: true, preserveState: true });
  };

  return (
    <AppLayout>
      <FlashBanner />

      <PageHeader title={t.title} description={t.subtitle} />

      <KpiRow count={deliveryStats.length}>
        {deliveryStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </KpiRow>

      <Panel flush title={t.all}>
        <ul className="divide-y divide-line-subtle">
          {deliveriesFull.map((s) => {
            const tone = toneForColor(s.statusColor);
            return (
              <li key={s.ref} className="flex items-center gap-3 px-4 py-3 transition-colors duration-150 hover:bg-hover">
                <div className="min-w-0 flex-1">
                  <p className="truncate text-body text-fg">
                    <span className="font-mono text-meta font-medium">{s.ref}</span> · {s.route}
                  </p>
                  <p className="num text-meta text-fg-muted">{s.date}</p>
                </div>
                <span className={`flex shrink-0 items-center gap-1.5 text-meta font-medium ${toneClasses(tone).text}`}>
                  <StatusDot tone={tone} />
                  {tr(d, s.status)}
                </span>
              </li>
            );
          })}
          {deliveriesFull.length === 0 && <li className="px-4 py-10 text-center text-body text-fg-muted">{t.none}</li>}
        </ul>
      </Panel>

      {/* Planification (Agent Transport, version standard) */}
      <Panel flush title={t.planning} description={t.planningHint}>
        <Table>
          <thead>
            <tr>
              <Th>{t.zone}</Th>
              <Th align="end">{t.pendingOrders}</Th>
              <Th align="end">{t.totalQty}</Th>
            </tr>
          </thead>
          <tbody>
            {poolParZone.map((z) => (
              <Tr key={z.zone}>
                <Td>{z.zone}</Td>
                <Td numeric>{z.nombreCommandes}</Td>
                <Td numeric>{z.quantiteTotale}</Td>
              </Tr>
            ))}
            {poolParZone.length === 0 && (
              <tr>
                <td colSpan={3} className="px-4 py-6 text-center text-body text-fg-muted">
                  {t.noPending}
                </td>
              </tr>
            )}
          </tbody>
        </Table>

        <div className="space-y-3 border-t border-line-subtle p-4">
          <p className="text-meta text-fg-muted">{t.vehiclesAvail(vehicules.length)}</p>
          <form onSubmit={planifier} className="flex flex-wrap items-end gap-2">
            <Field label={t.deliveryDate} error={planifierForm.errors.date_livraison} className="w-48">
              {(ids) => (
                <Input
                  {...ids}
                  size="sm"
                  type="date"
                  value={planifierForm.data.date_livraison}
                  onChange={(e) => planifierForm.setData("date_livraison", e.target.value)}
                />
              )}
            </Field>
            <Button type="submit" variant="primary" size="sm" disabled={planifierForm.processing}>
              {t.plan}
            </Button>
          </form>
        </div>
      </Panel>

      {/* Détail des tournées + suivi */}
      <Panel title={t.detail}>
        <div className="space-y-4">
          {tournees.map((tn) => (
            <Tournee key={tn.id} tournee={tn} deliveryLineStatusLabels={deliveryLineStatusLabels} />
          ))}
          {tournees.length === 0 && <p className="py-6 text-center text-body text-fg-muted">{t.noRound}</p>}
        </div>
      </Panel>

      {/* Coût par zone */}
      <Panel flush title={t.costByZone} description={t.costHint}>
        <Deferred
          data="coutParZone"
          fallback={
            <div aria-hidden="true">
              <div className="h-8 border-b border-line" />
              {[0, 1, 2].map((i) => (
                <div key={i} className="flex h-10 items-center gap-4 border-b border-line-subtle px-4">
                  <Skeleton className="h-3 w-32" />
                  <Skeleton className="ms-auto h-3 w-16" />
                  <Skeleton className="h-3 w-20" />
                  <Skeleton className="h-3 w-20" />
                </div>
              ))}
            </div>
          }
        >
          <CoutParZone lignes={coutParZone ?? []} />
        </Deferred>
      </Panel>
    </AppLayout>
  );
}

function CoutParZone({ lignes }) {
  const t = useT(livraisonsDict);
  const { locale } = useLanguage();

  return (
    <Table>
      <thead>
        <tr>
          <Th>{t.zone}</Th>
          <Th align="end">{t.deliveries}</Th>
          <Th align="end">{t.totalCost}</Th>
          <Th align="end">{t.avgCost}</Th>
        </tr>
      </thead>
      <tbody>
        {lignes.map((l) => (
          <Tr key={l.zone}>
            <Td>{l.zone}</Td>
            <Td numeric>{l.nombreLivraisons}</Td>
            <Td numeric>
              {l.coutTotalDh.toLocaleString(locale)} {t.dh}
            </Td>
            <Td numeric>
              {l.coutMoyenParLivraisonDh.toLocaleString(locale)} {t.dh}
            </Td>
          </Tr>
        ))}
        {lignes.length === 0 && (
          <tr>
            <td colSpan={4} className="px-4 py-6 text-center text-body text-fg-muted">
              {t.noCost}
            </td>
          </tr>
        )}
      </tbody>
    </Table>
  );
}

function Tournee({ tournee, deliveryLineStatusLabels }) {
  const t = useT(livraisonsDict);
  const { locale } = useLanguage();
  const demarrerForm = useForm({});
  const terminerForm = useForm({});

  const demarrer = () => demarrerForm.post(route("livraisons.picking.demarrer", tournee.id), { preserveScroll: true, preserveState: true });
  const terminer = () => terminerForm.post(route("livraisons.picking.terminer", tournee.id), { preserveScroll: true, preserveState: true });

  return (
    <section className="rounded-md border border-line">
      <header className="flex flex-wrap items-start justify-between gap-3 border-b border-line-subtle bg-raised px-4 py-3">
        <div className="min-w-0 space-y-1">
          <p className="text-body font-medium text-fg">
            <span className="font-mono">{tournee.ref}</span> · {tournee.vehicleNom} · {tournee.zoneNom}
          </p>
          <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-meta text-fg-muted">
            <span className="num">{tournee.date}</span>
            <span className="num">
              {t.fill} : {tournee.tauxRemplissage.toLocaleString(locale, { maximumFractionDigits: 1 })} % ({tournee.quantiteTotale} / {tournee.capacite})
            </span>
            {tournee.pickingEnCours && (
              <span className="inline-flex items-center gap-1 font-medium text-warning">
                <PackageSearch aria-hidden="true" className="h-3.5 w-3.5" />
                {t.pickingOn}
              </span>
            )}
            {!tournee.pickingEnCours && tournee.pickingDerniereDureeLabel && (
              <span>
                {t.lastPicking} : {tournee.pickingDerniereDureeLabel}
              </span>
            )}
            <span className="num">
              {tournee.coutDh !== null
                ? t.estCostValue(
                    tournee.coutDh.toLocaleString(locale, { maximumFractionDigits: 0 }),
                    tournee.coutDistanceKm.toLocaleString(locale, { maximumFractionDigits: 1 })
                  )
                : t.estCostNA}
            </span>
          </p>
        </div>
        <div className="flex items-center gap-2">
          {tournee.pickingEnCours ? (
            <Button size="sm" onClick={terminer} disabled={terminerForm.processing}>
              <PackageSearch aria-hidden="true" className="h-4 w-4" />
              {t.endPicking}
            </Button>
          ) : (
            <Button size="sm" onClick={demarrer} disabled={demarrerForm.processing}>
              <PackageSearch aria-hidden="true" className="h-4 w-4" />
              {t.startPicking}
            </Button>
          )}
          <Button as="a" size="sm" href={route("livraisons.feuille-de-route", tournee.id)} target="_blank" rel="noreferrer">
            <Printer aria-hidden="true" className="h-4 w-4" />
            {t.routeSheet}
          </Button>
        </div>
      </header>

      <Table>
        <thead>
          <tr>
            <Th className="w-16">{t.order}</Th>
            <Th>{t.customer}</Th>
            <Th>{t.city}</Th>
            <Th align="end">{t.qty}</Th>
            <Th>{t.status}</Th>
            <Th align="end">{t.actions}</Th>
          </tr>
        </thead>
        <tbody>
          {tournee.lines.map((ligne) => (
            <LigneRow key={ligne.id} ligne={ligne} deliveryLineStatusLabels={deliveryLineStatusLabels} />
          ))}
          {tournee.lines.length === 0 && (
            <tr>
              <td colSpan={6} className="px-4 py-6 text-center text-body text-fg-muted">
                {t.noStop}
              </td>
            </tr>
          )}
        </tbody>
      </Table>
    </section>
  );
}

function LigneRow({ ligne, deliveryLineStatusLabels }) {
  const [motifOuvert, setMotifOuvert] = useState(null);
  const t = useT(livraisonsDict);
  const d = useT(dashboardDict);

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
      preserveScroll: true, preserveState: true,
      onSuccess: () => setMotifOuvert(null),
    });
  };

  const monter = () => monterForm.post(route("livraisons.lignes.monter", ligne.id), { preserveScroll: true, preserveState: true });
  const descendre = () => descendreForm.post(route("livraisons.lignes.descendre", ligne.id), { preserveScroll: true, preserveState: true });

  return (
    <>
      <Tr>
        <Td numeric className="text-start text-fg-muted">
          {ligne.ordre}
        </Td>
        <Td className="whitespace-nowrap">{ligne.customerNom}</Td>
        <Td className="whitespace-nowrap text-fg-secondary">{ligne.ville}</Td>
        <Td numeric>{ligne.quantite ?? "—"}</Td>
        <Td>
          <StatusChip tone={toneFor("deliveryLine", ligne.statut)}>{tr(d, deliveryLineStatusLabels[ligne.statut])}</StatusChip>
          {ligne.motif && <div className="mt-0.5 text-meta text-fg-muted">{ligne.motif}</div>}
        </Td>
        <Td align="end">
          <div className="flex flex-nowrap items-center justify-end gap-1">
            <IconButton size="sm" variant="ghost" onClick={monter} aria-label={t.up}>
              <ChevronUp className="h-4 w-4" />
            </IconButton>
            <IconButton size="sm" variant="ghost" onClick={descendre} aria-label={t.down}>
              <ChevronDown className="h-4 w-4" />
            </IconButton>
            <Button size="xs" variant="primary" onClick={marquer("livree")} disabled={marquerForm.processing}>
              {t.delivered}
            </Button>
            <Button size="xs" onClick={marquer("non_livree")}>
              {t.notDelivered}
            </Button>
            <Button size="xs" onClick={marquer("reportee")}>
              {t.postponed}
            </Button>
          </div>
        </Td>
      </Tr>
      {motifOuvert && (
        <tr>
          <td colSpan={6} className="border-b border-line-subtle bg-raised px-4 py-3">
            <form onSubmit={marquer(motifOuvert)} className="flex flex-wrap items-start gap-2">
              <div>
                <Input
                  size="sm"
                  value={marquerForm.data.motif}
                  onChange={(e) => marquerForm.setData("motif", e.target.value)}
                  placeholder={motifOuvert === "non_livree" ? t.reasonNot : t.reasonPost}
                  invalid={Boolean(marquerForm.errors.motif)}
                  className="w-64"
                />
                <FieldError>{marquerForm.errors.motif}</FieldError>
              </div>
              <Button type="submit" size="sm" variant="primary" disabled={marquerForm.processing}>
                {t.confirm}
              </Button>
              <Button size="sm" onClick={() => setMotifOuvert(null)}>
                {t.cancel}
              </Button>
            </form>
          </td>
        </tr>
      )}
    </>
  );
}
