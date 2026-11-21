import { AlertOctagon, CalendarClock, Clock3, Truck, UserPlus } from "lucide-react";
import { alertsFeed as alertsFeedMock } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

const icons = { AlertOctagon, CalendarClock, Clock3, Truck, UserPlus };

const colorMap = {
  red: { bg: "bg-red-500/15", text: "text-red-600 dark:text-red-400" },
  amber: { bg: "bg-amber-500/15", text: "text-amber-600 dark:text-amber-400" },
  blue: { bg: "bg-blue-800/15", text: "text-blue-800 dark:text-blue-400" },
  emerald: { bg: "bg-emerald-500/15", text: "text-emerald-600 dark:text-emerald-400" },
  violet: { bg: "bg-blue-800/15", text: "text-blue-800 dark:text-blue-400" },
};

export default function AlertsPanel({ alertsFeed = alertsFeedMock }) {
  const t = useT(dashboardDict);
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-center justify-between mb-3">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">{t.alertsTitle}</h2>
        <a href="#" className="text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors">
          {t.seeAll} <span className="inline-block rtl:rotate-180">→</span>
        </a>
      </div>

      <ul className="space-y-3">
        {alertsFeed.map((a) => {
          const Icon = icons[a.icon];
          const c = colorMap[a.color];
          return (
            <li key={a.title + a.time} className="flex items-start gap-3">
              <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${c.bg} ${c.text}`}>
                <Icon className="h-4.5 w-4.5" />
              </span>
              <div className="min-w-0 flex-1">
                <p className={`text-[13px] font-medium ${c.text}`}>{tr(t, a.title)}</p>
                <p className="text-xs text-slate-500 dark:text-slate-400 truncate">{a.detail}</p>
              </div>
              <span className="shrink-0 text-[11px] text-slate-400 dark:text-slate-500">{a.time}</span>
            </li>
          );
        })}
      </ul>
    </div>
  );
}
