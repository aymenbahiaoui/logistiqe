import { AlertOctagon, CalendarClock, Clock3, Truck, UserPlus } from "lucide-react";
import { toneClasses, toneForColor } from "../ui/status";
import Panel from "../ui/Panel";
import TextLink from "../ui/TextLink";
import { alertsFeed as alertsFeedMock } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

const icons = { AlertOctagon, CalendarClock, Clock3, Truck, UserPlus };

/**
 * Top alerts (deferred `alertsFeed` prop). The tone comes from the server's
 * colour key through the shared status vocabulary; the icon carries the
 * alert type. Row height is fixed (title and detail on one line each) so the
 * Deferred fallback in LogisticsDashboard reserves the same space.
 */
export default function AlertsPanel({ alertsFeed = alertsFeedMock }) {
  const t = useT(dashboardDict);
  return (
    <Panel
      flush
      title={t.alertsTitle}
      actions={
        <TextLink href="#">
          {t.seeAll} <span className="inline-block rtl:rotate-180">→</span>
        </TextLink>
      }
    >
      <ul className="divide-y divide-line-subtle">
        {alertsFeed.map((a) => {
          const Icon = icons[a.icon];
          const c = toneClasses(toneForColor(a.color));
          const title = tr(t, a.title);
          return (
            <li key={a.title + a.time} className="flex items-start gap-3 px-4 py-3">
              <Icon aria-hidden="true" className={`mt-0.5 h-4 w-4 shrink-0 ${c.text}`} />
              <div className="min-w-0 flex-1">
                <p title={title} className="truncate text-body font-medium text-fg">
                  {title}
                </p>
                <p title={a.detail} className="truncate text-meta text-fg-muted">
                  {a.detail}
                </p>
              </div>
              <span className="num shrink-0 text-meta text-fg-muted">{a.time}</span>
            </li>
          );
        })}
      </ul>
    </Panel>
  );
}
