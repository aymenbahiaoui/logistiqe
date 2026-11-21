import { toneClasses, toneForColor } from "../ui/status";
import { StatusDot } from "../ui/Chip";
import Panel from "../ui/Panel";
import TextLink from "../ui/TextLink";
import { shipmentsTracking } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

// Mock data (audit/known-debt.md A8), shown as found.
export default function ShipmentsPanel() {
  const t = useT(dashboardDict);
  const trDate = (d) => d.split(" ").map((part) => tr(t, part)).join(" ");
  return (
    <Panel
      flush
      title={t.shipmentsTitle}
      actions={
        <TextLink href="#">
          {t.seeAll} <span className="inline-block rtl:rotate-180">→</span>
        </TextLink>
      }
    >
      <ul className="divide-y divide-line-subtle">
        {shipmentsTracking.map((s) => {
          const tone = toneForColor(s.statusColor);
          return (
            <li key={s.ref} className="flex items-center gap-3 px-4 py-3">
              <div className="min-w-0 flex-1">
                <p className="truncate text-body text-fg">
                  <span className="font-mono text-meta font-medium">{s.ref}</span> · {tr(t, s.route)}
                </p>
                <p className="num text-meta text-fg-muted">{trDate(s.date)}</p>
              </div>
              <span className={`flex shrink-0 items-center gap-1.5 text-meta font-medium ${toneClasses(tone).text}`}>
                <StatusDot tone={tone} />
                {tr(t, s.status)}
              </span>
            </li>
          );
        })}
      </ul>
    </Panel>
  );
}
