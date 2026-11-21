import { useState } from "react";
import AppLayout from "../components/layout/AppLayout";
import PageHeader from "../components/ui/PageHeader";
import Panel from "../components/ui/Panel";
import Select from "../components/ui/Select";
import { chipClass, iconClass, toneClasses, toneFor, toneForColor } from "../components/ui/status";
import { router, useForm, usePage } from "@inertiajs/react";
import { AlertOctagon, AlertTriangle, Info, ChevronDown, ChevronUp, ShieldCheck } from "lucide-react";
import { useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { alertsDict } from "../i18n/pages/alerts";

/**
 * "Journal d'alertes" page — /alertes (App\Http\Controllers\AlertController).
 *
 * Shell (TopBar / SidebarNav / Footer / mobile-nav handling) copied verbatim
 * from resources/js/Pages/Forecast.jsx / Stock.jsx — the established pattern
 * for every standalone Inertia page in this design system (see those files'
 * docblocks).
 *
 * Content below the header combines two existing mock components per
 * docs/frontend-inventory.md:
 *  - resources/js/components/dashboard/ActivityLogPage.jsx for the overall
 *    shape (title/subtitle, a segmented filter bar, a card containing a
 *    plain list of rows with an icon bubble + text + timestamp) — copied
 *    here as real server-side Inertia filtering (query props), since
 *    CLAUDE.md requires that and the mock's own filtering was purely
 *    client-side over a fully in-memory array (no props at all).
 *  - resources/js/components/logistics-dashboard/AlertsPanel.jsx for the
 *    icon-bubble color-by-severity treatment (`colorMap`), reused here keyed
 *    by `niveau` instead of a per-item hardcoded color.
 *
 * The three action buttons (marquer traitée / ignorer + motif / reporter +
 * date) have no equivalent in either mock, so their small inline forms reuse
 * the exact submit-button family already established across this app
 * (Imports/*, Stock.jsx: `rounded-full bg-brand-600 hover:bg-brand-500 ...
 * text-white transition-colors disabled:opacity-60`) and the same
 * `<select>`/input styling already used by Stock.jsx's filter bar.
 */

const niveauIcon = {
  action_requise: AlertOctagon,
  vigilance: AlertTriangle,
  normal: Info,
};


// Shared button looks (same classes as components/ui/Button, size sm).
const BUTTON_PRIMARY = "inline-flex h-8 items-center justify-center gap-1.5 rounded-sm border border-transparent bg-accent px-3 text-body font-medium text-accent-fg transition-colors duration-150 hover:bg-accent-hover disabled:opacity-50";
const BUTTON_SECONDARY = "inline-flex h-8 items-center justify-center gap-1.5 rounded-sm border border-line-strong bg-surface px-3 text-body font-medium text-fg transition-colors duration-150 hover:bg-hover disabled:opacity-50";

const inputClass =
  "h-8 rounded-sm border border-line-strong bg-surface py-0 px-3 text-body text-fg transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

// Phase 2 §5 "niveaux d'autorisation" — UI-only hint mirroring
// App\Services\Commercial\AutorisationPolicy's role ranking, so the
// "Valider" button is hidden for a role that can't act. The REAL
// enforcement is server-side (App\Http\Controllers\AlertController::
// valider()) — this is only the same "greyed out, never the sole barrier"
// precedent already used for plan-based feature gating.
const rangRole = { operator: 0, manager: 1, owner: 2 };
const niveauAutorisationLabel = { manager: "Manager", owner: "Owner" };

function peutValiderRole(role, niveauRequis) {
  if (!niveauRequis) return true;
  if (!role) return false;
  return (rangRole[role] ?? -1) >= (rangRole[niveauRequis] ?? 99);
}

export default function AlertsJournal({ alertes, filtres, filtreOptions }) {
  const t = useT(alertsDict);
  const d = useT(dashboardDict);

  const appliquerFiltre = (cle, valeur) => {
    router.get(
      route("alertes.index"),
      { ...filtres, [cle]: valeur || undefined },
      { preserveState: true, preserveScroll: true, replace: true }
    );
  };

  return (
    <AppLayout>
          <PageHeader title={t.title} description={t.subtitle} />

          <Panel flush>
            <div className="flex min-h-11 flex-wrap items-center gap-2 border-b border-line-subtle px-4 py-2">
              <div role="group" className="inline-flex max-w-full flex-wrap overflow-hidden rounded-sm border border-line-strong bg-surface">
                <button
                  onClick={() => appliquerFiltre("statut", "")}
                  aria-pressed={!filtres.statut}
                  className={`inline-flex h-8 items-center px-3 text-body transition-colors duration-150 ${
                    !filtres.statut
                      ? "bg-accent-subtle font-medium text-accent-text"
                      : "text-fg-secondary hover:bg-hover hover:text-fg"
                  }`}
                >
                  {t.allF}
                </button>
                {filtreOptions.statuts.map((s) => (
                  <button
                    key={s.value}
                    onClick={() => appliquerFiltre("statut", s.value)}
                    aria-pressed={filtres.statut === s.value}
                    className={`inline-flex h-8 items-center whitespace-nowrap border-s border-line px-3 text-body transition-colors duration-150 ${
                      filtres.statut === s.value
                        ? "bg-accent-subtle font-medium text-accent-text"
                        : "text-fg-secondary hover:bg-hover hover:text-fg"
                    }`}
                  >
                    {tr(d, s.label)}
                  </button>
                ))}
              </div>

              <div className="flex flex-wrap items-center gap-2 lg:ms-auto">
                <Select size="sm" wrapperClassName="w-44" value={filtres.agent || ""} onChange={(e) => appliquerFiltre("agent", e.target.value)}>
                  <option value="">{t.allAgents}</option>
                  {filtreOptions.agents.map((a) => (
                    <option key={a} value={a}>
                      {a}
                    </option>
                  ))}
                </Select>

                <Select size="sm" wrapperClassName="w-44" value={filtres.niveau || ""} onChange={(e) => appliquerFiltre("niveau", e.target.value)}>
                  <option value="">{t.allLevels}</option>
                  {filtreOptions.niveaux.map((n) => (
                    <option key={n.value} value={n.value}>
                      {tr(d, n.label)}
                    </option>
                  ))}
                </Select>

                <input
                  type="date"
                  value={filtres.date_debut || ""}
                  onChange={(e) => appliquerFiltre("date_debut", e.target.value)}
                  className={inputClass}
                />
                <span className="text-meta text-fg-muted">→</span>
                <input
                  type="date"
                  value={filtres.date_fin || ""}
                  onChange={(e) => appliquerFiltre("date_fin", e.target.value)}
                  className={inputClass}
                />
              </div>
            </div>

            <ul className="divide-y divide-line-subtle">
              {alertes.map((a) =>
                a.grouped ? <GroupedAlertRow key={a.id} groupe={a} /> : <AlertRow key={a.id} alerte={a} />
              )}
              {alertes.length === 0 && (
                <li className="px-4 py-10 text-center text-body text-fg-muted">
                  {t.empty}
                </li>
              )}
            </ul>
          </Panel>
        </AppLayout>
  );
}

function AlertRow({ alerte }) {
  const t = useT(alertsDict);
  const d = useT(dashboardDict);
  const [ouvrirIgnorer, setOuvrirIgnorer] = useState(false);
  const [ouvrirReporter, setOuvrirReporter] = useState(false);

  const traiterForm = useForm({});
  const ignorerForm = useForm({ motif: "" });
  const reporterForm = useForm({ reportee_jusqu_au: "" });
  const validerForm = useForm({});

  const roleUtilisateur = usePage().props.auth?.user?.role ?? null;

  const c = toneClasses(toneFor("alertLevel", alerte.niveau, "normal"));
  const Icon = niveauIcon[alerte.niveau] || Info;

  const marquerTraitee = (e) => {
    e.preventDefault();
    traiterForm.post(route("alertes.marquer-traitee", alerte.id), { preserveScroll: true });
  };

  const valider = (e) => {
    e.preventDefault();
    validerForm.post(route("alertes.valider", alerte.id), { preserveScroll: true });
  };

  const soumettreIgnorer = (e) => {
    e.preventDefault();
    ignorerForm.post(route("alertes.ignorer", alerte.id), {
      preserveScroll: true,
      onSuccess: () => setOuvrirIgnorer(false),
    });
  };

  const soumettreReporter = (e) => {
    e.preventDefault();
    reporterForm.post(route("alertes.reporter", alerte.id), {
      preserveScroll: true,
      onSuccess: () => setOuvrirReporter(false),
    });
  };

  const peutAgir = alerte.statut === "ouverte";

  return (
    <li className="flex flex-col gap-2 px-4 py-3">
      <div className="flex items-start gap-3">
        <Icon aria-hidden="true" className={`mt-0.5 h-4 w-4 shrink-0 ${c.text}`} />
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <p className="text-body font-medium text-fg">{alerte.titre}</p>
            <span className={chipClass(toneFor("alertStatus", alerte.statut))}>
              {tr(d, alerte.statutLabel)}
            </span>
            {alerte.estNouvelle && (
              <span className={chipClass("info")}>
                {t.isNew}
              </span>
            )}
            {alerte.niveauAutorisationRequis && (
              <span
                className={chipClass(alerte.valideLe ? "success" : "warning")}
              >
                <ShieldCheck className="h-3 w-3" />
                {alerte.valideLe
                  ? t.validatedBy(alerte.valideParNom, alerte.valideLe)
                  : t.awaiting(alerte.niveauAutorisationRequisLabel)}
              </span>
            )}
            <span className="text-label text-fg-muted">{alerte.agentEmetteur}</span>
          </div>
          <p className="text-meta text-fg-muted mt-1">{alerte.explication}</p>
          {alerte.actionRecommandee && (
            <p className="text-meta text-fg-secondary mt-1">
              <span className="font-medium">{t.recommended}</span>
              {alerte.actionRecommandee}
              {alerte.echeance ? ` (${alerte.echeance})` : ""}
            </p>
          )}
          {alerte.statut === "ignoree" && alerte.motifIgnoree && (
            <p className="text-label text-fg-muted mt-1">{t.reason(alerte.motifIgnoree)}</p>
          )}
          {alerte.reporteeJusquAu && (
            <p className="text-label text-fg-muted mt-1">{t.postponedTo(alerte.reporteeJusquAu)}</p>
          )}
        </div>
        <span className="num shrink-0 whitespace-nowrap text-meta text-fg-muted">
          {alerte.derniereDetectionLe}
        </span>
      </div>

      {peutAgir && (
        <div className="ms-7 flex flex-wrap items-center gap-2">
          {alerte.niveauAutorisationRequis && !alerte.valideLe && peutValiderRole(roleUtilisateur, alerte.niveauAutorisationRequis) && (
            <button
              onClick={valider}
              disabled={validerForm.processing}
              className={`${BUTTON_SECONDARY} text-success`}
            >
              <ShieldCheck className="h-3.5 w-3.5" />
              {t.validate}
            </button>
          )}
          <button
            onClick={marquerTraitee}
            disabled={traiterForm.processing}
            className={BUTTON_PRIMARY}
          >
            {t.markDone}
          </button>
          <button
            onClick={() => {
              setOuvrirIgnorer((o) => !o);
              setOuvrirReporter(false);
            }}
            className={BUTTON_SECONDARY}
          >
            {t.ignore}
          </button>
          <button
            onClick={() => {
              setOuvrirReporter((o) => !o);
              setOuvrirIgnorer(false);
            }}
            className={BUTTON_SECONDARY}
          >
            {t.postpone}
          </button>
        </div>
      )}

      {ouvrirIgnorer && (
        <form onSubmit={soumettreIgnorer} className="ms-7 flex flex-wrap items-start gap-2">
          <textarea
            value={ignorerForm.data.motif}
            onChange={(e) => ignorerForm.setData("motif", e.target.value)}
            placeholder={t.ignoreReason}
            rows={2}
            className="w-full max-w-sm rounded-sm border border-line-strong bg-surface px-3 py-2 text-body text-fg transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30"
          />
          <button
            type="submit"
            disabled={ignorerForm.processing}
            className={BUTTON_PRIMARY}
          >
            {t.confirm}
          </button>
          {ignorerForm.errors.motif && (
            <p className="w-full text-meta text-danger">{ignorerForm.errors.motif}</p>
          )}
        </form>
      )}

      {ouvrirReporter && (
        <form onSubmit={soumettreReporter} className="ms-7 flex flex-wrap items-center gap-2">
          <input
            type="date"
            value={reporterForm.data.reportee_jusqu_au}
            onChange={(e) => reporterForm.setData("reportee_jusqu_au", e.target.value)}
            className={inputClass}
          />
          <button
            type="submit"
            disabled={reporterForm.processing}
            className={BUTTON_PRIMARY}
          >
            {t.confirm}
          </button>
          {reporterForm.errors.reportee_jusqu_au && (
            <p className="w-full text-meta text-danger">{reporterForm.errors.reportee_jusqu_au}</p>
          )}
        </form>
      )}
    </li>
  );
}

// Phase 2 §6 — plusieurs alertes de même type détectées le même jour,
// regroupées en une seule entrée dépliable plutôt que de saturer le journal.
// Ne remplace jamais AlertRow : c'est un composant frère, choisi au cas par
// cas dans la liste ci-dessus selon `alerte.grouped`.
function GroupedAlertRow({ groupe }) {
  const t = useT(alertsDict);
  const [ouvert, setOuvert] = useState(false);
  const c = toneClasses(toneFor("alertLevel", groupe.niveau, "normal"));
  const Icon = niveauIcon[groupe.niveau] || Info;

  return (
    <li className="flex flex-col gap-2 px-4 py-3">
      <button onClick={() => setOuvert((o) => !o)} className="flex items-start gap-3 text-start w-full">
        <Icon aria-hidden="true" className={`mt-0.5 h-4 w-4 shrink-0 ${c.text}`} />
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <p className="text-body font-medium text-fg">{groupe.titre}</p>
            {groupe.estNouvelle && (
              <span className={chipClass("info")}>
                {t.isNew}
              </span>
            )}
          </div>
          <p className="text-meta text-fg-muted mt-1">
            {ouvert ? t.collapse : t.expand}
          </p>
        </div>
        {ouvert ? (
          <ChevronUp className="h-4 w-4 shrink-0 text-fg-muted" />
        ) : (
          <ChevronDown className="h-4 w-4 shrink-0 text-fg-muted" />
        )}
      </button>

      {ouvert && (
        <ul className="ms-7 space-y-1 divide-y divide-line-subtle">
          {groupe.detail.map((a) => (
            <AlertRow key={a.id} alerte={a} />
          ))}
        </ul>
      )}
    </li>
  );
}
