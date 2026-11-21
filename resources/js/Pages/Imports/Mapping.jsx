import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft, ArrowRight } from "lucide-react";
import { useT } from "../../i18n/LanguageContext";
import { importsDict } from "../../i18n/pages/imports";

// Card/table classes copied from logistics-dashboard/pages/StockPage.jsx,
// select/label classes from logistics-dashboard/pages/SettingsPage.jsx.
const card = "rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]";
const label = "block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5";
const select = "w-full rounded-xl border border-slate-200 bg-slate-50 py-2 px-2.5 text-xs text-slate-900 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-white dark:focus:border-brand-400/60 transition-colors";

export default function Mapping({ dataImport, headers, previewRows, targetFields, suggestedMapping }) {
  const t = useT(importsDict);
  const initialMapping = {};
  headers.forEach((_, index) => {
    initialMapping[index] = suggestedMapping?.[index] ?? "";
  });

  const form = useForm({ mapping: initialMapping });

  const handleSubmit = (e) => {
    e.preventDefault();
    form.post(route("imports.mapping.store", dataImport.id));
  };

  const mappedFields = Object.values(form.data.mapping).filter(Boolean);

  return (
    <div className="min-h-screen bg-slate-50 dark:bg-navy-950 px-4 py-8 sm:px-8">
      <div className="mx-auto max-w-5xl space-y-4">
        <Link
          href={route("imports.create")}
          className="inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors"
        >
          <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
          {t.restart}
        </Link>

        <div>
          <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.mappingTitle}</h1>
          <p className="text-sm text-slate-500 dark:text-slate-400">{t.mappingSubtitle(dataImport.fichier)}</p>
        </div>

        {form.errors.mapping && (
          <div className="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300">
            {form.errors.mapping}
          </div>
        )}

        <form onSubmit={handleSubmit} className={`${card} space-y-4`}>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-start text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                  {headers.map((h, index) => (
                    <th key={index} className="pb-2 pe-4 font-medium">
                      <p className="mb-1.5 truncate text-slate-700 dark:text-slate-200 normal-case text-[13px] font-semibold">
                        {h || t.column(index + 1)}
                      </p>
                      <select
                        value={form.data.mapping[index] ?? ""}
                        onChange={(e) => form.setData("mapping", { ...form.data.mapping, [index]: e.target.value })}
                        className={select}
                      >
                        <option value="">{t.ignore}</option>
                        {targetFields.map((f) => (
                          <option
                            key={f.field}
                            value={f.field}
                            disabled={mappedFields.includes(f.field) && form.data.mapping[index] !== f.field}
                          >
                            {f.label}
                            {f.required ? " *" : ""}
                          </option>
                        ))}
                      </select>
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {previewRows.map((row, rowIndex) => (
                  <tr
                    key={rowIndex}
                    className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
                  >
                    {headers.map((_, colIndex) => (
                      <td key={colIndex} className="py-2.5 pe-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">
                        {row[colIndex] ?? ""}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <p className="text-xs text-slate-400 dark:text-slate-500">{t.required}</p>

          <button
            type="submit"
            disabled={form.processing}
            className="group inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors disabled:opacity-60"
          >
            {t.validateMapping}
            <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1" />
          </button>
        </form>
      </div>
    </div>
  );
}
