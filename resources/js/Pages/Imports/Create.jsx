import { Link, useForm } from "@inertiajs/react";
import { ArrowLeft, ArrowRight, UploadCloud } from "lucide-react";
import { useT } from "../../i18n/LanguageContext";
import { importsDict } from "../../i18n/pages/imports";

// Visual style copied verbatim from the existing dashboard pages: card
// classes from logistics-dashboard/pages/StockPage.jsx, input/label classes
// and the primary button from logistics-dashboard/pages/SettingsPage.jsx and
// Pages/Auth/Login.jsx. No new visual style is introduced (see CLAUDE.md).
const card = "rounded-md border border-line bg-surface p-4 space-y-4";
const label = "mb-1 block text-body font-medium text-fg";
const input = "h-9 w-full rounded-sm border border-line-strong bg-surface px-3 py-0 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30";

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
    <div className="app-shell min-h-screen bg-canvas text-body text-fg px-4 py-8 sm:px-8">
      <div className="mx-auto max-w-2xl space-y-4">
        <Link
          href={route("dashboard")}
          className="inline-flex items-center gap-2 text-body text-fg-muted hover:text-fg transition-colors"
        >
          <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
          {t.backDashboard}
        </Link>

        <div>
          <h1 className="text-title font-semibold text-fg">{t.createTitle}</h1>
          <p className="text-body text-fg-muted">{t.createSubtitle}</p>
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
            {form.errors.type && <p className="mt-2 text-meta text-danger">{form.errors.type}</p>}
          </div>

          <div>
            <label className={label}>{t.file}</label>
            <div className="flex items-center gap-3 rounded-md border border-dashed border-line-strong bg-raised px-4 py-6">
              <UploadCloud className="h-8 w-8 shrink-0 text-fg-muted" />
              <div className="min-w-0 flex-1">
                <input
                  type="file"
                  accept=".xlsx,.csv"
                  onChange={(e) => form.setData("fichier", e.target.files?.[0] ?? null)}
                  className="block w-full text-body text-fg-secondary file:me-3 file:h-9 file:rounded-sm file:border file:border-line-strong file:bg-surface file:px-3 file:text-body file:font-medium file:text-fg hover:file:bg-hover file:transition-colors"
                />
                {form.data.fichier && (
                  <p className="mt-2 truncate text-meta text-fg-muted">{form.data.fichier.name}</p>
                )}
              </div>
            </div>
            {form.errors.fichier && (
              <p className="mt-2 text-meta text-danger">{form.errors.fichier}</p>
            )}
          </div>

          <button
            type="submit"
            disabled={form.processing || !form.data.fichier}
            className="group inline-flex items-center justify-center gap-2 rounded-sm bg-accent hover:bg-accent-hover px-6 py-3 text-body font-semibold text-accent-fg transition-colors disabled:opacity-60"
          >
            {t.continue}
            <ArrowRight className="h-4 w-4 rtl:rotate-180" />
          </button>
        </form>
      </div>
    </div>
  );
}
