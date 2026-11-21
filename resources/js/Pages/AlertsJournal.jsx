import { useState } from "react";
import { router, useForm, usePage } from "@inertiajs/react";
import { AlertOctagon, AlertTriangle, Info, X, ChevronDown, ChevronUp, ShieldCheck } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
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
const niveauColor = {
  action_requise: { bg: "bg-red-500/15", text: "text-red-600 dark:text-red-400" },
  vigilance: { bg: "bg-amber-500/15", text: "text-amber-600 dark:text-amber-400" },
  normal: { bg: "bg-blue-800/15", text: "text-blue-800 dark:text-blue-400" },
};

const niveauIcon = {
  action_requise: AlertOctagon,
  vigilance: AlertTriangle,
  normal: Info,
};

const statutBadge = {
  ouverte: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  traitee: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  ignoree: "bg-slate-200 text-slate-600 dark:bg-white/10 dark:text-slate-300",
};

const inputClass =
  "rounded-lg border border-slate-200 bg-slate-50 py-2 px-3 text-xs text-slate-700 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:focus:border-brand-400/60 transition-colors";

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
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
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
              aria-label={d.closeMenu}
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

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <div className="flex flex-col lg:flex-row lg:items-center gap-3 mb-4">
              <div className="flex flex-wrap rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/5 p-1 text-xs font-medium w-fit">
                <button
                  onClick={() => appliquerFiltre("statut", "")}
                  className={`rounded-lg px-3 py-1.5 transition-colors ${
                    !filtres.statut
                      ? "bg-brand-600 text-white"
                      : "text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                  }`}
                >
                  {t.allF}
                </button>
                {filtreOptions.statuts.map((s) => (
                  <button
                    key={s.value}
                    onClick={() => appliquerFiltre("statut", s.value)}
                    className={`rounded-lg px-3 py-1.5 transition-colors whitespace-nowrap ${
                      filtres.statut === s.value
                        ? "bg-brand-600 text-white"
                        : "text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                    }`}
                  >
                    {tr(d, s.label)}
                  </button>
                ))}
              </div>

              <div className="flex flex-wrap gap-2 lg:ms-auto items-center">
                <select value={filtres.agent || ""} onChange={(e) => appliquerFiltre("agent", e.target.value)} className={inputClass}>
                  <option value="">{t.allAgents}</option>
                  {filtreOptions.agents.map((a) => (
                    <option key={a} value={a}>
                      {a}
                    </option>
                  ))}
                </select>

                <select value={filtres.niveau || ""} onChange={(e) => appliquerFiltre("niveau", e.target.value)} className={inputClass}>
                  <option value="">{t.allLevels}</option>
                  {filtreOptions.niveaux.map((n) => (
                    <option key={n.value} value={n.value}>
                      {tr(d, n.label)}
                    </option>
                  ))}
                </select>

                <input
                  type="date"
                  value={filtres.date_debut || ""}
                  onChange={(e) => appliquerFiltre("date_debut", e.target.value)}
                  className={inputClass}
                />
                <span className="text-xs text-slate-400 dark:text-slate-500">→</span>
                <input
                  type="date"
                  value={filtres.date_fin || ""}
                  onChange={(e) => appliquerFiltre("date_fin", e.target.value)}
                  className={inputClass}
                />
              </div>
            </div>

            <ul className="space-y-1">
              {alertes.map((a) =>
                a.grouped ? <GroupedAlertRow key={a.id} groupe={a} /> : <AlertRow key={a.id} alerte={a} />
              )}
              {alertes.length === 0 && (
                <li className="py-10 text-center text-slate-400 dark:text-slate-500 text-sm">
                  {t.empty}
                </li>
              )}
            </ul>
          </div>
        </main>
      </div>

      <Footer />
    </div>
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

  const c = niveauColor[alerte.niveau] || niveauColor.normal;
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
    <li className="flex flex-col gap-2 py-3 border-b border-slate-100 dark:border-white/5 last:border-0">
      <div className="flex items-start gap-3">
        <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${c.bg} ${c.text}`}>
          <Icon className="h-4.5 w-4.5" />
        </span>
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <p className={`text-[13px] font-medium ${c.text}`}>{alerte.titre}</p>
            <span className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium ${statutBadge[alerte.statut]}`}>
              {tr(d, alerte.statutLabel)}
            </span>
            {alerte.estNouvelle && (
              <span className="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium bg-brand-600/15 text-brand-700 dark:text-brand-400">
                {t.isNew}
              </span>
            )}
            {alerte.niveauAutorisationRequis && (
              <span
                className={`inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-medium ${
                  alerte.valideLe
                    ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                    : "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300"
                }`}
              >
                <ShieldCheck className="h-3 w-3" />
                {alerte.valideLe
                  ? t.validatedBy(alerte.valideParNom, alerte.valideLe)
                  : t.awaiting(alerte.niveauAutorisationRequisLabel)}
              </span>
            )}
            <span className="text-[10px] text-slate-400 dark:text-slate-500">{alerte.agentEmetteur}</span>
          </div>
          <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{alerte.explication}</p>
          {alerte.actionRecommandee && (
            <p className="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
              <span className="font-medium">{t.recommended}</span>
              {alerte.actionRecommandee}
              {alerte.echeance ? ` (${alerte.echeance})` : ""}
            </p>
          )}
          {alerte.statut === "ignoree" && alerte.motifIgnoree && (
            <p className="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">{t.reason(alerte.motifIgnoree)}</p>
          )}
          {alerte.reporteeJusquAu && (
            <p className="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">{t.postponedTo(alerte.reporteeJusquAu)}</p>
          )}
        </div>
        <span className="shrink-0 text-[11px] text-slate-400 dark:text-slate-500 whitespace-nowrap">
          {alerte.derniereDetectionLe}
        </span>
      </div>

      {peutAgir && (
        <div className="ms-12 flex flex-wrap items-center gap-2">
          {alerte.niveauAutorisationRequis && !alerte.valideLe && peutValiderRole(roleUtilisateur, alerte.niveauAutorisationRequis) && (
            <button
              onClick={valider}
              disabled={validerForm.processing}
              className="inline-flex items-center justify-center gap-1 rounded-full bg-emerald-600 hover:bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60"
            >
              <ShieldCheck className="h-3.5 w-3.5" />
              {t.validate}
            </button>
          )}
          <button
            onClick={marquerTraitee}
            disabled={traiterForm.processing}
            className="inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60"
          >
            {t.markDone}
          </button>
          <button
            onClick={() => {
              setOuvrirIgnorer((o) => !o);
              setOuvrirReporter(false);
            }}
            className="inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors"
          >
            {t.ignore}
          </button>
          <button
            onClick={() => {
              setOuvrirReporter((o) => !o);
              setOuvrirIgnorer(false);
            }}
            className="inline-flex items-center justify-center gap-1 rounded-full border border-slate-200 dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors"
          >
            {t.postpone}
          </button>
        </div>
      )}

      {ouvrirIgnorer && (
        <form onSubmit={soumettreIgnorer} className="ms-12 flex flex-wrap items-start gap-2">
          <textarea
            value={ignorerForm.data.motif}
            onChange={(e) => ignorerForm.setData("motif", e.target.value)}
            placeholder={t.ignoreReason}
            rows={2}
            className={`${inputClass} w-full max-w-sm`}
          />
          <button
            type="submit"
            disabled={ignorerForm.processing}
            className="inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60"
          >
            {t.confirm}
          </button>
          {ignorerForm.errors.motif && (
            <p className="text-[11px] text-red-500 w-full">{ignorerForm.errors.motif}</p>
          )}
        </form>
      )}

      {ouvrirReporter && (
        <form onSubmit={soumettreReporter} className="ms-12 flex flex-wrap items-center gap-2">
          <input
            type="date"
            value={reporterForm.data.reportee_jusqu_au}
            onChange={(e) => reporterForm.setData("reportee_jusqu_au", e.target.value)}
            className={inputClass}
          />
          <button
            type="submit"
            disabled={reporterForm.processing}
            className="inline-flex items-center justify-center gap-1 rounded-full bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white transition-colors disabled:opacity-60"
          >
            {t.confirm}
          </button>
          {reporterForm.errors.reportee_jusqu_au && (
            <p className="text-[11px] text-red-500 w-full">{reporterForm.errors.reportee_jusqu_au}</p>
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
  const c = niveauColor[groupe.niveau] || niveauColor.normal;
  const Icon = niveauIcon[groupe.niveau] || Info;

  return (
    <li className="flex flex-col gap-2 py-3 border-b border-slate-100 dark:border-white/5 last:border-0">
      <button onClick={() => setOuvert((o) => !o)} className="flex items-start gap-3 text-start w-full">
        <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${c.bg} ${c.text}`}>
          <Icon className="h-4.5 w-4.5" />
        </span>
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <p className={`text-[13px] font-medium ${c.text}`}>{groupe.titre}</p>
            {groupe.estNouvelle && (
              <span className="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium bg-brand-600/15 text-brand-700 dark:text-brand-400">
                {t.isNew}
              </span>
            )}
          </div>
          <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
            {ouvert ? t.collapse : t.expand}
          </p>
        </div>
        {ouvert ? (
          <ChevronUp className="h-4 w-4 shrink-0 text-slate-400 dark:text-slate-500" />
        ) : (
          <ChevronDown className="h-4 w-4 shrink-0 text-slate-400 dark:text-slate-500" />
        )}
      </button>

      {ouvert && (
        <ul className="ms-12 space-y-1 divide-y divide-slate-100 dark:divide-white/5">
          {groupe.detail.map((a) => (
            <AlertRow key={a.id} alerte={a} />
          ))}
        </ul>
      )}
    </li>
  );
}
