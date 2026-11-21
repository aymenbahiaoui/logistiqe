import { useState } from "react";
import { buttonClass } from "../../components/ui/Button";
import { Table, Th, Td } from "../../components/ui/table/Table";
import PageHeader from "../../components/ui/PageHeader";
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

        <PageHeader title={t.reviewTitle} description={t.reviewSubtitle(dataImport.fichier)} />

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {stat(rapport.total, t.analysed, "bg-info-subtle text-info", CheckCircle2)}
          {stat(rapport.valides, t.valid, "bg-success-subtle text-success", CheckCircle2)}
          {stat(rapport.rejetees, t.rejected, "bg-danger-subtle text-danger", XCircle)}
          {stat(rapport.doublons, t.duplicates, "bg-warning-subtle text-warning", Copy)}
        </div>

        <div className={card}>
          <h2 className="text-heading font-semibold text-fg mb-4">{t.rejected}</h2>
          {rapport.erreurs.length === 0 ? (
            <p className="text-body text-fg-muted">{t.noErrors}</p>
          ) : (
            <div className="overflow-x-auto">
              <Table inset>
                <thead>
                  <tr>
                    <Th className="pe-4">{t.line}</Th>
                    <Th>{t.reason}</Th>
                  </tr>
                </thead>
                <tbody>
                  {rapport.erreurs.map((e, i) => (
                    <tr key={i} className="">
                      <Td className="pe-4 text-fg-muted whitespace-nowrap">{e.ligne}</Td>
                      <Td className="text-fg-secondary">
                        <span className="inline-flex items-center gap-2 rounded-sm bg-danger-subtle px-3 py-1 text-meta font-medium text-danger">
                          <AlertTriangle className="h-3 w-3" />
                          {t.lineError(e.ligne, e.raison)}
                        </span>
                      </Td>
                    </tr>
                  ))}
                </tbody>
              </Table>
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
            className={`${buttonClass("primary", "md")} justify-center`}
          >
            {t.confirm}
          </button>
        </form>
      </div>
    </div>
  );
}
