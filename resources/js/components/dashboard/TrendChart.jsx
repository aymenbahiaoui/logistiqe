import { useState } from "react";

const VIEW_W = 300;
const VIEW_H = 120;

export default function TrendChart({ values, labels, formatValue = (v) => v }) {
  const [hover, setHover] = useState(null);

  const min = Math.min(...values);
  const max = Math.max(...values);
  const range = max - min || 1;
  const pad = VIEW_H * 0.12;

  const points = values.map((v, i) => {
    const x = (i / (values.length - 1)) * VIEW_W;
    const y = VIEW_H - pad - ((v - min) / range) * (VIEW_H - pad * 2);
    return { x, y, v, label: labels[i] };
  });

  const linePath = points.map((p, i) => `${i === 0 ? "M" : "L"}${p.x},${p.y}`).join(" ");
  const areaPath = `${linePath} L${points[points.length - 1].x},${VIEW_H} L${points[0].x},${VIEW_H} Z`;

  const gridLines = [0.25, 0.5, 0.75];
  const active = hover !== null ? points[hover] : points[points.length - 1];

  return (
    <div className="relative">
      <svg
        viewBox={`0 0 ${VIEW_W} ${VIEW_H}`}
        preserveAspectRatio="none"
        className="w-full h-40"
      >
        {gridLines.map((g) => (
          <line
            key={g}
            x1="0"
            x2={VIEW_W}
            y1={VIEW_H * g}
            y2={VIEW_H * g}
            className="stroke-slate-200 dark:stroke-white/10"
            strokeWidth="1"
          />
        ))}

        <path d={areaPath} className="fill-brand-600 dark:fill-brand-400" fillOpacity="0.12" />
        <path
          d={linePath}
          fill="none"
          className="stroke-brand-600 dark:stroke-brand-400"
          strokeWidth="2"
          strokeLinecap="round"
          strokeLinejoin="round"
        />

        {points.map((p, i) => (
          <circle
            key={`hit-${i}`}
            cx={p.x}
            cy={p.y}
            r="8"
            fill="transparent"
            onMouseEnter={() => setHover(i)}
            onMouseLeave={() => setHover(null)}
            className="cursor-pointer"
          />
        ))}

        <circle
          cx={active.x}
          cy={active.y}
          r="4"
          className="fill-brand-600 dark:fill-brand-400 stroke-white dark:stroke-navy-900"
          strokeWidth="2"
        />
      </svg>

      <div
        className="absolute -translate-x-1/2 -translate-y-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs shadow-md dark:border-white/10 dark:bg-navy-800 pointer-events-none transition-opacity"
        style={{
          left: `${(active.x / VIEW_W) * 100}%`,
          top: `${(active.y / VIEW_H) * 100 - 4}%`,
        }}
      >
        <p className="font-semibold text-slate-900 dark:text-white whitespace-nowrap">
          {formatValue(active.v)}
        </p>
        <p className="text-slate-400 dark:text-slate-500 whitespace-nowrap">{active.label}</p>
      </div>

      <div className="mt-2 flex justify-between text-[11px] text-slate-400 dark:text-slate-500">
        {labels.map((l) => (
          <span key={l}>{l}</span>
        ))}
      </div>
    </div>
  );
}
