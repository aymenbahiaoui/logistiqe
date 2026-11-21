import { Sparkles, PackagePlus, ArrowLeftRight, Tag } from "lucide-react";
import { aiRecommendations } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";
import Panel from "../ui/Panel";
import TextLink from "../ui/TextLink";

const icons = { PackagePlus, ArrowLeftRight, Tag };

// Mock data (audit/known-debt.md A6), shown as found.
export default function AiRecommendations() {
  const t = useT(dashboardDict);
  return (
    <Panel
      flush
      title={
        <span className="flex items-center gap-2">
          <Sparkles aria-hidden="true" className="h-4 w-4 text-accent-text" />
          {t.aiTitle}
        </span>
      }
      actions={
        <TextLink href="#">
          {t.seeAll} <span className="inline-block rtl:rotate-180">→</span>
        </TextLink>
      }
    >
      <ul className="divide-y divide-line-subtle">
        {aiRecommendations.map((r) => {
          const Icon = icons[r.icon];
          return (
            <li key={r.title} className="flex items-start gap-3 px-4 py-3">
              <Icon aria-hidden="true" className="mt-0.5 h-4 w-4 shrink-0 text-fg-muted" />
              <div className="min-w-0">
                <p className="text-body font-medium text-fg">{tr(t, r.title)}</p>
                <p className="text-meta text-fg-muted">{tr(t, r.subtitle)}</p>
              </div>
            </li>
          );
        })}
      </ul>
    </Panel>
  );
}
