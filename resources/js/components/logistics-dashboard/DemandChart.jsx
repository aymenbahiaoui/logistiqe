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
import { useLanguage, useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

function CustomTooltip({ active, payload, label }) {
  const { locale } = useLanguage();
  const t = useT(dashboardDict);
  if (!active || !payload?.length) return null;
  return (
    <div className="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs shadow-lg dark:border-white/10 dark:bg-navy-800">
      <p className="mb-1.5 font-semibold text-slate-900 dark:text-white">{tr(t, label)}</p>
      {payload.map((entry) => (
        <p key={entry.dataKey} className="flex items-center gap-1.5 text-slate-600 dark:text-slate-300">
          <span className="h-2 w-2 rounded-full" style={{ backgroundColor: entry.color }} />
          {entry.name} : {entry.value.toLocaleString(locale)}
        </p>
      ))}
    </div>
  );
}

// Y axis scale. The former rule (ceil the max to the next hundred, then
// multiply by 5) always overshot: a 526-unit peak was plotted against a
// 0-1000 axis, so the curve stayed squashed in the lower half. Instead,
// pick a "nice" step — 1, 1.5, 2, 2.5, 3, 4, 5 or 7.5 times a power of ten,
// the values that read well as axis labels — small enough that the largest
// plotted value nearly fills the plot area. The number of gridlines
// therefore varies with the data (4 to 6), which is what lets the ceiling
// sit just above the peak instead of far above it.
const INTERVALLES_CIBLE = 5;
const PALIERS = [1, 1.5, 2, 2.5, 3, 4, 5, 7.5, 10];
// Headroom kept above the tallest point, so a peak that lands exactly on a
// round value (1000 units, say) is not drawn flush against the top gridline
// with its dot half outside the plot area.
const MARGE_HAUTE = 0.1;

function pasArrondi(valeurBrute) {
  if (!(valeurBrute > 0)) return 1;
  const magnitude = 10 ** Math.floor(Math.log10(valeurBrute));
  const normalise = valeurBrute / magnitude;
  const palier = PALIERS.find((p) => normalise <= p) ?? 10;
  // Quantities are counted in units: never label an axis in fractions.
  return Math.max(1, Math.round(palier * magnitude));
}

export default function DemandChart({ data: rawData = demandChartData, activeIndex = defaultActiveChartIndex }) {
  const t = useT(dashboardDict);
  // Day labels like "5 Mai": translate the month token (see dashboardDict).
  const data = rawData.map((d) => ({
    ...d,
    date: String(d.date).split(" ").map((part) => tr(t, part)).join(" "),
  }));
  const maxValue = Math.max(
    0,
    ...data.flatMap((d) => [d.ventesReelles ?? 0, d.previsionsIA ?? 0])
  );
  // Evenly spaced ticks ending on the first "round" ceiling at or above the
  // largest value in the data, instead of the fixed 0-25000 scale the mock
  // data happened to fit: real data (product/company sales volumes) can be
  // a very different order of magnitude than the original mock figures.
  // An all-zero series (a company with no sales over the window) gets a
  // plain 0-100 axis rather than a scale invented out of nothing.
  const cible = maxValue * (1 + MARGE_HAUTE);
  const step = cible > 0 ? pasArrondi(cible / INTERVALLES_CIBLE) : 20;
  const paliers = cible > 0 ? Math.ceil(cible / step) : 5;
  const domainMax = step * paliers;
  const ticks = Array.from({ length: paliers + 1 }, (_, i) => i * step);

  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-center justify-between mb-4">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">
          {t.demandTitle}
        </h2>
        <div className="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
          <span className="flex items-center gap-1.5">
            <span className="h-2 w-2 rounded-full bg-brand-600" />
            {t.realSales}
          </span>
          <span className="flex items-center gap-1.5">
            <span className="h-2 w-2 rounded-full bg-blue-800" />
            {t.aiForecast}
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
              name={t.realSales}
              stroke="#2563eb"
              strokeWidth={2.5}
              dot={{ r: 3, fill: "#2563eb", strokeWidth: 0 }}
              activeDot={{ r: 5 }}
              fill="url(#ventesReellesFill)"
            />
            <Line
              type="monotone"
              dataKey="previsionsIA"
              name={t.aiForecast}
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
