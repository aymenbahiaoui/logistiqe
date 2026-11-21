import { useState } from "react";
import AppLayout from "../components/layout/AppLayout";
import Skeleton from "../components/ui/Skeleton";
import { Table, Th, Td } from "../components/ui/table/Table";
import { IconButton, labelProps } from "../components/ui/Button";
import PageHeader from "../components/ui/PageHeader";
import { chipClass, iconClass, toneClasses, toneFor, toneForColor } from "../components/ui/status";
import { useForm, Deferred } from "@inertiajs/react";
import { Plus, ArrowRight, Pencil, Trash2 } from "lucide-react";
import FlashBanner from "../components/logistics-dashboard/FlashBanner";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { commonDict } from "../i18n/pages/common";
import { zonesDict } from "../i18n/pages/ops";

/**
 * "Zones de stockage" page — /zones-stockage
 * (App\Http\Controllers\StorageZoneController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/Stock.jsx / AlertsJournal.jsx.
 *
 * Per the StorageZoneController docblock, the grid below reuses
 * resources/js/components/logistics-dashboard/pages/WarehousesPage.jsx's
 * exact card-grid scaffolding verbatim (title/subtitle block + a responsive
 * `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4` of
 * `rounded-2xl border ... p-4 sm:p-5` cards, each with a header row + a
 * status-style pill), but the fields are limited to the real `StorageZone`
 * model's actual columns (nom, type/typeLabel, priorité) — WarehousesPage's
 * mock-only utilization %/staff headcount have no backing column here and
 * are dropped rather than fabricated, per CLAUDE.md. The pill's color
 * classes are the same `bg-*-100 text-*-700 dark:bg-*-500/15
 * dark:text-*-300` family already used by WarehousesPage/TransportPage for
 * status badges — no new color is introduced, just reused per `type` instead
 * of per status.
 *
 * Add/edit/delete reuse the exact inline-`useForm` convention already
 * established by Produits.jsx / Fournisseurs.jsx / AlertsJournal.jsx: a
 * toggle-open form (the add form as its own card above the grid; per-card
 * edit swaps the card's content for the same form), small red per-field
 * error text, the shared `rounded-full bg-brand-600 ...` submit-button
 * family, and a plain `window.confirm(...)` delete guard. `type` is a
 * `<select>` populated from the `typeOptions` prop the controller sends
 * (value/label pairs for the 4 StorageZoneType enum values).
 *
 * ## Agent Entrepôt — "Recommandations de réimplantation" section
 *
 * Added below the zones grid rather than as a separate page: it's a
 * "what should move where and why" list ABOUT these same zones (see
 * App\Services\Entrepot\ReimplantationRecommender), not a duplicate of the
 * CRUD grid above — genuinely new UI, not a modification of the frozen
 * zones-grid design. The table layout is copied verbatim from
 * resources/js/Pages/Dlc.jsx's "Lots à risque" table (closest sibling: a
 * ranked list of situations needing action), and the deferred-prop +
 * skeleton-fallback wiring (`<Deferred data="..." fallback={...}>`) is
 * copied verbatim from resources/js/Pages/Forecast.jsx's `demandChartData`
 * usage — this list is deferred (App\Http\Controllers\StorageZoneController)
 * because computing it scans the whole active-product portfolio.
 */
const inputClass =
  "h-8 rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

const primaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:pointer-events-none disabled:opacity-50";

const secondaryButtonClass =
  "inline-flex h-8 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:pointer-events-none disabled:opacity-50";


