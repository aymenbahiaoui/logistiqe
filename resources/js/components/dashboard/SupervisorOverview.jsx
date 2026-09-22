import { motion } from "framer-motion";
import { Building2, Users2, Ban, TrendingUp, Eye, PauseCircle, PlayCircle, ArrowRight } from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";
import TrendChart from "./TrendChart";
import SegmentedBar from "./SegmentedBar";

const statIcons = [Building2, TrendingUp, Ban, Users2];
const card = "rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none";

export default function SupervisorOverview({ companies, onToggleStatus, onManageCompany, onNavigate }) {
  const { t } = useLanguage();
  const s = t.dashboard.supervisor;
  const previewCompanies = companies.slice(0, 4);
  const previewActivity = s.activity.slice(0, 5);
  const planSegments = s.billing.plans.map((p, i) => ({
    label: p.name,
    value: p.companies,
    displayValue: p.companies,
    colorClass: s.planColors[i],
  }));

  return (
    <>
      <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
        <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{s.welcome}</h1>
        <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{s.welcomeSub}</p>
      </motion.div>

      <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        {s.stats.map((stat, i) => {
          const Icon = statIcons[i];
          const positive = !stat.change.trim().startsWith("-");
          return (
            <motion.div
              key={stat.label}
              initial={{ opacity: 0, y: 12 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.5, delay: i * 0.06 }}
              className={`${card} p-5`}
            >
              <div className="flex items-center justify-between">
                <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-400">
                  <Icon className="h-5 w-5" />
                </div>
                <span className={`text-xs font-semibold ${positive ? "text-emerald-600 dark:text-emerald-400" : "text-red-600 dark:text-red-400"}`}>
                  {stat.change}
                </span>
              </div>
              <p className="mt-4 text-2xl font-bold text-slate-900 dark:text-white">{stat.value}</p>
              <p className="text-sm text-slate-500 dark:text-slate-400">{stat.label}</p>
            </motion.div>
          );
        })}
      </div>

      <div className="grid lg:grid-cols-3 gap-5">
        <motion.div
          initial={{ opacity: 0, y: 12 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.5, delay: 0.12 }}
          className={`lg:col-span-2 ${card} p-6`}
        >
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-6">{s.mrrTrendTitle}</h2>
          <TrendChart
            values={s.mrrTrendValues}
            labels={s.mrrTrendMonths}
            formatValue={(v) => `$${v.toLocaleString("en-US")}`}
          />
        </motion.div>

        <motion.div
          initial={{ opacity: 0, y: 12 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.5, delay: 0.16 }}
          className={`${card} p-6`}
        >
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{s.companiesByPlanTitle}</h2>
          <SegmentedBar segments={planSegments} />
        </motion.div>
      </div>

      <motion.div
        initial={{ opacity: 0, y: 12 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.5, delay: 0.15 }}
        className={`${card} overflow-hidden`}
      >
        <div className="flex items-center justify-between px-6 pt-6 mb-4">
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{s.companiesTitle}</h2>
          <button
            onClick={() => onNavigate(1)}
            className="flex items-center gap-1 text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors"
          >
            {s.viewAllCompanies}
            <ArrowRight className="h-3.5 w-3.5" />
          </button>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-t border-slate-200 dark:border-white/10 text-left text-xs uppercase tracking-wider text-slate-400 dark:text-slate-500">
                {s.companiesCols.map((c) => (
                  <th key={c} className="px-6 py-3 font-medium">
                    {c}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {previewCompanies.map((c) => (
                <tr key={c.name} className="border-t border-slate-100 dark:border-white/5">
                  <td className="px-6 py-3.5 text-slate-700 dark:text-slate-200 font-medium">{c.name}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{c.plan}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{c.users}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{c.mrr}</td>
                  <td className="px-6 py-3.5">
                    <span
                      className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ${
                        c.status === "active"
                          ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                          : "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300"
                      }`}
                    >
                      <span
                        className={`h-1.5 w-1.5 rounded-full ${
                          c.status === "active" ? "bg-emerald-500 dark:bg-emerald-400" : "bg-red-500 dark:bg-red-400"
                        }`}
                      />
                      {s.statusOptions[c.status]}
                    </span>
                  </td>
                  <td className="px-6 py-3.5">
                    <div className="flex items-center gap-3">
                      <button
                        onClick={() => onManageCompany(c.name)}
                        className="flex items-center gap-1 text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors"
                      >
                        <Eye className="h-3.5 w-3.5" />
                        {s.viewAction}
                      </button>
                      <button
                        onClick={() => onToggleStatus(c.name)}
                        className="flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors"
                      >
                        {c.status === "active" ? (
                          <>
                            <PauseCircle className="h-3.5 w-3.5" />
                            {s.suspendAction}
                          </>
                        ) : (
                          <>
                            <PlayCircle className="h-3.5 w-3.5" />
                            {s.activateAction}
                          </>
                        )}
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </motion.div>

      <motion.div
        initial={{ opacity: 0, y: 12 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.5, delay: 0.2 }}
        className={`${card} p-6`}
      >
        <div className="flex items-center justify-between mb-4">
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{s.activityTitle}</h2>
          <button
            onClick={() => onNavigate(3)}
            className="flex items-center gap-1 text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors"
          >
            {s.viewAllActivity}
            <ArrowRight className="h-3.5 w-3.5" />
          </button>
        </div>
        <ul className="space-y-3">
          {previewActivity.map((a) => (
            <li key={a.event} className="flex items-center justify-between text-sm">
              <span className="text-slate-600 dark:text-slate-300">{a.event}</span>
              <span className="text-xs text-slate-400 dark:text-slate-500 shrink-0 ml-4">{a.time}</span>
            </li>
          ))}
        </ul>
      </motion.div>
    </>
  );
}
