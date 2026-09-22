import { TrendingUp, AlertTriangle, Sparkles } from "lucide-react";
import KpiCard from "../KpiCard";
import ForecastChart from "../ForecastChart";
import { analyticsStats, categoryPerformance, analyticsInsights } from "../../../data/dashboardData";

const insightIcons = { TrendingUp, AlertTriangle, Sparkles };

const insightColorMap = {
  emerald: "bg-emerald-500/15 text-emerald-600 dark:text-emerald-400",
  amber: "bg-amber-500/15 text-amber-600 dark:text-amber-400",
  blue: "bg-blue-500/15 text-blue-600 dark:text-blue-400",
};

const barColors = ["bg-blue-800", "bg-blue-800/70", "bg-blue-800/50", "bg-blue-800/30", "bg-slate-400"];

export default function AnalyticsPage() {
  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Analyses</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Performance globale, tendances par catégorie et insights générés par l'IA.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {analyticsStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div className="lg:col-span-2">
          <ForecastChart />
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
          <h2 className="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white mb-4">
            <Sparkles className="h-4 w-4 text-brand-500" />
            Insights IA
          </h2>
          <ul className="space-y-3">
            {analyticsInsights.map((insight) => {
              const Icon = insightIcons[insight.icon];
              return (
                <li key={insight.title} className="flex items-start gap-3">
                  <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${insightColorMap[insight.color]}`}>
                    <Icon className="h-4.5 w-4.5" />
                  </span>
                  <div>
                    <p className="text-[13px] font-medium text-slate-800 dark:text-slate-100">{insight.title}</p>
                    <p className="text-[11px] text-slate-400 dark:text-slate-500">{insight.subtitle}</p>
                  </div>
                </li>
              );
            })}
          </ul>
        </div>
      </div>

      <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Performance par catégorie</h2>
        <ul className="space-y-3">
          {categoryPerformance.map((c, i) => (
            <li key={c.label}>
              <div className="flex items-center justify-between text-sm mb-1">
                <span className="text-slate-600 dark:text-slate-300">{c.label}</span>
                <span className="font-medium text-slate-900 dark:text-white">
                  {c.revenue} <span className="text-slate-400 dark:text-slate-500">· {c.value}%</span>
                </span>
              </div>
              <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                <div className={`h-full rounded-full ${barColors[i % barColors.length]}`} style={{ width: `${c.value}%` }} />
              </div>
            </li>
          ))}
        </ul>
      </div>
    </div>
  );
}
