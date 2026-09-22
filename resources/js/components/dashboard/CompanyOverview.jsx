import { motion } from "framer-motion";
import {
  TrendingUp,
  TrendingDown,
  ShieldCheck,
  Gauge,
  AlertTriangle,
  Truck,
  Package,
  Warehouse,
  ShoppingCart,
  Users,
  LineChart,
  ShieldAlert,
  UserCheck,
} from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";
import TrendChart from "./TrendChart";
import SegmentedBar from "./SegmentedBar";

const statIcons = [Truck, Gauge, ShieldCheck, AlertTriangle];
const agentIcons = [Package, Warehouse, Truck, ShoppingCart, Users, LineChart, ShieldAlert, UserCheck];
const agentStatuses = ["active", "active", "monitoring", "active", "monitoring", "active", "active", "monitoring"];

const statusStyles = {
  "Action needed": "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
  Completed: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  Warning: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
};

const card = "rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none";

export default function CompanyOverview() {
  const { t } = useLanguage();
  const d = t.dashboard;

  return (
    <>
      <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
        <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{d.welcome}</h1>
        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{d.welcomeSub}</p>
      </motion.div>

      <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        {d.stats.map((s, i) => {
          const Icon = statIcons[i];
          const positive = !s.change.trim().startsWith("-");
          return (
            <motion.div
              key={s.label}
              initial={{ opacity: 0, y: 12 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.5, delay: i * 0.06 }}
              className={`${card} p-5`}
            >
              <div className="flex items-center justify-between">
                <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-400">
                  <Icon className="h-5 w-5" />
                </div>
                <span
                  className={`flex items-center gap-1 text-xs font-semibold ${
                    positive ? "text-emerald-600 dark:text-emerald-400" : "text-red-600 dark:text-red-400"
                  }`}
                >
                  {positive ? <TrendingUp className="h-3.5 w-3.5" /> : <TrendingDown className="h-3.5 w-3.5" />}
                  {s.change}
                </span>
              </div>
              <p className="mt-4 text-2xl font-bold text-slate-900 dark:text-white">{s.value}</p>
              <p className="text-sm text-slate-500 dark:text-slate-400">{s.label}</p>
            </motion.div>
          );
        })}
      </div>

      <div className="grid lg:grid-cols-3 gap-5">
        <motion.div
          initial={{ opacity: 0, y: 12 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.5, delay: 0.15 }}
          className={`lg:col-span-2 ${card} p-6`}
        >
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-6">{d.chartTitle}</h2>
          <TrendChart values={d.chartOrders} labels={d.chartDays} />
        </motion.div>

        <motion.div
          initial={{ opacity: 0, y: 12 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.5, delay: 0.2 }}
          className={`${card} p-6`}
        >
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{d.shipmentsByStatusTitle}</h2>
          <SegmentedBar segments={d.shipmentStatus} />
        </motion.div>
      </div>

      <motion.div
        initial={{ opacity: 0, y: 12 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.5, delay: 0.22 }}
        className={`${card} p-6`}
      >
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{d.agentsTitle}</h2>
        <ul className="grid sm:grid-cols-2 gap-3">
          {t.aiAgents.agents.map((label, i) => {
            const Icon = agentIcons[i];
            const status = agentStatuses[i];
            return (
              <li key={label} className="flex items-center gap-3">
                <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-brand-600 dark:bg-white/5 dark:text-brand-400">
                  <Icon className="h-4 w-4" />
                </div>
                <span className="flex-1 text-sm text-slate-600 dark:text-slate-300 truncate">{label}</span>
                <span
                  className={`flex items-center gap-1.5 text-[11px] font-medium ${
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
              </li>
            );
          })}
        </ul>
      </motion.div>

      <motion.div
        initial={{ opacity: 0, y: 12 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.5, delay: 0.25 }}
        className={`${card} overflow-hidden`}
      >
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white px-6 pt-6 mb-4">{d.activityTitle}</h2>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-t border-slate-200 dark:border-white/10 text-left text-xs uppercase tracking-wider text-slate-400 dark:text-slate-500">
                {d.activityCols.map((c) => (
                  <th key={c} className="px-6 py-3 font-medium">
                    {c}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {d.activity.map((row) => (
                <tr key={row.event} className="border-t border-slate-100 dark:border-white/5">
                  <td className="px-6 py-3.5 text-slate-700 dark:text-slate-200">{row.event}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{row.location}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{row.time}</td>
                  <td className="px-6 py-3.5">
                    <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[row.status]}`}>
                      {d.statusLabels[row.status]}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </motion.div>
    </>
  );
}
