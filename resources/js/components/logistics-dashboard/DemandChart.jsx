import {
  LineChart,
  Line,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
} from "recharts";
import { demandChartData, defaultActiveChartIndex } from "../../data/dashboardData";

function CustomTooltip({ active, payload, label }) {
  if (!active || !payload?.length) return null;
  return (
    <div className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-lg dark:border-white/10 dark:bg-navy-800">
      <p className="mb-1.5 font-semibold text-slate-900 dark:text-white">{label}</p>
      {payload.map((entry) => (
        <p key={entry.dataKey} className="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
          <span className="h-2 w-2 rounded-full" style={{ backgroundColor: entry.color }} />
          {entry.name} : {entry.value.toLocaleString("fr-FR")}
        </p>
      ))}
    </div>
  );
}

export default function DemandChart({ data = demandChartData, activeIndex = defaultActiveChartIndex }) {
  const maxValue = Math.max(
    0,
    ...data.flatMap((d) => [d.ventesReelles ?? 0, d.previsionsIA ?? 0])
  );
  // 5 evenly spaced ticks ending on a "round" ceiling above the largest
  // value in the data, instead of the fixed 0-25000 scale the mock data
  // happened to fit: real data (product/company sales volumes) can be a
  // very different order of magnitude than the original mock figures.
  const step = Math.ceil((maxValue || 25000) / 5 / 100) * 100 || 5000;
  const domainMax = step * 5;
  const ticks = [0, step, step * 2, step * 3, step * 4, domainMax];

  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-center justify-between mb-4">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">
          Évolution de la demande et des ventes
        </h2>
        <div className="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
          <span className="flex items-center gap-1.5">
            <span className="h-2 w-2 rounded-full bg-brand-600" />
            Ventes réelles
          </span>
          <span className="flex items-center gap-1.5">
            <span className="h-2 w-2 rounded-full bg-blue-800" />
            Prévisions IA
          </span>
        </div>
      </div>

      <div style={{ height: 230 }}>
        <ResponsiveContainer width="100%" height="100%">
          <LineChart data={data} margin={{ top: 10, right: 10, bottom: 0, left: -12 }}>
            <defs>
              <linearGradient id="ventesReellesFill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stopColor="#2563eb" stopOpacity={0.25} />
                <stop offset="100%" stopColor="#2563eb" stopOpacity={0} />
              </linearGradient>
            </defs>
            <CartesianGrid vertical={false} className="stroke-slate-200 dark:stroke-white/10" />
            <XAxis
              dataKey="date"
              tick={{ fontSize: 11, fill: "currentColor" }}
              className="text-slate-400 dark:text-slate-500"
              tickLine={false}
              axisLine={false}
            />
            <YAxis
              domain={[0, domainMax]}
              ticks={ticks}
              tickFormatter={(v) => (v >= 1000 ? `${v / 1000}K` : `${v}`)}
              tick={{ fontSize: 11, fill: "currentColor" }}
              className="text-slate-400 dark:text-slate-500"
              tickLine={false}
              axisLine={false}
              width={36}
            />
            <Tooltip
              content={<CustomTooltip />}
              defaultIndex={activeIndex}
              cursor={{ stroke: "currentColor", className: "text-slate-300 dark:text-white/20" }}
            />
            <Line
              type="monotone"
              dataKey="ventesReelles"
              name="Ventes réelles"
              stroke="#2563eb"
              strokeWidth={2.5}
              dot={{ r: 3, fill: "#2563eb", strokeWidth: 0 }}
              activeDot={{ r: 5 }}
              fill="url(#ventesReellesFill)"
            />
            <Line
              type="monotone"
              dataKey="previsionsIA"
              name="Prévisions IA"
              stroke="#1e40af"
              strokeWidth={2}
              strokeDasharray="5 4"
              dot={{ r: 3, fill: "#1e40af", strokeWidth: 0 }}
              activeDot={{ r: 5 }}
            />
          </LineChart>
        </ResponsiveContainer>
      </div>
    </div>
  );
}
