import { motion } from "framer-motion";
import { Warehouse, Gauge, Users } from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";

const statIcons = [Warehouse, Gauge, Users];
const statusStyles = {
  active: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  maintenance: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
};
const card = "rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none";

export default function WarehousesPage() {
  const { t } = useLanguage();
  const p = t.dashboard.warehouses;

  return (
    <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{p.title}</h1>
      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{p.subtitle}</p>

      <div className="mt-6 grid sm:grid-cols-3 gap-5">
        {p.stats.map((s, i) => {
          const Icon = statIcons[i];
          return (
            <div key={s.label} className={`${card} p-5`}>
              <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-400">
                <Icon className="h-5 w-5" />
              </div>
              <p className="mt-4 text-2xl font-bold text-slate-900 dark:text-white">{s.value}</p>
              <p className="text-sm text-slate-500 dark:text-slate-400">{s.label}</p>
            </div>
          );
        })}
      </div>

      <div className="mt-6 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        {p.items.map((w) => (
          <div key={w.name} className={`${card} p-5`}>
            <div className="flex items-start justify-between">
              <div>
                <h3 className="font-semibold text-slate-900 dark:text-white">{w.name}</h3>
                <p className="text-xs text-slate-400 dark:text-slate-500">{w.location}</p>
              </div>
              <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[w.status]}`}>
                {p.statusOptions[w.status]}
              </span>
            </div>

            <div className="mt-5">
              <div className="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1.5">
                <span>{p.utilizationLabel}</span>
                <span>{w.utilization}%</span>
              </div>
              <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                <div
                  className="h-full rounded-full bg-gradient-to-r from-brand-600 to-brand-400"
                  style={{ width: `${w.utilization}%` }}
                />
              </div>
            </div>

            <div className="mt-4 flex items-center gap-1.5 text-sm text-slate-500 dark:text-slate-400">
              <Users className="h-4 w-4" />
              {w.staff} {p.staffLabel}
            </div>
          </div>
        ))}
      </div>
    </motion.div>
  );
}
