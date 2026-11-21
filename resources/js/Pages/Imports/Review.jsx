import { useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import { AlertTriangle, ArrowLeft, CheckCircle2, Copy, XCircle } from "lucide-react";
import { useT } from "../../i18n/LanguageContext";
import { importsDict } from "../../i18n/pages/imports";

// Card classes from StockPage.jsx; severity colors (emerald/amber/red) match
// the convention already used across the app for status badges (see
// StockPage's statusStyles and AlertsPanel's colorMap).
const card = "rounded-md border border-line bg-surface p-4";

const stat = (value, label, colorClass, Icon) => (
  <div className={card}>
    <div className="flex items-center gap-3">
      <span className={`flex h-10 w-10 items-center justify-center rounded-md ${colorClass}`}>
        <Icon className="h-5 w-5" />
      </span>
      <div>
        <p className="text-display font-semibold text-fg">{value}</p>
        <p className="text-body text-fg-muted">{label}</p>
      </div>
    </div>
  </div>
);

export default function Review({ dataImport }) {
  const t = useT(importsDict);
  const rapport = dataImport.rapport ?? { total: 0, valides: 0, rejetees: 0, doublons: 0, erreurs: [] };
  const [reportSeen, setReportSeen] = useState(false);
  const form = useForm({});

  const handleConfirm = (e) => {
    e.preventDefault();
    form.post(route("imports.confirm", dataImport.id));
  };

  return (
    <div className="app-shell min-h-screen bg-canvas text-body text-fg px-4 py-8 sm:px-8">
      <div className="mx-auto max-w-4xl space-y-4">
        <Link
          href={route("imports.mapping", dataImport.id)}
          className="inline-flex items-center gap-2 text-body text-fg-muted hover:text-fg transition-colors"
        >
          <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
          {t.backMapping}
        </Link>

        <div>
          <h1 className="text-title font-semibold text-fg">{t.reviewTitle}</h1>
          <p className="text-body text-fg-muted">{t.reviewSubtitle(dataImport.fichier)}</p>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {stat(rapport.total, t.analysed, "bg-info-subtle text-info", CheckCircle2)}
          {stat(rapport.valides, t.valid, "bg-success-subtle text-success", CheckCircle2)}
          {stat(rapport.rejetees, t.rejected, "bg-danger-subtle text-danger", XCircle)}
          {stat(rapport.doublons, t.duplicates, "bg-warning-subtle text-warning", Copy)}
        </div>

        <div className={card}>
          <h2 className="text-body font-semibold text-fg mb-4">{t.rejected}</h2>
          {rapport.erreurs.length === 0 ? (
            <p className="text-body text-fg-muted">{t.noErrors}</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-body">
                <thead>
                  <tr className="text-start label-caps text-fg-muted whitespace-nowrap">
                    <th className="pb-2 pe-4 font-medium">{t.line}</th>
                    <th className="pb-2 font-medium">{t.reason}</th>
                  </tr>
                </thead>
                <tbody>
                  {rapport.erreurs.map((e, i) => (
                    <tr key={i} className="border-t border-line-subtle">
                      <td className="py-3 pe-4 text-fg-muted whitespace-nowrap">{e.ligne}</td>
                      <td className="py-3 text-fg-secondary">
                        <span className="inline-flex items-center gap-2 rounded-sm bg-danger-subtle px-3 py-1 text-meta font-medium text-danger">
                          <AlertTriangle className="h-3 w-3" />
                          {t.lineError(e.ligne, e.raison)}
                        </span>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
              {rapport.erreurs_tronquees && (
                <p className="mt-3 text-meta text-fg-muted">
                  {t.truncated(rapport.erreurs.length)}
                </p>
              )}
            </div>
          )}
        </div>

        <form onSubmit={handleConfirm} className={`${card} space-y-4`}>
          <label className="flex items-start gap-2 text-body text-fg-muted cursor-pointer select-none">
            <input
              type="checkbox"
              checked={reportSeen}
              onChange={(e) => setReportSeen(e.target.checked)}
              className="mt-1 h-4 w-4 rounded-sm border-line-strong bg-surface text-accent"
            />
            {t.confirmCheck}
          </label>

          <button
            type="submit"
            disabled={!reportSeen || form.processing}
            className="inline-flex items-center justify-center gap-2 rounded-sm bg-accent hover:bg-accent-hover px-6 py-3 text-body font-semibold text-accent-fg transition-colors disabled:opacity-60"
          >
            {t.confirm}
          </button>
        </form>
      </div>
    </div>
  );
}
