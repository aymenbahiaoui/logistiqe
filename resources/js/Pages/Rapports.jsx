
import AppLayout from "../components/layout/AppLayout";
import PageHeader from "../components/ui/PageHeader";
import { FileText, Users, Euro, ClipboardList, BarChart3, PackageCheck, Download, FileDown } from "lucide-react";
import { reportCategories, recentReports } from "../data/dashboardData";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict, tr } from "../i18n/dashboardDict";
import { rapportsDict } from "../i18n/pages/rapports";

/**
 * "Rapports" page — /rapports (App\Http\Controllers\ReportController).
 *
 * Shell copied verbatim from resources/js/Pages/Forecast.jsx. SidebarNav no
 * longer takes `active`/`onSelect`: real navigation only.
 *
 * Per this task's explicit scope, there is no "reporting engine" concept
 * anywhere in this codebase yet, so content below is copied UNCHANGED from
 * resources/js/components/logistics-dashboard/pages/ReportsPage.jsx,
 * including its two hardcoded data imports (`reportCategories`,
 * `recentReports`) — no real props are wired here, only a real, navigable
 * route. The "Générer le rapport"/download buttons have no backing route
 * (no report generation feature exists) and are left exactly as inert as
 * they already were in the mock (no `onClick` handler existed there either)
 * — the same "leave a not-yet-wired action inert" convention already
 * established elsewhere in this codebase.
 */
const icons = { FileText, Users, Euro, ClipboardList, BarChart3, PackageCheck };

export default function Rapports() {
  const t = useT(rapportsDict);
  const { lang } = useLanguage();
  const common = useT(dashboardDict);

  return (
    <AppLayout>
          <PageHeader title={t.title} description={t.subtitle} />

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {reportCategories.map((r) => {
              const Icon = icons[r.icon];
              return (
                <div
                  key={r.id}
                  className="rounded-md border border-line bg-surface p-4"
                >
                  <div className="flex h-10 w-10 items-center justify-center rounded-md bg-accent-subtle text-accent-text">
                    <Icon className="h-5 w-5" />
                  </div>
                  <h3 className="mt-3 text-body font-semibold text-fg">{tr(common, r.title)}</h3>
                  <p className="mt-1 text-meta text-fg-muted">{tr(common, r.description)}</p>
                  <a
                    href={route("rapports.generer", { type: r.id, lang })}
                    download
                    className="mt-4 flex items-center gap-2 text-meta font-medium text-accent-text hover:underline transition-colors"
                  >
                    <Download className="h-3.5 w-3.5" />
                    {t.generate}
                  </a>
                </div>
              );
            })}
          </div>

          <div className="rounded-md border border-line bg-surface p-4">
            <h2 className="text-heading font-semibold text-fg mb-4">{t.recent}</h2>
            <ul className="divide-y divide-line-subtle">
              {recentReports.map((r) => (
                <li key={r.name} className="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                  <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-sm bg-hover text-fg-muted">
                    <FileText className="h-4.5 w-4.5" />
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="text-body font-medium text-fg truncate">{tr(common, r.name)}</p>
                    <p className="text-label text-fg-muted">
                      {tr(common, r.date)} · {tr(common, r.size)}
                    </p>
                  </div>
                  <button
                    aria-label={t.download(tr(common, r.name))}
                    className="shrink-0 rounded-sm p-2 text-fg-muted hover:bg-hover hover:text-fg transition-colors"
                  >
                    <FileDown className="h-4 w-4" />
                  </button>
                </li>
              ))}
            </ul>
          </div>
        </AppLayout>
  );
}
