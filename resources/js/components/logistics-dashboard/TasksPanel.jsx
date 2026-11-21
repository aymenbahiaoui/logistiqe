import { useState } from "react";
import { Check } from "lucide-react";
import { dailyTasks } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

export default function TasksPanel() {
  const t = useT(dashboardDict);
  const [done, setDone] = useState({});

  const toggle = (id) => setDone((prev) => ({ ...prev, [id]: !prev[id] }));

  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03]">
      <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-3">{t.tasksTitle}</h2>

      <ul className="space-y-1">
        {dailyTasks.map((task) => {
          const checked = !!done[task.id];
          return (
            <li
              key={task.id}
              role="checkbox"
              aria-checked={checked}
              aria-label={tr(t, task.label)}
              tabIndex={0}
              onClick={() => toggle(task.id)}
              onKeyDown={(e) => {
                if (e.key === "Enter" || e.key === " ") {
                  e.preventDefault();
                  toggle(task.id);
                }
              }}
              className="flex items-center gap-3 rounded-lg py-1.5 px-1 -mx-1 cursor-pointer hover:bg-slate-50 dark:hover:bg-white/[0.04] focus-visible:ring-2 focus-visible:ring-brand-500/40 transition-colors"
            >
              <span
                aria-hidden="true"
                className={`flex h-4.5 w-4.5 shrink-0 items-center justify-center rounded border-2 transition-colors ${
                  checked
                    ? "border-brand-600 bg-brand-600"
                    : "border-slate-300 dark:border-white/20"
                }`}
              >
                {checked && <Check className="h-3 w-3 text-white" strokeWidth={3} />}
              </span>

              <span
                className={`flex-1 text-sm transition-colors ${
                  checked
                    ? "text-slate-400 line-through dark:text-slate-500"
                    : "text-slate-700 dark:text-slate-200"
                }`}
              >
                {tr(t, task.label)}
              </span>

              {task.priority === "high" && !checked && (
                <span className="shrink-0 rounded-full bg-red-500/15 px-2 py-0.5 text-[10px] font-semibold text-red-600 dark:text-red-400">
                  {t.highPriority}
                </span>
              )}

              <span className="shrink-0 text-[11px] text-slate-400 dark:text-slate-500">{task.time}</span>
            </li>
          );
        })}
      </ul>
    </div>
  );
}
