import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft, ArrowRight } from "lucide-react";
import { useT } from "../../i18n/LanguageContext";
import { importsDict } from "../../i18n/pages/imports";

// Card/table classes copied from logistics-dashboard/pages/StockPage.jsx,
// select/label classes from logistics-dashboard/pages/SettingsPage.jsx.
const card = "rounded-md border border-line bg-surface p-4";
const label = "mb-1 block text-body font-medium text-fg";
const select = "h-9 w-full rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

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
    <div className="app-shell min-h-screen bg-canvas text-body text-fg px-4 py-8 sm:px-8">
      <div className="mx-auto max-w-5xl space-y-4">
        <Link
          href={route("imports.create")}
          className="inline-flex items-center gap-2 text-body text-fg-muted hover:text-fg transition-colors"
        >
          <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
          {t.restart}
        </Link>

        <div>
          <h1 className="text-title font-semibold text-fg">{t.mappingTitle}</h1>
          <p className="text-body text-fg-muted">{t.mappingSubtitle(dataImport.fichier)}</p>
        </div>

        {form.errors.mapping && (
          <div className="rounded-md border border-danger-line bg-danger-subtle px-4 py-3 text-body text-danger">
            {form.errors.mapping}
          </div>
        )}

        <form onSubmit={handleSubmit} className={`${card} space-y-4`}>
          <div className="overflow-x-auto">
            <table className="w-full text-body">
              <thead>
                <tr className="text-start label-caps text-fg-muted whitespace-nowrap">
                  {headers.map((h, index) => (
                    <th key={index} className="pb-2 pe-4 font-medium">
                      <p className="mb-2 truncate text-fg-secondary normal-case text-body font-semibold">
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
                    className="border-t border-line-subtle hover:bg-hover transition-colors duration-150"
                  >
                    {headers.map((_, colIndex) => (
                      <td key={colIndex} className="py-3 pe-4 text-fg-muted whitespace-nowrap">
                        {row[colIndex] ?? ""}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <p className="text-meta text-fg-muted">{t.required}</p>

          <button
            type="submit"
            disabled={form.processing}
            className="group inline-flex items-center justify-center gap-2 rounded-sm bg-accent hover:bg-accent-hover px-6 py-3 text-body font-semibold text-accent-fg transition-colors disabled:opacity-60"
          >
            {t.validateMapping}
            <ArrowRight className="h-4 w-4 rtl:rotate-180" />
          </button>
        </form>
      </div>
    </div>
  );
}
