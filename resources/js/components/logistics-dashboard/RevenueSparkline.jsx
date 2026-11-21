import { AreaChart, Area, ResponsiveContainer } from "recharts";

/**
 * The recharts half of RevenueKpiCard, split out so the card's figure and
 * label render immediately while the recharts chunk loads in the background
 * (see that component for the `lazy()` + `<Suspense>` wiring). The wrapper
 * that reserves the plot's height stays in RevenueKpiCard, so nothing shifts.
 *
 * 32px sparkline on the accent series, flat light fill, no gradient.
 */
export default function RevenueSparkline({ data }) {
  return (
    <ResponsiveContainer width="100%" height="100%">
      <AreaChart data={data} margin={{ top: 2, right: 0, bottom: 2, left: 0 }}>
        <Area
          type="monotone"
          dataKey="v"
          stroke="var(--chart-1)"
          strokeWidth={1.5}
          fill="var(--chart-1)"
          fillOpacity={0.12}
          isAnimationActive={false}
        />
      </AreaChart>
    </ResponsiveContainer>
  );
}
