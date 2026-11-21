import { useState } from "react";
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer } from "recharts";
import { demandChartData, defaultActiveChartIndex } from "../../data/dashboardData";
import { useLanguage, useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";
import ChartFrame, { toggleKey } from "../charts/ChartFrame";
import { SERIES, SERIES_BG, axisProps, gridProps, lineCursor, tooltipClass } from "../charts/chartTheme";

// Palette position of each series (legend swatch, line and tooltip agree).
const SERIES_INDEX = { ventesReelles: 0, previsionsIA: 1 };

function CustomTooltip({ active, payload, label }) {
  const { locale } = useLanguage();
  const t = useT(dashboardDict);
  if (!active || !payload?.length) return null;
  return (
    <div className={tooltipClass}>
      <p className="mb-1 font-medium text-fg">{tr(t, label)}</p>
      {payload.map((entry) => (
        <p key={entry.dataKey} className="flex items-center gap-2 text-fg-secondary">
          <span aria-hidden="true" className={`h-2 w-2 shrink-0 rounded-full ${SERIES_BG[SERIES_INDEX[entry.dataKey]]}`} />
          {entry.name} : <span className="num font-medium text-fg">{entry.value.toLocaleString(locale)}</span>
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
  const [hidden, setHidden] = useState(() => new Set());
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

  const series = [
    { key: "ventesReelles", label: t.realSales, index: SERIES_INDEX.ventesReelles },
    { key: "previsionsIA", label: t.aiForecast, index: SERIES_INDEX.previsionsIA, dashed: true },
  ];

  return (
    <ChartFrame
      title={t.demandTitle}
      series={series}
      hidden={hidden}
      onToggle={(key) => setHidden((h) => toggleKey(h, key))}
    >
      <ResponsiveContainer width="100%" height="100%">
        <LineChart data={data} margin={{ top: 8, right: 8, bottom: 0, left: 0 }}>
          <CartesianGrid {...gridProps} />
          <XAxis dataKey="date" {...axisProps} />
          <YAxis
            domain={[0, domainMax]}
            ticks={ticks}
            tickFormatter={(v) => (v >= 1000 ? `${v / 1000}K` : `${v}`)}
            {...axisProps}
            width={44}
          />
          <Tooltip content={<CustomTooltip />} defaultIndex={activeIndex} cursor={lineCursor} isAnimationActive={false} />
          <Line
            type="monotone"
            dataKey="ventesReelles"
            name={t.realSales}
            hide={hidden.has("ventesReelles")}
            stroke={SERIES[SERIES_INDEX.ventesReelles]}
            strokeWidth={2}
            dot={false}
            activeDot={{ r: 4, strokeWidth: 0 }}
            isAnimationActive={false}
          />
          <Line
            type="monotone"
            dataKey="previsionsIA"
            name={t.aiForecast}
            hide={hidden.has("previsionsIA")}
            stroke={SERIES[SERIES_INDEX.previsionsIA]}
            strokeWidth={2}
            strokeDasharray="5 4"
            dot={false}
            activeDot={{ r: 4, strokeWidth: 0 }}
            isAnimationActive={false}
          />
        </LineChart>
      </ResponsiveContainer>
    </ChartFrame>
  );
}
