import { useEffect } from "react";
import { Link, usePoll } from "@inertiajs/react";
import { CheckCircle2, Clock3, XCircle } from "lucide-react";
import { useT } from "../../i18n/LanguageContext";
import { importsDict } from "../../i18n/pages/imports";

// Card/progress styling copied from KpiCard.jsx (top accent bar, rounded
// card) and StockPage.jsx status badge colors.
const card = "rounded-md border border-line bg-surface p-4";

export default function Progress({ dataImport }) {
  const t = useT(importsDict);
  const statutLabels = t.status;
  const { stop } = usePoll(
    2000,
    { only: ["dataImport"] },
    { autoStart: dataImport.statut === "en_cours" }
  );

  useEffect(() => {
    if (dataImport.statut !== "en_cours") {
      stop();
    }
  }, [dataImport.statut, stop]);

  const total = dataImport.rapport?.total ?? dataImport.lignes_ok + dataImport.lignes_ko;
  const processed = dataImport.lignes_ok + dataImport.lignes_ko;
  const percent = total > 0 ? Math.min(100, Math.round((processed / total) * 100)) : 0;
  const isRunning = dataImport.statut === "en_cours" || dataImport.statut === "en_attente";
  const isDone = dataImport.statut === "termine";
  const isFailed = dataImport.statut === "echec";

  return (
    <div className="app-shell min-h-screen bg-canvas text-body text-fg px-4 py-8 sm:px-8">
      <div className="mx-auto max-w-2xl space-y-4">
        <div>
          <h1 className="text-title font-semibold text-fg">{t.progressTitle(dataImport.fichier)}</h1>
          <p className="text-body text-fg-muted">
            {t.progressStep(statutLabels[dataImport.statut] ?? dataImport.statut)}
          </p>
        </div>

        <div className={card}>
          <div className="flex items-center gap-3 mb-4">
            <span
              className={`flex h-10 w-10 items-center justify-center rounded-md ${
                isDone
                  ? "bg-success-subtle text-success"
                  : isFailed
                    ? "bg-danger-subtle text-danger"
                    : "bg-info-subtle text-info"
              }`}
            >
              {isDone ? (
                <CheckCircle2 className="h-5 w-5" />
              ) : isFailed ? (
                <XCircle className="h-5 w-5" />
              ) : (
                <Clock3 className="h-5 w-5" />
              )}
            </span>
            <div>
              <p className="text-body font-semibold text-fg">
                {statutLabels[dataImport.statut] ?? dataImport.statut}
              </p>
              <p className="text-meta text-fg-muted">
                {t.processed(processed, total)}
              </p>
            </div>
          </div>

          <div className="h-2 w-full overflow-hidden rounded-sm bg-hover">
            <div
              className="h-full rounded-sm bg-accent transition-[width] duration-150"
              style={{ width: `${isRunning ? percent : 100}%` }}
            />
          </div>

          <div className="mt-4 grid grid-cols-2 gap-4">
            <div>
              <p className="text-display font-semibold text-success">{dataImport.lignes_ok}</p>
              <p className="text-meta text-fg-muted">{t.imported}</p>
            </div>
            <div>
              <p className="text-display font-semibold text-danger">{dataImport.lignes_ko}</p>
              <p className="text-meta text-fg-muted">{t.rejected}</p>
            </div>
          </div>
        </div>

        {!isRunning && (
          <Link
            href={route("dashboard")}
            className="inline-flex items-center justify-center gap-2 rounded-sm bg-accent hover:bg-accent-hover px-6 py-3 text-body font-semibold text-accent-fg transition-colors"
          >
            {t.backDashboard}
          </Link>
        )}
      </div>
    </div>
  );
}
