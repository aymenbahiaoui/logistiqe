import { motion } from "framer-motion";
import { Truck, Gauge, MapPin } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";

const stops = [
  { x: 12, y: 82 },
  { x: 38, y: 58 },
  { x: 60, y: 68 },
  { x: 88, y: 22 },
];

const path = `M${stops[0].x} ${stops[0].y} C ${stops[1].x - 8} ${stops[0].y}, ${
  stops[1].x - 8
} ${stops[1].y}, ${stops[1].x} ${stops[1].y} S ${stops[2].x + 6} ${
  stops[1].y + 16
}, ${stops[2].x} ${stops[2].y} S ${stops[3].x - 6} ${stops[3].y + 12}, ${
  stops[3].x
} ${stops[3].y}`;

export default function HeroGraphic() {
  const { t } = useLanguage();

  return (
    <div className="relative mx-auto aspect-square w-full max-w-md">
      <div className="absolute inset-0 rounded-[2rem] border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.03]" />
      <div className="absolute inset-6 rounded-full border border-dashed border-slate-200 dark:border-white/10" />

      <svg viewBox="0 0 100 100" className="absolute inset-0 h-full w-full">
        <path
          d={path}
          fill="none"
          stroke="#3b7dfa"
          strokeWidth="0.6"
          strokeDasharray="2.2 2.2"
          opacity="0.55"
        />
        {stops.map((s, i) => (
          <circle key={i} cx={s.x} cy={s.y} r="1.4" fill="#3b7dfa" />
        ))}
      </svg>

      <motion.div
        className="absolute flex h-10 w-10 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-brand-600 text-white shadow-lg shadow-brand-600/40"
        initial={{ left: `${stops[0].x}%`, top: `${stops[0].y}%` }}
        animate={{
          left: stops.map((s) => `${s.x}%`),
          top: stops.map((s) => `${s.y}%`),
        }}
        transition={{ duration: 7, repeat: Infinity, ease: "easeInOut" }}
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
        className="absolute bottom-24 right-0 flex items-center gap-2 rounded-xl border border-slate-200 dark:border-white/10 bg-white/90 dark:bg-navy-900/90 px-3 py-2 shadow-lg"
      >
        <MapPin className="h-4 w-4 text-brand-500 dark:text-brand-400" />
        <span className="text-xs font-medium text-ink-900 dark:text-white whitespace-nowrap">
          {t.hero.chips.route}
        </span>
      </motion.div>
    </div>
  );
}
