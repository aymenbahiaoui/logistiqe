import { motion } from "framer-motion";
import { Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import Logo from "./Logo";
import ThemeToggle from "./ThemeToggle";
import { useLanguage } from "../i18n/LanguageContext";

export default function AuthLayout({ children }) {
  const { t } = useLanguage();

  return (
    <div className="relative min-h-screen overflow-hidden bg-slate-50 dark:bg-navy-950 px-6 py-10 flex flex-col">
      <div className="pointer-events-none absolute inset-0">
        <motion.div
          className="absolute -top-24 -left-24 h-96 w-96 rounded-full bg-brand-500/15 dark:bg-brand-600/20 blur-3xl"
          animate={{ scale: [1, 1.15, 1], opacity: [0.35, 0.55, 0.35] }}
          transition={{ duration: 8, repeat: Infinity, ease: "easeInOut" }}
        />
        <motion.div
          className="absolute bottom-0 -right-24 h-[28rem] w-[28rem] rounded-full bg-brand-400/10 dark:bg-brand-500/10 blur-3xl"
          animate={{ scale: [1, 1.1, 1], opacity: [0.25, 0.45, 0.25] }}
          transition={{ duration: 10, repeat: Infinity, ease: "easeInOut", delay: 1 }}
        />
        <div className="absolute inset-0 grid-fade hidden dark:block" />
      </div>

      <div className="relative flex items-center justify-between">
        <Link href="/" className="flex items-center gap-2">
          <Logo className="h-8 w-8" />
          <span className="text-slate-900 dark:text-white font-semibold tracking-wide text-sm leading-none">
            INTELLIGENCE
            <br />
            <span className="text-brand-600 dark:text-brand-400">LOGISTIQUE</span>
          </span>
        </Link>
        <div className="flex items-center gap-5">
          <ThemeToggle />
          <Link
            href="/"
            className="flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors"
          >
            <ArrowLeft className="h-4 w-4" />
            {t.auth.backHome}
          </Link>
        </div>
      </div>

      <div className="relative flex-1 flex items-center justify-center py-10">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.5, ease: [0.22, 1, 0.36, 1] }}
          className="w-full max-w-md rounded-3xl border border-slate-200 bg-white shadow-xl dark:border-white/10 dark:bg-white/[0.03] dark:backdrop-blur-sm dark:shadow-2xl p-8 sm:p-10"
        >
          {children}
        </motion.div>
      </div>
    </div>
  );
}
