import { Link } from "@inertiajs/react";
import { AlertTriangle, ArrowLeft } from "lucide-react";
import Logo from "../components/Logo";
import { useT } from "../i18n/LanguageContext";
import { errorDict } from "../i18n/pages/error";

export default function Error({ status }) {
  const t = useT(errorDict);
  const m = t.messages[status] ?? t.fallback;

  return (
    <div className="relative min-h-screen overflow-hidden bg-raised px-6 py-10 flex flex-col">
      <div className="relative flex items-center justify-between">
        <Link href="/" className="flex items-center gap-2">
          <Logo className="h-8 w-8" />
          <span className="text-fg font-semibold text-body leading-none">
            INTELLIGENCE
            <br />
            <span className="text-accent-text">{t.brand}</span>
          </span>
        </Link>
      </div>

      <div className="relative flex-1 flex items-center justify-center py-10">
        <div className="w-full max-w-md rounded-lg border border-line bg-surface p-6 sm:p-8 text-center">
          <div className="mx-auto mb-4 flex h-10 w-10 items-center justify-center rounded-md bg-danger-subtle">
            <AlertTriangle className="h-6 w-6 text-danger" />
          </div>
          <p className="label-caps mb-2 text-accent-text">
            {t.error} {status}
          </p>
          <h1 className="text-display font-semibold text-fg">
            {m.title}
          </h1>
          <p className="mt-2 text-body text-fg-muted">{m.description}</p>

          <Link
            href="/"
            className="group mt-8 inline-flex items-center justify-center gap-2 h-9 rounded-sm bg-accent hover:bg-accent-hover px-4 text-body font-medium text-accent-fg transition-colors"
          >
            <ArrowLeft className="h-4 w-4 rtl:rotate-180" />
            {t.back}
          </Link>
        </div>
      </div>
    </div>
  );
}
