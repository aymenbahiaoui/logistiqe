import { ArrowUp } from "lucide-react";
import { AreaChart, Area, ResponsiveContainer } from "recharts";
import { revenueKpi as revenueKpiMock } from "../../data/dashboardData";

export default function RevenueKpiCard({ revenueKpi = revenueKpiMock }) {
  const data = revenueKpi.sparkline.map((v, i) => ({ i, v }));

  return (
    <div className="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03]">
      <span className="absolute inset-x-0 top-0 h-[3px] bg-blue-800 dark:bg-blue-400" />
      <span className="pointer-events-none absolute -top-6 -left-6 h-24 w-24 rounded-full bg-blue-800/20 dark:bg-blue-400/20 blur-2xl" />

      <div className="relative flex items-start justify-between">
        <p className="text-sm text-slate-500 dark:text-slate-400">{revenueKpi.label}</p>
        <span className="flex items-center gap-1 text-xs font-semibold text-blue-800 dark:text-blue-400">
          <ArrowUp className="h-3.5 w-3.5" />
          {revenueKpi.change}
        </span>
      </div>
      <p className="relative text-2xl font-bold text-slate-900 dark:text-white">{revenueKpi.value}</p>

      <div className="relative mt-2 h-12 w-full">
        <ResponsiveContainer width="100%" height="100%">
          <AreaChart data={data} margin={{ top: 0, right: 0, bottom: 0, left: 0 }}>
            <defs>
              <linearGradient id="revenueSparkline" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stopColor="#1e40af" stopOpacity={0.35} />
                <stop offset="100%" stopColor="#1e40af" stopOpacity={0} />
              </linearGradient>
            </defs>
            <Area
              type="monotone"
              dataKey="v"
              stroke="#1e40af"
              strokeWidth={2}
              fill="url(#revenueSparkline)"
              isAnimationActive={false}
            />
          </AreaChart>
        </ResponsiveContainer>
      </div>
    </div>
  );
}
