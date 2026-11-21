import { Truck } from "lucide-react";
import { shipmentsTracking } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

const dotClass = {
  emerald: "bg-emerald-500",
  blue: "bg-blue-500",
  amber: "bg-amber-500",
};

const textClass = {
  emerald: "text-emerald-600 dark:text-emerald-400",
  blue: "text-blue-600 dark:text-blue-400",
  amber: "text-amber-600 dark:text-amber-400",
};

export default function ShipmentsPanel() {
  const t = useT(dashboardDict);
  const trDate = (d) => d.split(" ").map((part) => tr(t, part)).join(" ");
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-center justify-between mb-3">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{t.shipmentsTitle}</h2>
        <a href="#" className="text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors">
          {t.seeAll} <span className="inline-block rtl:rotate-180">→</span>
        </a>
      </div>

      <ul className="space-y-3">
        {shipmentsTracking.map((s) => (
          <li key={s.ref} className="flex items-center gap-3">
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-600/15 text-brand-600 dark:text-brand-400">
              <Truck className="h-4.5 w-4.5" />
            </span>
            <div className="min-w-0 flex-1">
              <p className="text-[13px] font-medium text-slate-800 dark:text-slate-100 truncate">
                {s.ref} · {tr(t, s.route)}
              </p>
              <p className="text-[11px] text-slate-400 dark:text-slate-500">{trDate(s.date)}</p>
            </div>
            <span className={`flex shrink-0 items-center gap-1.5 text-xs font-medium ${textClass[s.statusColor]}`}>
              <span className={`h-1.5 w-1.5 rounded-full ${dotClass[s.statusColor]}`} />
              {tr(t, s.status)}
            </span>
          </li>
        ))}
      </ul>
    </div>
  );
}
