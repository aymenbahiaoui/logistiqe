import { motion } from "framer-motion";
import { Package, Warehouse, Truck, ShoppingCart, Users, LineChart, ShieldAlert, UserCheck } from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";

const agentIcons = [Package, Warehouse, Truck, ShoppingCart, Users, LineChart, ShieldAlert, UserCheck];
const agentStatuses = ["active", "active", "monitoring", "active", "monitoring", "active", "active", "monitoring"];

export default function AIAgentsPage() {
  const { t } = useLanguage();
  const d = t.dashboard;
  const p = d.aiAgentsPage;

  return (
    <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{p.title}</h1>
      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{p.subtitle}</p>

      <div className="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none overflow-hidden">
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
              {t.aiAgents.agents.map((label, i) => {
                const Icon = agentIcons[i];
                const status = agentStatuses[i];
                return (
                  <tr key={label} className="border-t border-slate-100 dark:border-white/5">
                    <td className="px-6 py-3.5">
                      <div className="flex items-center gap-3">
                        <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-brand-600 dark:bg-white/5 dark:text-brand-400">
                          <Icon className="h-4 w-4" />
                        </div>
                        <span className="font-medium text-slate-700 dark:text-slate-200">{label}</span>
                      </div>
                    </td>
                    <td className="px-6 py-3.5">
                      <span
                        className={`flex w-fit items-center gap-1.5 text-xs font-medium ${
                          status === "active" ? "text-emerald-600 dark:text-emerald-400" : "text-amber-600 dark:text-amber-400"
                        }`}
                      >
                        <span
                          className={`h-1.5 w-1.5 rounded-full ${
                            status === "active" ? "bg-emerald-500 dark:bg-emerald-400" : "bg-amber-500 dark:bg-amber-400"
                          }`}
                        />
                        {d.agentsStatus[status]}
                      </span>
                    </td>
                    <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{p.tasksToday[i]}</td>
                    <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{p.lastActions[i]}</td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </div>
    </motion.div>
  );
}
