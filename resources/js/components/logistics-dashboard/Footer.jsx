import { Lock, Headphones } from "lucide-react";
import Logo from "../Logo";

export default function Footer() {
  return (
    <footer className="flex min-h-12 shrink-0 flex-col sm:flex-row items-center justify-between gap-1.5 sm:gap-2 border-t border-slate-200 bg-white px-4 py-2 sm:py-0 text-xs text-slate-500 dark:border-white/10 dark:bg-navy-900/80 dark:text-slate-400">
      <div className="flex flex-wrap items-center justify-center gap-2 text-center sm:text-left">
        <Logo className="h-4 w-4 shrink-0" />
        <span className="font-semibold text-slate-700 dark:text-slate-200">INTELLIGENCE LOGISTIQUE</span>
        <span className="hidden md:inline text-slate-400 dark:text-slate-500">
          · Une plateforme, toutes vos données. Une seule intelligence.
        </span>
      </div>
      <div className="flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
        <span className="flex items-center gap-1.5 whitespace-nowrap">
          <Lock className="h-3.5 w-3.5 shrink-0" />
          Sécurité &amp; Confidentialité
        </span>
        <span className="flex items-center gap-1.5 whitespace-nowrap">
          <Headphones className="h-3.5 w-3.5 shrink-0" />
          Support 24/7
        </span>
        <span>v1.0.0</span>
      </div>
    </footer>
  );
}
