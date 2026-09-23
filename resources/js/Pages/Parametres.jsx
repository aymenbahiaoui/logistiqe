import { useState } from "react";
import { useForm } from "@inertiajs/react";
import { Check, Plug, X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import { settingsIntegrations } from "../data/dashboardData";

/**
 * "Paramètres" page — /parametres (App\Http\Controllers\SettingsController).
 *
 * Shell copied verbatim from resources/js/Pages/Forecast.jsx. SidebarNav no
 * longer takes `active`/`onSelect`: real navigation only.
 *
 * Content below is copied from
 * resources/js/components/logistics-dashboard/pages/SettingsPage.jsx
 * unchanged in JSX/classes. `settingsProfile` (name/email/role/company) is
 * now real data (the authenticated user + their company — see
 * SettingsController), except `sector`, which has no backing column
 * anywhere on `Company` and is sent as `null`: the input below simply
 * renders it as an empty, editable field (`value={sector ?? ""}`, a
 * documented empty-state per CLAUDE.md) rather than fabricating a value.
 * `settingsIntegrations` has no backing table anywhere in this codebase and
 * stays entirely on mock data, imported directly from
 * resources/js/data/dashboardData.js exactly like the original mock
 * component did. The "Enregistrer les modifications" button remains a
 * client-only fake save (`setSaved(true)`, no `useForm`/`router.post`) — no
 * persistence layer exists for these fields yet, out of this task's scope.
 */
function Toggle({ checked, onChange }) {
  return (
    <button
      type="button"
      onClick={() => onChange(!checked)}
      aria-pressed={checked}
      className={`relative h-6 w-11 shrink-0 rounded-full transition-colors ${
        checked ? "bg-brand-600" : "bg-slate-200 dark:bg-white/10"
      }`}
    >
      <span
        className={`absolute top-0.5 h-5 w-5 rounded-full bg-white transition-transform ${
          checked ? "translate-x-5" : "translate-x-0.5"
        }`}
      />
    </button>
  );
}

const card = "rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 space-y-4 dark:border-white/10 dark:bg-white/[0.03]";
const input = "w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 text-sm text-slate-900 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-white dark:focus:border-brand-400/60 transition-colors";
const label = "block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5";

export default function Parametres({ settingsProfile, plan, contraintesCommerciales, sessionsSupport }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const [name, setName] = useState(settingsProfile.name);
  const [email, setEmail] = useState(settingsProfile.email);
  const [company, setCompany] = useState(settingsProfile.company);
  const [sector, setSector] = useState(settingsProfile.sector);
  const [notifyStockouts, setNotifyStockouts] = useState(true);
  const [notifyDelays, setNotifyDelays] = useState(true);
  const [weeklyDigest, setWeeklyDigest] = useState(false);
  const [integrations, setIntegrations] = useState(settingsIntegrations);
  const [saved, setSaved] = useState(false);

  const connect = (name) => {
    setIntegrations((prev) => prev.map((i) => (i.name === name ? { ...i, status: "connected" } : i)));
  };

  const handleSave = (e) => {
    e.preventDefault();
    setSaved(true);
    setTimeout(() => setSaved(false), 2000);
  };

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
          <div>
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Paramètres</h1>
            <p className="text-sm text-slate-500 dark:text-slate-400">
              Gérez votre profil, votre entreprise et vos préférences.
            </p>
          </div>

          <form onSubmit={handleSave} className="max-w-2xl space-y-4">
            <div className={card}>
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Profil</h2>
              <div className="grid sm:grid-cols-2 gap-4">
                <div>
                  <label className={label}>Nom complet</label>
                  <input type="text" value={name} onChange={(e) => setName(e.target.value)} className={input} />
                </div>
                <div>
                  <label className={label}>Rôle</label>
                  <input type="text" value={settingsProfile.role} disabled className={`${input} opacity-60 cursor-not-allowed`} />
                </div>
              </div>
              <div>
                <label className={label}>Email</label>
                <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} className={input} />
              </div>
            </div>

            <div className={card}>
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Entreprise</h2>
              <div className="grid sm:grid-cols-2 gap-4">
                <div>
                  <label className={label}>Nom de l'entreprise</label>
                  <input type="text" value={company} onChange={(e) => setCompany(e.target.value)} className={input} />
                </div>
                <div>
                  <label className={label}>Secteur</label>
                  <input
                    type="text"
                    value={sector ?? ""}
                    onChange={(e) => setSector(e.target.value)}
                    placeholder="Non renseigné"
                    className={input}
                  />
                </div>
              </div>
            </div>

            {plan && (
              <div className={card}>
                <div className="flex items-center justify-between">
                  <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Plan actuel</h2>
                  <span className="inline-flex rounded-full border border-brand-300 dark:border-brand-500/40 px-3 py-1 text-xs font-medium text-brand-600 dark:text-brand-400">
                    {plan.label}
                  </span>
                </div>
                <div className="space-y-3">
                  {Object.values(plan.quotas).map((q) => (
                    <div key={q.label}>
                      <div className="flex items-center justify-between text-sm mb-1">
                        <span className="text-slate-600 dark:text-slate-300">{q.label}</span>
                        <span className="font-medium text-slate-900 dark:text-white">
                          {q.limite === null ? `${q.utilise} · Illimité` : `${q.utilise} / ${q.limite}`}
                        </span>
                      </div>
                      {q.limite !== null && (
                        <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                          <div
                            className={`h-full rounded-full ${
                              q.limiteAtteinte ? "bg-red-500" : q.approcheLimite ? "bg-amber-500" : "bg-brand-600"
                            }`}
                            style={{ width: `${Math.min(100, (q.utilise / q.limite) * 100)}%` }}
                          />
                        </div>
                      )}
                      {q.message && (
                        <p
                          className={`mt-1 text-xs ${
                            q.limiteAtteinte ? "text-red-600 dark:text-red-400" : "text-amber-600 dark:text-amber-400"
                          }`}
                        >
                          {q.message}
                        </p>
                      )}
                    </div>
                  ))}
                </div>
              </div>
            )}

            <div className={card}>
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Notifications</h2>
              <div className="flex items-center justify-between gap-4">
                <span className="text-sm text-slate-600 dark:text-slate-300">Alertes de rupture de stock</span>
                <Toggle checked={notifyStockouts} onChange={setNotifyStockouts} />
              </div>
              <div className="flex items-center justify-between gap-4">
                <span className="text-sm text-slate-600 dark:text-slate-300">Retards de livraison</span>
                <Toggle checked={notifyDelays} onChange={setNotifyDelays} />
              </div>
              <div className="flex items-center justify-between gap-4">
                <span className="text-sm text-slate-600 dark:text-slate-300">Résumé hebdomadaire par email</span>
                <Toggle checked={weeklyDigest} onChange={setWeeklyDigest} />
              </div>
            </div>

            <div className={card}>
              <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Intégrations</h2>
              {integrations.map((i) => (
                <div key={i.name} className="flex items-center justify-between gap-4">
                  <div className="flex items-center gap-3">
                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-brand-600 dark:bg-white/5 dark:text-brand-400">
                      <Plug className="h-4 w-4" />
                    </span>
                    <span className="text-sm text-slate-600 dark:text-slate-300">{i.name}</span>
                  </div>
                  {i.status === "connected" ? (
                    <span className="flex items-center gap-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                      <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                      Connecté
                    </span>
                  ) : (
                    <button
                      type="button"
                      onClick={() => connect(i.name)}
                      className="rounded-full border border-brand-300 dark:border-brand-500/40 px-3 py-1 text-xs font-medium text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-600/10 transition-colors"
                    >
                      Connecter
                    </button>
                  )}
                </div>
              ))}
            </div>

            <button
              type="submit"
              className="inline-flex items-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors"
            >
              {saved && <Check className="h-4 w-4" />}
              {saved ? "Enregistré" : "Enregistrer les modifications"}
            </button>
          </form>

          <ContraintesCommercialesForm contraintes={contraintesCommerciales} />

          <SessionsSupportCard sessions={sessionsSupport ?? []} />
        </main>
      </div>

      <Footer />
    </div>
  );
}

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * "le client lui-même doit pouvoir voir dans ses paramètres l'historique de
 * ces sessions", et pouvoir en couper une en cours. Nouvelle carte, mêmes
 * classes `card`/`input`/`label` déjà définies en haut de ce fichier —
 * jamais une nouvelle famille de style.
 */
