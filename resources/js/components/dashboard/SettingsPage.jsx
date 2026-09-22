import { useState } from "react";
import { motion } from "framer-motion";
import { Check } from "lucide-react";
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

export default function SettingsPage() {
  const { t } = useLanguage();
  const s = t.dashboard.supervisor.settings;

  const [platformName, setPlatformName] = useState("Intelligence Logistique");
  const [supportEmail, setSupportEmail] = useState("support@intelligence-logistique.com");
  const [require2fa, setRequire2fa] = useState(true);
  const [sessionTimeout, setSessionTimeout] = useState(false);
  const [notifyNewCompany, setNotifyNewCompany] = useState(true);
  const [notifySuspicious, setNotifySuspicious] = useState(true);
  const [saved, setSaved] = useState(false);

  const handleSave = (e) => {
    e.preventDefault();
    setSaved(true);
    setTimeout(() => setSaved(false), 2000);
  };

  return (
    <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{s.title}</h1>
      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{s.subtitle}</p>

      <form onSubmit={handleSave} className="mt-6 space-y-5 max-w-2xl">
        <div className={card}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{s.generalTitle}</h2>
          <div>
            <label className="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
              {s.platformNameLabel}
            </label>
            <input
              type="text"
              value={platformName}
              onChange={(e) => setPlatformName(e.target.value)}
              className={input}
            />
          </div>
          <div>
            <label className="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
              {s.supportEmailLabel}
            </label>
            <input
              type="email"
              value={supportEmail}
              onChange={(e) => setSupportEmail(e.target.value)}
              className={input}
            />
          </div>
        </div>

        <div className={card}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{s.securityTitle}</h2>
          <div className="flex items-center justify-between gap-4">
            <span className="text-sm text-slate-600 dark:text-slate-300">{s.require2fa}</span>
            <Toggle checked={require2fa} onChange={setRequire2fa} />
          </div>
          <div className="flex items-center justify-between gap-4">
            <span className="text-sm text-slate-600 dark:text-slate-300">{s.sessionTimeout}</span>
            <Toggle checked={sessionTimeout} onChange={setSessionTimeout} />
          </div>
        </div>

        <div className={card}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{s.notificationsTitle}</h2>
          <div className="flex items-center justify-between gap-4">
            <span className="text-sm text-slate-600 dark:text-slate-300">{s.notifyNewCompany}</span>
            <Toggle checked={notifyNewCompany} onChange={setNotifyNewCompany} />
          </div>
          <div className="flex items-center justify-between gap-4">
            <span className="text-sm text-slate-600 dark:text-slate-300">{s.notifySuspicious}</span>
            <Toggle checked={notifySuspicious} onChange={setNotifySuspicious} />
          </div>
        </div>

        <button
          type="submit"
          className="inline-flex items-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors"
        >
          {saved && <Check className="h-4 w-4" />}
          {saved ? s.saved : s.save}
        </button>
      </form>
    </motion.div>
  );
}
