import { useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import { AlertTriangle, ArrowLeft, CheckCircle2, Copy, XCircle } from "lucide-react";
import { useT } from "../../i18n/LanguageContext";
import { importsDict } from "../../i18n/pages/imports";

// Card classes from StockPage.jsx; severity colors (emerald/amber/red) match
// the convention already used across the app for status badges (see
// StockPage's statusStyles and AlertsPanel's colorMap).
const card = "rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]";

const stat = (value, label, colorClass, Icon) => (
  <div className={card}>
    <div className="flex items-center gap-3">
      <span className={`flex h-10 w-10 items-center justify-center rounded-xl ${colorClass}`}>
        <Icon className="h-5 w-5" />
      </span>
      <div>
        <p className="text-2xl font-bold text-slate-900 dark:text-white">{value}</p>
        <p className="text-sm text-slate-500 dark:text-slate-400">{label}</p>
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
    <div className="min-h-screen bg-slate-50 dark:bg-navy-950 px-4 py-8 sm:px-8">
      <div className="mx-auto max-w-4xl space-y-4">
        <Link
          href={route("imports.mapping", dataImport.id)}
          className="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors"
        >
          <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
          {t.backMapping}
        </Link>

        <div>
          <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.reviewTitle}</h1>
          <p className="text-sm text-slate-500 dark:text-slate-400">{t.reviewSubtitle(dataImport.fichier)}</p>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          {stat(rapport.total, t.analysed, "bg-blue-800/15 text-blue-800 dark:text-blue-400", CheckCircle2)}
          {stat(rapport.valides, t.valid, "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300", CheckCircle2)}
          {stat(rapport.rejetees, t.rejected, "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300", XCircle)}
          {stat(rapport.doublons, t.duplicates, "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300", Copy)}
        </div>

        <div className={card}>
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">{t.rejected}</h2>
          {rapport.erreurs.length === 0 ? (
            <p className="text-sm text-slate-500 dark:text-slate-400">{t.noErrors}</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                    <th className="pb-2 pe-4 font-medium">{t.line}</th>
                    <th className="pb-2 font-medium">{t.reason}</th>
                  </tr>
                </thead>
                <tbody>
                  {rapport.erreurs.map((e, i) => (
                    <tr key={i} className="border-t border-slate-100 dark:border-white/5">
                      <td className="py-2.5 pe-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">{e.ligne}</td>
                      <td className="py-2.5 text-slate-700 dark:text-slate-200">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-1 text-xs font-medium text-red-700 dark:bg-red-500/15 dark:text-red-300">
                          <AlertTriangle className="h-3 w-3" />
                          {t.lineError(e.ligne, e.raison)}
                        </span>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
              {rapport.erreurs_tronquees && (
                <p className="mt-3 text-xs text-slate-400 dark:text-slate-500">
                  {t.truncated(rapport.erreurs.length)}
                </p>
              )}
            </div>
          )}
        </div>

        <form onSubmit={handleConfirm} className={`${card} space-y-4`}>
          <label className="flex items-start gap-2 text-sm text-slate-500 dark:text-slate-400 cursor-pointer select-none">
            <input
              type="checkbox"
              checked={reportSeen}
              onChange={(e) => setReportSeen(e.target.checked)}
              className="mt-0.5 h-4 w-4 rounded border-slate-300 bg-white accent-brand-600 dark:border-white/20 dark:bg-white/5"
            />
            {t.confirmCheck}
          </label>

          <button
            type="submit"
            disabled={!reportSeen || form.processing}
            className="inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors disabled:opacity-60"
          >
            {t.confirm}
          </button>
        </form>
      </div>
    </div>
  );
}
