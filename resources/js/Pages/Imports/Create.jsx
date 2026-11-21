import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft, ArrowRight, UploadCloud } from "lucide-react";
import { useT } from "../../i18n/LanguageContext";
import { importsDict } from "../../i18n/pages/imports";

// Visual style copied verbatim from the existing dashboard pages: card
// classes from logistics-dashboard/pages/StockPage.jsx, input/label classes
// and the primary button from logistics-dashboard/pages/SettingsPage.jsx and
// Pages/Auth/Login.jsx. No new visual style is introduced (see CLAUDE.md).
const card = "rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 space-y-4 dark:border-white/10 dark:bg-white/[0.03]";
const label = "block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5";
const input = "w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-3 text-sm text-slate-900 outline-none focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 dark:border-white/10 dark:bg-white/5 dark:text-white dark:focus:border-brand-400/60 transition-colors";

export default function Create({ types }) {
  const t = useT(importsDict);
  const form = useForm({
    fichier: null,
    type: types?.[0]?.value ?? "",
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    form.post(route("imports.store"), { forceFormData: true });
  };

  return (
    <div className="min-h-screen bg-slate-50 dark:bg-navy-950 px-4 py-8 sm:px-8">
      <div className="mx-auto max-w-2xl space-y-4">
        <Link
          href={route("dashboard")}
          className="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors"
        >
          <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
          {t.backDashboard}
        </Link>

        <div>
          <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.createTitle}</h1>
          <p className="text-sm text-slate-500 dark:text-slate-400">{t.createSubtitle}</p>
        </div>

        <form onSubmit={handleSubmit} className={card}>
          <div>
            <label className={label}>{t.dataType}</label>
            <select
              value={form.data.type}
              onChange={(e) => form.setData("type", e.target.value)}
              className={input}
            >
              {types.map((type) => (
                <option key={type.value} value={type.value}>
                  {type.label}
                </option>
              ))}
            </select>
            {form.errors.type && <p className="mt-1.5 text-xs text-red-600 dark:text-red-400">{form.errors.type}</p>}
          </div>

          <div>
            <label className={label}>{t.file}</label>
            <div className="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 dark:border-white/15 dark:bg-white/5">
              <UploadCloud className="h-8 w-8 shrink-0 text-slate-400 dark:text-slate-500" />
              <div className="min-w-0 flex-1">
                <input
                  type="file"
                  accept=".xlsx,.csv"
                  onChange={(e) => form.setData("fichier", e.target.files?.[0] ?? null)}
                  className="block w-full text-sm text-slate-600 dark:text-slate-300 file:me-3file:rounded-full file:border-0 file:bg-brand-600 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-500 file:transition-colors"
                />
                {form.data.fichier && (
                  <p className="mt-1.5 truncate text-xs text-slate-500 dark:text-slate-400">{form.data.fichier.name}</p>
                )}
              </div>
            </div>
            {form.errors.fichier && (
              <p className="mt-1.5 text-xs text-red-600 dark:text-red-400">{form.errors.fichier}</p>
            )}
          </div>

          <button
            type="submit"
            disabled={form.processing || !form.data.fichier}
            className="group inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors disabled:opacity-60"
          >
            {t.continue}
            <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" />
          </button>
        </form>
      </div>
    </div>
  );
}