function SessionsSupportCard({ sessions }) {
  const revoquerForm = useForm({});

  const revoquer = (id) => (e) => {
    e.preventDefault();
    if (window.confirm("Terminer cette session de support maintenant ?")) {
      revoquerForm.post(route("parametres.sessions-support.revoquer", id), { preserveScroll: true });
    }
  };

  return (
    <div className={card}>
      <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Sessions de support</h2>
      <p className="text-xs text-slate-500 dark:text-slate-400 -mt-2">
        Historique des accès en lecture seule ouverts par l'éditeur pour vous assister.
      </p>
      <div className="divide-y divide-slate-100 dark:divide-white/5">
        {sessions.map((s) => (
          <div key={s.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5 text-sm">
            <div>
              <p className="text-slate-700 dark:text-slate-200">{s.motif}</p>
              <p className="text-[11px] text-slate-400 dark:text-slate-500">
                Ouverte le {s.consommeLe}
                {s.revoqueLe ? ` · terminée le ${s.revoqueLe}` : s.active ? " · en cours" : " · terminée"}
              </p>
            </div>
            {s.active && (
              <button
                onClick={revoquer(s.id)}
                disabled={revoquerForm.processing}
                className="inline-flex items-center justify-center gap-1 rounded-full border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 dark:border-red-500/30 dark:text-red-400 dark:hover:bg-red-500/10"
              >
                Terminer la session
              </button>
            )}
          </div>
        ))}
        {sessions.length === 0 && (
          <p className="py-4 text-center text-sm text-slate-400 dark:text-slate-500">
            Aucune session de support pour le moment.
          </p>
        )}
      </div>
    </div>
  );
}

/**
 * "Contraintes commerciales" card (Prompt 20 §4) — the first genuinely
 * persisted form on this page (see SettingsController's docblock). Its own
 * `<form>`, separate from the fake-save form above it (HTML forbids nested
 * `<form>` elements), built from the exact same `card`/`input`/`label`
 * classes this page already defines above.
 */
function ContraintesCommercialesForm({ contraintes }) {
  const [saved, setSaved] = useState(false);
  const form = useForm({
    marge_minimale_pourcentage: contraintes?.margeMinimalePourcentage ?? "",
    remise_maximale_pourcentage: contraintes?.remiseMaximalePourcentage ?? "",
    budget_promotionnel_mensuel_dh: contraintes?.budgetPromotionnelMensuelDh ?? "",
    seuil_absorption_pourcentage: contraintes?.seuilAbsorptionPourcentage ?? "",
    seuil_remise_autorisation_manager_pourcentage: contraintes?.seuilRemiseAutorisationManagerPourcentage ?? "",
    seuil_remise_autorisation_owner_pourcentage: contraintes?.seuilRemiseAutorisationOwnerPourcentage ?? "",
  });

  const soumettre = (e) => {
    e.preventDefault();
    form.put(route("parametres.contraintes-commerciales"), {
      preserveScroll: true,
      onSuccess: () => {
        setSaved(true);
        setTimeout(() => setSaved(false), 2000);
      },
    });
  };

  if (!contraintes) return null;

  return (
    <form onSubmit={soumettre} className="max-w-2xl">
      <div className={card}>
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Contraintes commerciales</h2>
        <p className="text-xs text-slate-500 dark:text-slate-400 -mt-2">
          Encadrent les recommandations de l'Agent Prévision (réductions tarifaires, budget promotionnel,
          annotation d'absorption, niveaux d'autorisation manager/owner).
        </p>
        <div className="grid sm:grid-cols-3 gap-4">
          <div>
            <label className={label}>Marge minimale (%)</label>
            <input
              type="number"
              min="0"
              max="100"
              step="0.1"
              value={form.data.marge_minimale_pourcentage}
              onChange={(e) => form.setData("marge_minimale_pourcentage", e.target.value)}
              className={input}
            />
            {form.errors.marge_minimale_pourcentage && (
              <p className="mt-1 text-xs text-red-600 dark:text-red-400">{form.errors.marge_minimale_pourcentage}</p>
            )}
          </div>
          <div>
            <label className={label}>Remise maximale (%)</label>
            <input
              type="number"
              min="0"
              max="100"
              step="0.1"
              value={form.data.remise_maximale_pourcentage}
              onChange={(e) => form.setData("remise_maximale_pourcentage", e.target.value)}
              className={input}
            />
            {form.errors.remise_maximale_pourcentage && (
              <p className="mt-1 text-xs text-red-600 dark:text-red-400">{form.errors.remise_maximale_pourcentage}</p>
            )}
          </div>
          <div>
            <label className={label}>Budget promotionnel / mois (DH)</label>
            <input
              type="number"
              min="0"
              step="1"
              value={form.data.budget_promotionnel_mensuel_dh}
              onChange={(e) => form.setData("budget_promotionnel_mensuel_dh", e.target.value)}
              className={input}
            />
            {form.errors.budget_promotionnel_mensuel_dh && (
              <p className="mt-1 text-xs text-red-600 dark:text-red-400">{form.errors.budget_promotionnel_mensuel_dh}</p>
            )}
          </div>
          <div>
            <label className={label}>Seuil d'absorption (%)</label>
            <input
              type="number"
              min="0"
              max="100"
              step="1"
              value={form.data.seuil_absorption_pourcentage}
              onChange={(e) => form.setData("seuil_absorption_pourcentage", e.target.value)}
              className={input}
            />
            {form.errors.seuil_absorption_pourcentage && (
              <p className="mt-1 text-xs text-red-600 dark:text-red-400">{form.errors.seuil_absorption_pourcentage}</p>
            )}
          </div>
          <div>
            <label className={label}>Seuil de remise — validation Manager (%)</label>
            <input
              type="number"
              min="0"
              max="100"
              step="1"
              value={form.data.seuil_remise_autorisation_manager_pourcentage}
              onChange={(e) => form.setData("seuil_remise_autorisation_manager_pourcentage", e.target.value)}
              className={input}
            />
            {form.errors.seuil_remise_autorisation_manager_pourcentage && (
              <p className="mt-1 text-xs text-red-600 dark:text-red-400">{form.errors.seuil_remise_autorisation_manager_pourcentage}</p>
            )}
          </div>
          <div>
            <label className={label}>Seuil de remise — validation Owner (%)</label>
            <input
              type="number"
              min="0"
              max="100"
              step="1"
              value={form.data.seuil_remise_autorisation_owner_pourcentage}
              onChange={(e) => form.setData("seuil_remise_autorisation_owner_pourcentage", e.target.value)}
              className={input}
            />
            {form.errors.seuil_remise_autorisation_owner_pourcentage && (
              <p className="mt-1 text-xs text-red-600 dark:text-red-400">{form.errors.seuil_remise_autorisation_owner_pourcentage}</p>
            )}
          </div>
        </div>
        <button
          type="submit"
          disabled={form.processing}
          className="inline-flex items-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors disabled:opacity-60"
        >
          {saved && <Check className="h-4 w-4" />}
          {saved ? "Enregistré" : "Enregistrer"}
        </button>
      </div>
    </form>
  );
}
