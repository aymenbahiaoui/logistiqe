import { Link } from "@inertiajs/react";
import { AlertTriangle, ArrowLeft } from "lucide-react";
import Logo from "../components/Logo";

const messages = {
  404: {
    title: "Page introuvable",
    description: "La page que vous cherchez n'existe pas ou a été déplacée.",
  },
  403: {
    title: "Accès refusé",
    description: "Vous n'avez pas la permission d'accéder à cette page.",
  },
  500: {
    title: "Erreur serveur",
    description: "Une erreur inattendue s'est produite. Merci de réessayer plus tard.",
  },
  503: {
    title: "Service indisponible",
    description: "L'application est actuellement en maintenance. Merci de revenir bientôt.",
  },
};

export default function Error({ status }) {
  const m = messages[status] ?? {
    title: "Une erreur est survenue",
    description: "Merci de réessayer, ou de revenir à l'accueil.",
  };

  return (
    <div className="relative min-h-screen overflow-hidden bg-slate-50 dark:bg-navy-950 px-6 py-10 flex flex-col">
      <div className="relative flex items-center justify-between">
        <Link href="/" className="flex items-center gap-2">
          <Logo className="h-8 w-8" />
          <span className="text-slate-900 dark:text-white font-semibold tracking-wide text-sm leading-none">
            INTELLIGENCE
            <br />
            <span className="text-brand-600 dark:text-brand-400">LOGISTIQUE</span>
          </span>
        </Link>
      </div>

      <div className="relative flex-1 flex items-center justify-center py-10">
        <div className="w-full max-w-md rounded-3xl border border-slate-200 bg-white shadow-xl dark:border-white/10 dark:bg-white/[0.03] dark:backdrop-blur-sm dark:shadow-2xl p-8 sm:p-10 text-center">
          <div className="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-red-50 dark:bg-red-500/10">
            <AlertTriangle className="h-6 w-6 text-red-500" />
          </div>
          <p className="text-xs font-semibold tracking-[0.2em] uppercase text-brand-600 dark:text-brand-300 mb-2">
            Erreur {status}
          </p>
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
            {m.title}
          </h1>
          <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">{m.description}</p>

          <Link
            href="/"
            className="group mt-8 inline-flex items-center justify-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors"
          >
            <ArrowLeft className="h-4 w-4 transition-transform group-hover:-translate-x-1" />
            Retour à l'accueil
          </Link>
        </div>
      </div>
    </div>
  );
}
