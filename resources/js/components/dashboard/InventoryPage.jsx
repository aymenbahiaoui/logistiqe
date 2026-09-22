import { motion } from "framer-motion";
import { Boxes, AlertTriangle, DollarSign, RefreshCcw } from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";

const statIcons = [Boxes, AlertTriangle, DollarSign, RefreshCcw];
const statusStyles = {
  ok: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  low: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  critical: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
};
const card = "rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none";

export default function InventoryPage() {
  const { t } = useLanguage();
  const p = t.dashboard.inventory;

  return (
    <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{p.title}</h1>
      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{p.subtitle}</p>

      <div className="mt-6 grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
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

      <div className={`mt-6 ${card} overflow-hidden`}>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-xs uppercase tracking-wider text-slate-400 dark:text-slate-500">
                {p.cols.map((c) => (
                  <th key={c} className="px-6 py-4 font-medium">
                    {c}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {p.items.map((item) => (
                <tr key={item.sku} className="border-t border-slate-100 dark:border-white/5">
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{item.sku}</td>
                  <td className="px-6 py-3.5 text-slate-700 dark:text-slate-200 font-medium">{item.product}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{item.warehouse}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{item.stock.toLocaleString()}</td>
                  <td className="px-6 py-3.5">
                    <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[item.status]}`}>
                      {p.statusOptions[item.status]}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </motion.div>
  );
}
