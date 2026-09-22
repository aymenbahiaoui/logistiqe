import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer } from "recharts";
import { forecastData } from "../../data/dashboardData";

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

export default function ForecastChart() {
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-center justify-between mb-4">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">
          Prévision de la demande (prochaines 4 semaines)
        </h2>
        <div className="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
          <span className="flex items-center gap-1.5">
            <span className="h-2 w-2 rounded-full bg-brand-600" />
            Demande prévue
          </span>
          <span className="flex items-center gap-1.5">
            <span className="h-2 w-2 rounded-full bg-blue-800/50" />
            Ventes estimées
          </span>
        </div>
      </div>

      <div style={{ height: 230 }}>
        <ResponsiveContainer width="100%" height="100%">
          <BarChart data={forecastData} margin={{ top: 10, right: 10, bottom: 0, left: -12 }} barGap={4}>
            <CartesianGrid vertical={false} className="stroke-slate-200 dark:stroke-white/10" />
            <XAxis
              dataKey="week"
              tick={{ fontSize: 11, fill: "currentColor" }}
              className="text-slate-400 dark:text-slate-500"
              tickLine={false}
              axisLine={false}
            />
            <YAxis
              domain={[0, 20000]}
              ticks={[0, 5000, 10000, 15000, 20000]}
              tickFormatter={(v) => `${v / 1000}K`}
              tick={{ fontSize: 11, fill: "currentColor" }}
              className="text-slate-400 dark:text-slate-500"
              tickLine={false}
              axisLine={false}
              width={36}
            />
            <Tooltip content={<CustomTooltip />} cursor={{ fill: "currentColor", className: "text-slate-100 dark:text-white/5" }} />
            <Bar dataKey="demandePrevue" name="Demande prévue" fill="#2563eb" radius={[4, 4, 0, 0]} maxBarSize={8} />
            <Bar dataKey="ventesEstimees" name="Ventes estimées" fill="#1e40af" fillOpacity={0.5} radius={[4, 4, 0, 0]} maxBarSize={8} />
          </BarChart>
        </ResponsiveContainer>
      </div>
    </div>
  );
}
