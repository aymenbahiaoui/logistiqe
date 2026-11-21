import { usePage } from "@inertiajs/react";
import { ShieldAlert } from "lucide-react";
import { useT } from "../i18n/LanguageContext";

const DICT = {
  fr: { text: "Session de support ouverte par l'éditeur — motif :", quit: "Quitter" },
  en: { text: "Support session opened by the vendor — reason:", quit: "Exit" },
  ar: { text: "جلسة دعم فتحها الناشر — السبب:", quit: "خروج" },
};

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * permanent, non-dismissible banner shown on every page for the duration of
 * a support (impersonation) session — see App\Http\Controllers\
 * SupportSessionController and App\Http\Middleware\
 * EnsureSupportSessionIsValid. Reads the `supportSession` prop shared by
 * every request (App\Http\Middleware\HandleInertiaRequests), so it renders
 * without any existing Page component needing to know about it — see
 * resources/js/app.jsx's `resolve` wrapper for how this gets mounted above
 * every page without touching any of them.
 *
 * No close/dismiss button anywhere in this component, on purpose: the whole
 * point is that the person being supported can never lose sight of it.
 */
export default function SupportSessionBanner() {
  const { supportSession } = usePage().props;
  const t = useT(DICT);

  if (!supportSession) {
    return null;
  }

  return (
    <div className="sticky top-0 z-[60] flex flex-wrap items-center justify-center gap-2 bg-danger px-4 py-2 text-center text-meta font-semibold text-canvas">
      <ShieldAlert className="h-4 w-4 shrink-0" />
      <span>
        {t.text} {supportSession.motif}
      </span>
      <a
        href={route("support.quitter")}
        className="ms-2 inline-flex items-center rounded-sm border border-canvas/40 px-3 py-1 text-meta font-semibold text-canvas transition-colors duration-150 hover:bg-canvas/10"
      >
        {t.quit}
      </a>
    </div>
  );
}