function ChampsZone({ form, typeOptions }) {
  const t = useT(zonesDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  return (
    <>
      <div>
        <input
          value={form.data.nom}
          onChange={(e) => form.setData("nom", e.target.value)}
          placeholder={c.name}
          className={`${inputClass} w-48`}
        />
        {form.errors.nom && <p className="text-label text-danger mt-1">{form.errors.nom}</p>}
      </div>
      <div>
        <select
          value={form.data.type}
          onChange={(e) => form.setData("type", e.target.value)}
          className={`${inputClass} w-40`}
        >
          <option value="">{t.type}</option>
          {typeOptions.map((opt) => (
            <option key={opt.value} value={opt.value}>
              {tr(d, opt.label)}
            </option>
          ))}
        </select>
        {form.errors.type && <p className="text-label text-danger mt-1">{form.errors.type}</p>}
      </div>
      <div>
        <input
          type="number"
          min="0"
          value={form.data.priorite}
          onChange={(e) => form.setData("priorite", e.target.value)}
          placeholder={t.priority}
          className={`${inputClass} w-28`}
        />
        {form.errors.priorite && <p className="text-label text-danger mt-1">{form.errors.priorite}</p>}
      </div>
    </>
  );
}

function formatDuree(secondes, locale, t) {
  if (secondes === null || secondes === undefined) return "—";
  if (secondes < 60) return `${secondes.toLocaleString(locale, { maximumFractionDigits: 0 })} ${t.sec}`;
  return `${(secondes / 60).toLocaleString(locale, { maximumFractionDigits: 1 })} ${t.min}`;
}

function KpiEntrepot({ kpi }) {
  const t = useT(zonesDict);
  const { locale } = useLanguage();
  const fmt = (s) => formatDuree(s, locale, t);

  if (!kpi || kpi.nombreSessions === 0) {
    return <p className="py-6 text-center text-fg-muted">{t.noSession}</p>;
  }

  return (
    <div className="space-y-4">
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div className="rounded-md border border-line p-3">
          <p className="label-caps text-fg-muted">{t.avgLine}</p>
          <p className="text-heading font-semibold text-fg">{fmt(kpi.tempsMoyenParLigneSecondes)}</p>
        </div>
        <div className="rounded-md border border-line p-3">
          <p className="label-caps text-fg-muted">{t.avgUnit}</p>
          <p className="text-heading font-semibold text-fg">{fmt(kpi.tempsMoyenParUniteSecondes)}</p>
        </div>
        <div className="rounded-md border border-line p-3">
          <p className="label-caps text-fg-muted">{t.avgOrder}</p>
          <p className="text-heading font-semibold text-fg">{fmt(kpi.tempsMoyenParCommandeSecondes)}</p>
        </div>
      </div>

      {kpi.zoneLaPlusLenteNom && (
        <p className="text-label text-warning">
          {t.signal(kpi.zoneLaPlusLenteNom, fmt(kpi.zoneLaPlusLenteTempsParLigneSecondes))}
        </p>
      )}

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <h3 className="text-meta font-semibold text-fg-secondary mb-2">{t.byPicker}</h3>
          <Table inset>
            <tbody>
              {kpi.parPreparateur.map((p, i) => (
                <tr key={`${p.nom}-${i}`} className="">
                  <Td className="text-fg-secondary">{p.nom}</Td>
                  <Td className="text-end text-fg-muted">{t.sessions(p.nombreSessions)}</Td>
                  <Td className="text-end text-fg-muted">{fmt(p.tempsMoyenParLigneSecondes)} {t.perLine}</Td>
                </tr>
              ))}
              {kpi.parPreparateur.length === 0 && (
                <tr>
                  <Td className="text-center text-fg-muted">{t.noData}</Td>
                </tr>
              )}
            </tbody>
          </Table>
        </div>
        <div>
          <h3 className="text-meta font-semibold text-fg-secondary mb-2">{t.byZone}</h3>
          <Table inset>
            <tbody>
              {kpi.parZone.map((z, i) => (
                <tr key={`${z.nom}-${i}`} className="">
                  <Td className="text-fg-secondary">{z.nom}</Td>
                  <Td className="text-end text-fg-muted">{t.sessions(z.nombreSessions)}</Td>
                  <Td className="text-end text-fg-muted">{fmt(z.tempsMoyenParLigneSecondes)} {t.perLine}</Td>
                </tr>
              ))}
              {kpi.parZone.length === 0 && (
                <tr>
                  <Td className="text-center text-fg-muted">{t.noData}</Td>
                </tr>
              )}
            </tbody>
          </Table>
        </div>
      </div>
    </div>
  );
}

export default function ZonesStockage({ zones, typeOptions, recommandationsReimplantation, kpiEntrepot }) {
  const [ajoutOuvert, setAjoutOuvert] = useState(false);
  const t = useT(zonesDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  const ajoutForm = useForm({
    nom: "",
    type: "",
    priorite: "",
  });

  const soumettreAjout = (e) => {
    e.preventDefault();
    ajoutForm.post(route("zones-stockage.store"), {
      preserveScroll: true,
      onSuccess: () => {
        ajoutForm.reset();
        setAjoutOuvert(false);
      },
    });
  };

  return (
    <AppLayout>
          <FlashBanner />

          <div className="flex flex-wrap items-start justify-between gap-3">
            <PageHeader title={t.title} description={t.subtitle} />
            <button
              onClick={() => setAjoutOuvert((o) => !o)}
              className="inline-flex items-center justify-center gap-2 rounded-sm bg-accent hover:bg-accent-hover px-4 py-2 text-meta font-semibold text-accent-fg transition-colors disabled:opacity-60 shrink-0"
            >
              <Plus className="h-3.5 w-3.5" />
              {t.add}
            </button>
          </div>

          {ajoutOuvert && (
            <div className="rounded-md border border-line bg-surface p-4">
              <h2 className="text-heading font-semibold text-fg mb-3">{t.newZone}</h2>
              <form onSubmit={soumettreAjout} className="flex flex-wrap items-start gap-2">
                <ChampsZone form={ajoutForm} typeOptions={typeOptions} />
                <div className="flex gap-2 pt-1">
                  <button type="submit" disabled={ajoutForm.processing} className={primaryButtonClass}>
                    {c.create}
                  </button>
                  <button type="button" onClick={() => setAjoutOuvert(false)} className={secondaryButtonClass}>
                    {c.cancel}
                  </button>
                </div>
              </form>
            </div>
          )}

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {zones.map((z) => (
              <ZoneCard key={z.id} zone={z} typeOptions={typeOptions} />
            ))}
            {zones.length === 0 && (
              <div className="col-span-full rounded-md border border-line bg-surface p-10 text-center text-fg-muted">
                {t.empty}
              </div>
            )}
          </div>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.reimpl}</h2>
            {/* Fixed 320px body (internal scroll): the deferred list arrives at an
                unknown length, and a fixed box keeps the panel below in place. */}
            <div className="h-80 overflow-y-auto">
              <Deferred
                data="recommandationsReimplantation"
                fallback={
                  <div aria-hidden="true" className="space-y-2">
                    {[0, 1, 2, 3, 4, 5].map((i) => (
                      <Skeleton key={i} className="h-10 w-full" />
                    ))}
                  </div>
                }
              >
                <RecommandationsReimplantation recommandations={recommandationsReimplantation ?? []} />
              </Deferred>
            </div>
          </div>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.kpiTitle}</h2>
            <Deferred
              data="kpiEntrepot"
              fallback={
                <div className="animate-pulse space-y-2">
                  {[0, 1, 2].map((i) => (
                    <div key={i} className="h-10 rounded-sm bg-hover" />
                  ))}
                </div>
              }
            >
              <KpiEntrepot kpi={kpiEntrepot} />
            </Deferred>
          </div>
        </AppLayout>
  );
}

