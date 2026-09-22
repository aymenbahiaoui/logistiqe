import { motion } from "framer-motion";
import { DollarSign, RefreshCcw, AlertOctagon } from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";

const statusStyles = {
  paid: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  pending: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  overdue: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
};

const card = "rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none";

export default function BillingPage() {
  const { t } = useLanguage();
  const s = t.dashboard.supervisor;
  const b = s.billing;

  const stats = [
    { icon: DollarSign, label: b.mrrLabel, value: "$45,180" },
    { icon: RefreshCcw, label: b.activeSubsLabel, value: "21" },
    { icon: AlertOctagon, label: b.overdueLabel, value: "1" },
  ];

  return (
    <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{b.title}</h1>
      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{b.subtitle}</p>

      <div className="mt-6 grid sm:grid-cols-3 gap-5">
        {stats.map(({ icon: Icon, label, value }) => (
          <div key={label} className={`${card} p-5`}>
            <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-600/15 dark:text-brand-400">
              <Icon className="h-5 w-5" />
            </div>
            <p className="mt-4 text-2xl font-bold text-slate-900 dark:text-white">{value}</p>
            <p className="text-sm text-slate-500 dark:text-slate-400">{label}</p>
          </div>
        ))}
      </div>

      <div className="mt-6 grid lg:grid-cols-3 gap-5">
        <div className={`${card} p-6`}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-5">{b.planBreakdownTitle}</h2>
          <ul className="space-y-4">
            {b.plans.map((p) => (
              <li key={p.name} className="flex items-center justify-between text-sm">
                <div>
                  <p className="font-medium text-slate-700 dark:text-slate-200">{p.name}</p>
                  <p className="text-xs text-slate-400 dark:text-slate-500">{p.companies}</p>
                </div>
                <span className="font-semibold text-slate-900 dark:text-white">{p.revenue}</span>
              </li>
            ))}
          </ul>
        </div>

        <div className={`lg:col-span-2 ${card} overflow-hidden`}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white px-6 pt-6 mb-4">{b.invoicesTitle}</h2>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-t border-slate-200 dark:border-white/10 text-left text-xs uppercase tracking-wider text-slate-400 dark:text-slate-500">
                  {b.invoiceCols.map((c) => (
                    <th key={c} className="px-6 py-3 font-medium">
                      {c}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {b.invoices.map((inv) => (
                  <tr key={inv.invoice} className="border-t border-slate-100 dark:border-white/5">
                    <td className="px-6 py-3.5 text-slate-700 dark:text-slate-200">{inv.company}</td>
                    <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{inv.invoice}</td>
                    <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{inv.amount}</td>
                    <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{inv.date}</td>
                    <td className="px-6 py-3.5">
                      <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[inv.status]}`}>
                        {b.statusOptions[inv.status]}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </motion.div>
  );
}
