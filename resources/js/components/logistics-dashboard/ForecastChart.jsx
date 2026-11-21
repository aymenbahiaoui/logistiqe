import { useState } from "react";
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer } from "recharts";
import { forecastData } from "../../data/dashboardData";
import { useLanguage, useT } from "../../i18n/LanguageContext";
import ChartFrame, { toggleKey } from "../charts/ChartFrame";
import { SERIES, SERIES_BG, axisProps, barCursor, gridProps, tooltipClass } from "../charts/chartTheme";

const DICT = {
  fr: { title: "Prévision de la demande (prochaines 4 semaines)", forecast: "Demande prévue", sales: "Ventes estimées", week: "S" },
  en: { title: "Demand forecast (next 4 weeks)", forecast: "Forecast demand", sales: "Estimated sales", week: "W" },
  ar: { title: "توقع الطلب (الأسابيع الأربعة القادمة)", forecast: "الطلب المتوقع", sales: "المبيعات المقدرة", week: "أ" },
};

// Palette position of each series (legend swatch, bars and tooltip agree).
const SERIES_INDEX = { demandePrevue: 0, ventesEstimees: 4 };

function CustomTooltip({ active, payload, label }) {
  const { locale } = useLanguage();
  if (!active || !payload?.length) return null;
  return (
    <div className={tooltipClass}>
      <p className="mb-1 font-medium text-fg">{label}</p>
      {payload.map((entry) => (
        <p key={entry.dataKey} className="flex items-center gap-2 text-fg-secondary">
          <span aria-hidden="true" className={`h-2 w-2 shrink-0 rounded-full ${SERIES_BG[SERIES_INDEX[entry.dataKey]]}`} />
          {entry.name} : <span className="num font-medium text-fg">{entry.value.toLocaleString(locale)}</span>
        </p>
      ))}
    </div>
  );
}

export default function ForecastChart() {
  const t = useT(DICT);
  const [hidden, setHidden] = useState(() => new Set());
  const weekLabel = (w) => (typeof w === "string" ? w.replace(/^S(?=\d)/, t.week) : w);

  const series = [
    { key: "demandePrevue", label: t.forecast, index: SERIES_INDEX.demandePrevue },
    { key: "ventesEstimees", label: t.sales, index: SERIES_INDEX.ventesEstimees },
  ];

  return (
    <ChartFrame title={t.title} series={series} hidden={hidden} onToggle={(key) => setHidden((h) => toggleKey(h, key))}>
      <ResponsiveContainer width="100%" height="100%">
        {/* Bars start at zero (fixed domain [0, 20000] of the dataset). */}
        <BarChart data={forecastData} margin={{ top: 8, right: 8, bottom: 0, left: 0 }} barGap={4}>
          <CartesianGrid {...gridProps} />
          <XAxis dataKey="week" tickFormatter={weekLabel} {...axisProps} />
          <YAxis
            domain={[0, 20000]}
            ticks={[0, 5000, 10000, 15000, 20000]}
            tickFormatter={(v) => `${v / 1000}K`}
            {...axisProps}
            width={44}
          />
          <Tooltip content={<CustomTooltip />} cursor={barCursor} isAnimationActive={false} />
          <Bar
            dataKey="demandePrevue"
            name={t.forecast}
            hide={hidden.has("demandePrevue")}
            fill={SERIES[SERIES_INDEX.demandePrevue]}
            radius={[2, 2, 0, 0]}
            maxBarSize={12}
            isAnimationActive={false}
          />
          <Bar
            dataKey="ventesEstimees"
            name={t.sales}
            hide={hidden.has("ventesEstimees")}
            fill={SERIES[SERIES_INDEX.ventesEstimees]}
            radius={[2, 2, 0, 0]}
            maxBarSize={12}
            isAnimationActive={false}
          />
        </BarChart>
      </ResponsiveContainer>
    </ChartFrame>
  );
}