function RecommandationsReimplantation({ recommandations }) {
  const t = useT(zonesDict);
  const d = useT(dashboardDict);

  return (
    <div className="overflow-x-auto">
      <Table inset>
        <thead>
          <tr>
            <Th>{t.reference}</Th>
            <Th>{t.product}</Th>
            <Th>{t.currentZone}</Th>
            <Th>{t.recommendedZone}</Th>
            <Th>{t.why}</Th>
          </tr>
        </thead>
        <tbody>
          {recommandations.map((r, i) => (
            <tr
              key={`${r.productId}-${r.type}-${i}`}
              className="hover:bg-hover transition-colors duration-150"
            >
              <Td className="text-fg-muted whitespace-nowrap">{r.productReference}</Td>
              <Td className="text-fg-secondary whitespace-nowrap">{r.productDesignation}</Td>
              <Td className="text-fg-muted whitespace-nowrap">
                {r.zoneActuelleNom || "—"}
              </Td>
              <Td className="text-fg-secondary whitespace-nowrap">
                {r.zoneRecommandeeNom ? (
                  <span className="inline-flex items-center gap-1">
                    <ArrowRight className="h-3.5 w-3.5 text-accent-text rtl:rotate-180" />
                    {r.zoneRecommandeeNom}
                  </span>
                ) : (
                  t.fifo
                )}
              </Td>
              <Td className="text-fg-muted max-w-md">{tr(d, r.explication)}</Td>
            </tr>
          ))}
          {recommandations.length === 0 && (
            <tr>
              <Td colSpan={5} className="py-10 text-center text-fg-muted">
                {t.noReimpl}
              </Td>
            </tr>
          )}
        </tbody>
      </Table>
    </div>
  );
}

