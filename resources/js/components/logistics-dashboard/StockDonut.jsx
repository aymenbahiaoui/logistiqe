import { PieChart, Pie, Cell, ResponsiveContainer } from "recharts";
import { stockBreakdown, stockTotalUnits } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";
import Panel from "../ui/Panel";
import { SERIES, SERIES_BG } from "../charts/chartTheme";

// Mock data (audit/known-debt.md A1), shown as found. Segment colours come
// from the chart palette by position instead of the dataset's hex values.
export default function StockDonut() {
  const t = useT(dashboardDict);
  return (
    <Panel title={t.stockSplit}>
      <div className="relative mx-auto h-44 w-44">
        <ResponsiveContainer width="100%" height="100%">
          <PieChart>
            <Pie
              data={stockBreakdown}
              dataKey="value"
              nameKey="label"
              innerRadius={58}
              outerRadius={82}
              paddingAngle={2}
              cornerRadius={2}
              stroke="none"
              isAnimationActive={false}
            >
              {stockBreakdown.map((entry, i) => (
                <Cell key={entry.label} fill={SERIES[i % SERIES.length]} />
              ))}
            </Pie>
          </PieChart>
        </ResponsiveContainer>
        <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
          <span className="num text-heading font-semibold text-fg">{stockTotalUnits}</span>
          <span className="text-label text-fg-muted">{t.totalStock}</span>
        </div>
      </div>

      <ul className="mt-4 space-y-2">
        {stockBreakdown.map((entry, i) => (
          <li key={entry.label} className="flex items-center gap-2 text-body">
            <span aria-hidden="true" className={`h-2 w-2 shrink-0 rounded-full ${SERIES_BG[i % SERIES_BG.length]}`} />
            <span className="flex-1 truncate text-fg-secondary">{tr(t, entry.label)}</span>
            <span className="num font-medium text-fg">{entry.value}%</span>
          </li>
        ))}
      </ul>
    </Panel>
  );
}
