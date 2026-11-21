import { Lock, Headphones } from "lucide-react";
import Logo from "../Logo";
import { cx } from "../ui/cx";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict } from "../../i18n/dashboardDict";

export default function Footer({ className }) {
  const t = useT(dashboardDict);
  return (
    <footer
      className={cx(
        "flex min-h-8 shrink-0 flex-wrap items-center justify-between gap-x-4 gap-y-1 border-t border-line bg-surface px-3 py-1 text-meta text-fg-muted sm:px-4 lg:px-6",
        className
      )}
    >
      <div className="flex min-w-0 items-center gap-2">
        <Logo className="h-4 w-4 shrink-0" />
        <span className="font-medium text-fg-secondary">INTELLIGENCE LOGISTIQUE</span>
        <span className="hidden truncate md:inline">
          · {t.tagline}
        </span>
      </div>
      <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
        <span className="flex items-center gap-1 whitespace-nowrap">
          <Lock aria-hidden="true" className="h-3.5 w-3.5 shrink-0" />
          {t.security}
        </span>
        <span className="flex items-center gap-1 whitespace-nowrap">
          <Headphones aria-hidden="true" className="h-3.5 w-3.5 shrink-0" />
          {t.support}
        </span>
        <span className="num">v1.0.0</span>
      </div>
    </footer>
  );
}
