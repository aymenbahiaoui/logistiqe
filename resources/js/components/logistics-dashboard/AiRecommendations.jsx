import { Sparkles, PackagePlus, ArrowLeftRight, Tag } from "lucide-react";
import { aiRecommendations } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

const icons = { PackagePlus, ArrowLeftRight, Tag };

const colorMap = {
  blue: "bg-blue-800/15 text-blue-800 dark:text-blue-400",
  violet: "bg-blue-800/15 text-blue-800 dark:text-blue-400",
  emerald: "bg-blue-800/15 text-blue-800 dark:text-blue-400",
};

export default function AiRecommendations() {
  const t = useT(dashboardDict);
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-center justify-between mb-4">
        <h2 className="flex items-center gap-2 text-sm font-semibold text-slate-900 dark:text-white">
          <Sparkles className="h-4 w-4 text-brand-500" />
          {t.aiTitle}
        </h2>
        <a href="#" className="text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors">
          {t.seeAll} <span className="inline-block rtl:rotate-180">→</span>
        </a>
      </div>

      <ul className="space-y-3">
        {aiRecommendations.map((r) => {
          const Icon = icons[r.icon];
          return (
            <li key={r.title} className="flex items-start gap-3">
              <span className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${colorMap[r.color]}`}>
                <Icon className="h-4.5 w-4.5" />
              </span>
              <div>
                <p className="text-[13px] font-medium text-slate-800 dark:text-slate-100">{tr(t, r.title)}</p>
                <p className="text-[11px] text-slate-400 dark:text-slate-500">{tr(t, r.subtitle)}</p>
              </div>
            </li>
          );
        })}
      </ul>
    </div>
  );
}
