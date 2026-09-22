import { useState } from "react";
import { motion } from "framer-motion";
import { Check, Plug } from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";

function Toggle({ checked, onChange }) {
  return (
    <button
      type="button"
      onClick={() => onChange(!checked)}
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

const card = "rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none p-6 space-y-4";
const input = "w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 text-sm text-slate-900 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-white dark:focus:border-brand-400/60 transition-colors";

export default function CompanySettingsPage() {
  const { t } = useLanguage();
  const p = t.dashboard.companySettings;

  const [companyName, setCompanyName] = useState("Atlas Studio");
  const [industry, setIndustry] = useState("Distribution");
  const [notifyLowStock, setNotifyLowStock] = useState(true);
  const [notifyDelayed, setNotifyDelayed] = useState(true);
  const [integrations, setIntegrations] = useState(p.integrations);
  const [saved, setSaved] = useState(false);

  const handleSave = (e) => {
    e.preventDefault();
    setSaved(true);
    setTimeout(() => setSaved(false), 2000);
  };

  const connect = (name) => {
    setIntegrations((prev) =>
      prev.map((i) => (i.name === name ? { ...i, status: "connected" } : i))
    );
  };

  return (
    <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{p.title}</h1>
      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{p.subtitle}</p>

      <form onSubmit={handleSave} className="mt-6 space-y-5 max-w-2xl">
        <div className={card}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{p.profileTitle}</h2>
          <div>
            <label className="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
              {p.companyNameLabel}
            </label>
            <input
              type="text"
              value={companyName}
              onChange={(e) => setCompanyName(e.target.value)}
              className={input}
            />
          </div>
          <div>
            <label className="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
              {p.industryLabel}
            </label>
            <input
              type="text"
              value={industry}
              onChange={(e) => setIndustry(e.target.value)}
              className={input}
            />
          </div>
        </div>

        <div className={card}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{p.notificationsTitle}</h2>
          <div className="flex items-center justify-between gap-4">
            <span className="text-sm text-slate-600 dark:text-slate-300">{p.notifyLowStock}</span>
            <Toggle checked={notifyLowStock} onChange={setNotifyLowStock} />
          </div>
          <div className="flex items-center justify-between gap-4">
            <span className="text-sm text-slate-600 dark:text-slate-300">{p.notifyDelayedShipment}</span>
            <Toggle checked={notifyDelayed} onChange={setNotifyDelayed} />
          </div>
        </div>

        <div className={card}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{p.integrationsTitle}</h2>
          {integrations.map((i) => (
            <div key={i.name} className="flex items-center justify-between gap-4">
              <div className="flex items-center gap-3">
                <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-brand-600 dark:bg-white/5 dark:text-brand-400">
                  <Plug className="h-4 w-4" />
                </div>
                <span className="text-sm text-slate-600 dark:text-slate-300">{i.name}</span>
              </div>
              {i.status === "connected" ? (
                <span className="flex items-center gap-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                  <span className="h-1.5 w-1.5 rounded-full bg-emerald-500 dark:bg-emerald-400" />
                  {p.connected}
                </span>
              ) : (
                <button
                  type="button"
                  onClick={() => connect(i.name)}
                  className="rounded-full border border-brand-300 dark:border-brand-500/40 px-3 py-1 text-xs font-medium text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-600/10 transition-colors"
                >
                  {p.connect}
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
          {saved ? p.saved : p.save}
        </button>
      </form>
    </motion.div>
  );
}
