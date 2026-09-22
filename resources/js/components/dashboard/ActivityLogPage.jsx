import { useState } from "react";
import { motion } from "framer-motion";
import { Building2, CreditCard, User } from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";

const typeIcons = { company: Building2, billing: CreditCard, user: User };
const typeStyles = {
  company: "bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-400",
  billing: "bg-blue-800/15 text-blue-800 dark:bg-blue-400/15 dark:text-blue-400",
  user: "bg-blue-800/10 text-blue-800/80 dark:bg-blue-400/10 dark:text-blue-400/80",
};

export default function ActivityLogPage() {
  const { t } = useLanguage();
  const s = t.dashboard.supervisor;
  const log = s.activityLog;
  const [filter, setFilter] = useState("all");

  const items = s.activity.filter((a) => filter === "all" || a.type === filter);

  return (
    <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{log.title}</h1>
      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{log.subtitle}</p>

      <div className="mt-6 flex rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/5 p-1 text-xs font-medium w-fit">
        {["all", "company", "billing", "user"].map((f) => (
          <button
            key={f}
            onClick={() => setFilter(f)}
            className={`rounded-lg px-3 py-1.5 transition-colors ${
              filter === f
                ? "bg-brand-600 text-white"
                : "text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
            }`}
          >
            {log.filters[f]}
          </button>
        ))}
      </div>

      <div className="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none p-6">
        <ul className="space-y-1">
          {items.map((a, i) => {
            const Icon = typeIcons[a.type];
            return (
              <li
                key={a.event + i}
                className="flex items-center gap-4 py-3 border-b border-slate-100 dark:border-white/5 last:border-0"
              >
                <div className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-lg ${typeStyles[a.type]}`}>
                  <Icon className="h-4.5 w-4.5" />
                </div>
                <span className="flex-1 text-sm text-slate-700 dark:text-slate-200">{a.event}</span>
                <span className="text-xs text-slate-400 dark:text-slate-500 shrink-0">{a.time}</span>
              </li>
            );
          })}
          {items.length === 0 && (
            <li className="py-10 text-center text-slate-400 dark:text-slate-500 text-sm">—</li>
          )}
        </ul>
      </div>
    </motion.div>
  );
}
