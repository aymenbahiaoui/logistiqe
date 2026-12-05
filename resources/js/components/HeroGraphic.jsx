import { motion } from "framer-motion";
import { Truck, Gauge, MapPin } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";
import { useSiteT } from "../i18n/useSiteT";

// Real geography (lat, lon): north-west Morocco and the Strait of Gibraltar.
const LAT_MAX = 36.3;
const LAT_MIN = 33.2;
const LON_MIN = -8.5;
const LON_MAX = -4.72; // 3.78° of longitude ≈ 3.1° of latitude at 35°N → square map

const project = ([lat, lon]) => ({
  x: ((lon - LON_MIN) / (LON_MAX - LON_MIN)) * 100,
  y: ((LAT_MAX - lat) / (LAT_MAX - LAT_MIN)) * 100,
});

const toPoints = (coords) => coords.map(project).map((p) => `${p.x.toFixed(2)},${p.y.toFixed(2)}`).join(" ");

// Morocco: Atlantic coast from El Jadida to Tangier, then the Mediterranean coast east.
const morocco = [
  [33.2, -8.5], [33.29, -8.34], [33.6, -7.62], [33.7, -7.38], [33.85, -7.03], [34.03, -6.84],
  [34.26, -6.67], [34.7, -6.45], [35.2, -6.16], [35.47, -6.04], [35.79, -5.92], [35.78, -5.81],
  [35.8, -5.74], [35.89, -5.32], [35.68, -5.3], [35.62, -5.27], [35.45, -5.09], [35.28, -4.87],
  [35.17, -4.72], [33.2, -4.72],
];

// Southern tip of Spain, across the Strait.
const spain = [[36.3, -6.25], [36.18, -6.04], [36.01, -5.6], [36.13, -5.45], [36.3, -5.3]];

// Route Casablanca → Rabat → Kénitra → Larache → Tangier (A1 motorway corridor).
const cities = {
  casablanca: { side: "start", coord: [33.6, -7.62], label: { fr: "Casablanca", en: "Casablanca", ar: "الدار البيضاء" } },
  rabat: { side: "end", coord: [34.02, -6.84], label: { fr: "Rabat", en: "Rabat", ar: "الرباط" } },
  tangier: { side: "end", coord: [35.76, -5.8], label: { fr: "Tanger", en: "Tangier", ar: "طنجة" } },
};
const waypoints = [
  cities.casablanca.coord,
  cities.rabat.coord,
  [34.26, -6.58],
  [35.19, -6.14],
  cities.tangier.coord,
].map(project);

// Smooth line through the waypoints (quadratic curves between midpoints).
const mid = (a, b) => ({ x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 });
let path = `M${waypoints[0].x} ${waypoints[0].y}`;
for (let i = 1; i < waypoints.length - 1; i++) {
  const m = mid(waypoints[i], waypoints[i + 1]);
  path += ` Q ${waypoints[i].x} ${waypoints[i].y}, ${m.x} ${m.y}`;
}
const last = waypoints[waypoints.length - 1];
path += ` L ${last.x} ${last.y}`;

// Truck keyframe timing proportional to the distance between waypoints.
const legs = waypoints.slice(1).map((p, i) => Math.hypot(p.x - waypoints[i].x, p.y - waypoints[i].y));
const total = legs.reduce((a, b) => a + b, 0);
const times = [0];
legs.forEach((d) => times.push(times[times.length - 1] + d / total));

export default function HeroGraphic() {
  const { lang } = useLanguage();
  const t = useSiteT();
  const cityDots = Object.values(cities).map((c) => ({ ...project(c.coord), side: c.side, name: c.label[lang] ?? c.label.fr }));

  return (
    <div dir="ltr" className="relative mx-auto aspect-square w-full max-w-md">
      <div className="absolute inset-0 overflow-hidden rounded-[2rem] border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.03]">
        <svg viewBox="0 0 100 100" className="absolute inset-0 h-full w-full" preserveAspectRatio="none">
          <polygon
            points={toPoints(morocco)}
            className="fill-slate-200/70 stroke-slate-300 dark:fill-white/[0.06] dark:stroke-white/15"
            strokeWidth="0.35"
            strokeLinejoin="round"
          />
          <polygon
            points={toPoints(spain)}
            className="fill-slate-200/70 stroke-slate-300 dark:fill-white/[0.06] dark:stroke-white/15"
            strokeWidth="0.35"
            strokeLinejoin="round"
          />
        </svg>
      </div>
      <div className="absolute inset-6 rounded-full border border-dashed border-slate-200 dark:border-white/10" />

      <svg viewBox="0 0 100 100" className="absolute inset-0 h-full w-full">
        <path
          d={path}
          fill="none"
          stroke="#3b7dfa"
          strokeWidth="0.6"
          strokeDasharray="2.2 2.2"
          opacity="0.7"
        />
        {cityDots.map((c) => (
          <g key={c.name}>
            <circle cx={c.x} cy={c.y} r="1.4" fill="#3b7dfa" />
            <text
              x={c.side === "end" ? c.x - 2.6 : c.x + 2.6}
              y={c.y + 1}
              fontSize="3.2"
              fontWeight="600"
              textAnchor={c.side}
              className="fill-slate-600 dark:fill-slate-300"
              style={{ paintOrder: "stroke" }}
            >
              {c.name}
            </text>
          </g>
        ))}
      </svg>

      <motion.div
        className="absolute flex h-10 w-10 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg shadow-brand-600/40"
        initial={{ left: `${waypoints[0].x}%`, top: `${waypoints[0].y}%` }}
        animate={{
          left: waypoints.map((p) => `${p.x}%`),
          top: waypoints.map((p) => `${p.y}%`),
        }}
        transition={{ duration: 9, repeat: Infinity, ease: "linear", times }}
      >
        <Truck className="h-5 w-5" />
      </motion.div>

      <motion.div
        animate={{ y: [0, 10, 0] }}
        transition={{ duration: 6, repeat: Infinity, ease: "easeInOut", delay: 0.5 }}
        className="absolute top-6 right-4 flex items-center gap-2 rounded-xl border border-slate-200 dark:border-white/10 bg-white/90 dark:bg-navy-900/90 px-3 py-2 shadow-lg"
      >
        <Gauge className="h-4 w-4 text-brand-500 dark:text-brand-400" />
        <span className="text-xs font-medium text-ink-900 dark:text-white whitespace-nowrap">
          {t.hero.chips.onTime}
        </span>
      </motion.div>

      <motion.div
        animate={{ y: [0, -8, 0] }}
        transition={{ duration: 4.5, repeat: Infinity, ease: "easeInOut", delay: 1 }}
        className="absolute bottom-8 right-0 flex items-center gap-2 rounded-xl border border-slate-200 dark:border-white/10 bg-white/90 dark:bg-navy-900/90 px-3 py-2 shadow-lg"
      >
        <MapPin className="h-4 w-4 text-brand-500 dark:text-brand-400" />
        <span className="text-xs font-medium text-ink-900 dark:text-white whitespace-nowrap">
          {t.hero.chips.route}
        </span>
      </motion.div>
    </div>
  );
}
