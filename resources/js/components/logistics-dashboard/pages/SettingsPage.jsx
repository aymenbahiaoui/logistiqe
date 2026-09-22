import { useState } from "react";
import { Check, Plug } from "lucide-react";
import { settingsProfile, settingsIntegrations } from "../../../data/dashboardData";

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

export default function SettingsPage() {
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
    <div className="space-y-4">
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
              <input type="text" value={sector} onChange={(e) => setSector(e.target.value)} className={input} />
            </div>
          </div>
        </div>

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
    </div>
  );
}
