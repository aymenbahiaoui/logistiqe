import { useEffect } from "react";
import { Link, usePoll } from "@inertiajs/react";
import { CheckCircle2, Clock3, XCircle } from "lucide-react";

// Card/progress styling copied from KpiCard.jsx (top accent bar, rounded
// card) and StockPage.jsx status badge colors.
const card = "rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]";

const statutLabels = {
  en_attente: "En attente",
  en_cours: "Import en cours",
  termine: "Import terminé",
  echec: "Échec de l'import",
};

export default function Progress({ dataImport }) {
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
    <div className="min-h-screen bg-slate-50 dark:bg-navy-950 px-4 py-8 sm:px-8">
      <div className="mx-auto max-w-2xl space-y-4">
        <div>
          <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Import de « {dataImport.fichier} »</h1>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            Étape 4 sur 4 — {statutLabels[dataImport.statut] ?? dataImport.statut}.
          </p>
        </div>

        <div className={card}>
          <div className="flex items-center gap-3 mb-4">
            <span
              className={`flex h-10 w-10 items-center justify-center rounded-xl ${
                isDone
                  ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                  : isFailed
                    ? "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300"
                    : "bg-blue-800/15 text-blue-800 dark:text-blue-400"
              }`}
            >
              {isDone ? (
                <CheckCircle2 className="h-5 w-5" />
              ) : isFailed ? (
                <XCircle className="h-5 w-5" />
              ) : (
                <Clock3 className="h-5 w-5 animate-pulse" />
              )}
            </span>
            <div>
              <p className="text-sm font-semibold text-slate-900 dark:text-white">
                {statutLabels[dataImport.statut] ?? dataImport.statut}
              </p>
              <p className="text-xs text-slate-500 dark:text-slate-400">
                {processed} ligne(s) traitée(s){total ? ` sur ${total}` : ""}
              </p>
            </div>
          </div>

          <div className="h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
            <div
              className="h-full rounded-full bg-brand-600 transition-all duration-500"
              style={{ width: `${isRunning ? percent : 100}%` }}
            />
          </div>

          <div className="mt-4 grid grid-cols-2 gap-4">
            <div>
              <p className="text-2xl font-bold text-emerald-600 dark:text-emerald-400">{dataImport.lignes_ok}</p>
              <p className="text-xs text-slate-500 dark:text-slate-400">Lignes importées</p>
            </div>
            <div>
              <p className="text-2xl font-bold text-red-600 dark:text-red-400">{dataImport.lignes_ko}</p>
              <p className="text-xs text-slate-500 dark:text-slate-400">Lignes rejetées</p>
            </div>
          </div>
        </div>

        {!isRunning && (
          <Link
            href={route("dashboard")}
            className="inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors"
          >
            Retour au tableau de bord
          </Link>
        )}
      </div>
    </div>
  );
}
