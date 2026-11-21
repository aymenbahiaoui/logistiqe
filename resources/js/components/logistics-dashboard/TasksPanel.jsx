import { useState } from "react";
import { Check } from "lucide-react";
import { dailyTasks } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";
import Panel from "../ui/Panel";
import { StatusChip } from "../ui/Chip";
import { cx } from "../ui/cx";

// Mock data (audit/known-debt.md A7), shown as found. Ticking is local state only, as before.
export default function TasksPanel() {
  const t = useT(dashboardDict);
  const [done, setDone] = useState({});

  const toggle = (id) => setDone((prev) => ({ ...prev, [id]: !prev[id] }));

  return (
    <Panel flush title={t.tasksTitle}>
      <ul className="divide-y divide-line-subtle">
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
              className="flex cursor-pointer items-center gap-3 px-4 py-2 transition-colors duration-150 hover:bg-hover"
            >
              <span
                aria-hidden="true"
                className={cx(
                  "flex h-4 w-4 shrink-0 items-center justify-center rounded-sm border",
                  checked ? "border-accent bg-accent text-accent-fg" : "border-line-strong bg-surface"
                )}
              >
                {checked && <Check className="h-3 w-3" />}
              </span>

              <span className={cx("flex-1 text-body", checked ? "text-fg-muted line-through" : "text-fg")}>
                {tr(t, task.label)}
              </span>

              {task.priority === "high" && !checked && <StatusChip tone="danger">{t.highPriority}</StatusChip>}

              <span className="num shrink-0 text-meta text-fg-muted">{task.time}</span>
            </li>
          );
        })}
      </ul>
    </Panel>
  );
}
