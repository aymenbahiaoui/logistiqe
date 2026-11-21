import { PieChart, Pie, Cell, ResponsiveContainer } from "recharts";
import { stockBreakdown, stockTotalUnits } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

export default function StockDonut() {
  const t = useT(dashboardDict);
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.stockSplit}</h2>

      <div className="relative mx-auto h-[170px] w-[170px]">
        <ResponsiveContainer width="100%" height="100%">
          <PieChart>
            <Pie
              data={stockBreakdown}
              dataKey="value"
              nameKey="label"
              innerRadius={54}
              outerRadius={78}
              paddingAngle={2}
              cornerRadius={6}
              stroke="none"
              isAnimationActive={false}
            >
              {stockBreakdown.map((entry) => (
                <Cell key={entry.label} fill={entry.color} />
              ))}
            </Pie>
          </PieChart>
        </ResponsiveContainer>
        <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
          <span className="text-lg font-bold text-slate-900 dark:text-white">{stockTotalUnits}</span>
          <span className="text-[11px] text-slate-400 dark:text-slate-500">{t.totalStock}</span>
        </div>
      </div>

      <ul className="mt-4 space-y-2">
        {stockBreakdown.map((entry) => (
          <li key={entry.label} className="flex items-center gap-2 text-sm">
            <span className="h-2.5 w-2.5 shrink-0 rounded-full" style={{ backgroundColor: entry.color }} />
            <span className="flex-1 text-slate-600 dark:text-slate-300 truncate">{tr(t, entry.label)}</span>
            <span className="font-medium text-slate-900 dark:text-white">{entry.value}%</span>
          </li>
        ))}
      </ul>
    </div>
  );
}
