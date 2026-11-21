import { AreaChart, Area, ResponsiveContainer } from "recharts";

/**
 * The recharts half of RevenueKpiCard, split out so the card's figure and
 * label render immediately while the recharts chunk (~348 kB raw) loads in
 * the background — see that component for the `lazy()` + `<Suspense>` wiring.
 *
 * Markup, gradient stops and props are unchanged from the original inline
 * version; only the surrounding `<div className="relative mt-2 h-12 w-full">`
 * stayed behind in RevenueKpiCard, so the card's height never shifts.
 */
export default function RevenueSparkline({ data }) {
  return (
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
  );
}