function ZoneCard({ zone, typeOptions }) {
  const [modifierOuvert, setModifierOuvert] = useState(false);
  const t = useT(zonesDict);
  const c = useT(commonDict);
  const d = useT(dashboardDict);

  const editForm = useForm({
    nom: zone.nom,
    type: zone.type,
    priorite: zone.priorite,
  });

  const deleteForm = useForm({});

  const soumettreModifier = (e) => {
    e.preventDefault();
    editForm.put(route("zones-stockage.update", zone.id), {
      preserveScroll: true,
      onSuccess: () => setModifierOuvert(false),
    });
  };

  const supprimer = (e) => {
    e.preventDefault();
    if (window.confirm(c.confirmDelete(t.kind, zone.nom))) {
      deleteForm.delete(route("zones-stockage.destroy", zone.id), { preserveScroll: true });
    }
  };

  if (modifierOuvert) {
    return (
      <div className="rounded-md border border-line bg-surface p-4">
        <form onSubmit={soumettreModifier} className="flex flex-wrap items-start gap-2">
          <ChampsZone form={editForm} typeOptions={typeOptions} />
          <div className="flex gap-2 pt-1">
            <button type="submit" disabled={editForm.processing} className={primaryButtonClass}>
              {c.save}
            </button>
            <button type="button" onClick={() => setModifierOuvert(false)} className={secondaryButtonClass}>
              {c.cancel}
            </button>
          </div>
        </form>
      </div>
    );
  }

  return (
    <div className="rounded-md border border-line bg-surface p-4">
      <div className="flex items-start justify-between">
        <div>
          <h3 className="font-semibold text-fg">{zone.nom}</h3>
          <p className="text-meta text-fg-muted">{t.priorityN(zone.priorite)}</p>
        </div>
        <span className={chipClass("neutral")}>
          {tr(d, zone.typeLabel)}
        </span>
      </div>

      <div className="mt-4 flex justify-end gap-2">
        <IconButton size="sm" variant="ghost" onClick={() => setModifierOuvert(true)} {...labelProps(c.edit)}>
            <Pencil className="h-4 w-4" />
          </IconButton>
        <IconButton size="sm" variant="ghost" onClick={supprimer} disabled={deleteForm.processing} {...labelProps(c.delete)} className="hover:text-danger">
            <Trash2 className="h-4 w-4" />
          </IconButton>
      </div>
    </div>
  );
}
