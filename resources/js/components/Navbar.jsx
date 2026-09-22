import { useEffect, useState } from "react";
import { motion, AnimatePresence } from "framer-motion";
import { Link } from "@inertiajs/react";
import { Menu, X, Globe } from "lucide-react";
import Logo from "./Logo";
import ThemeToggle from "./ThemeToggle";
import { useLanguage } from "../i18n/LanguageContext";

const hrefs = ["#about", "#platform", "#ai", "#business", "#roadmap"];

export default function Navbar() {
  const [scrolled, setScrolled] = useState(false);
  const [open, setOpen] = useState(false);
  const { lang, toggle, t } = useLanguage();

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 16);
    onScroll();
    window.addEventListener("scroll", onScroll);
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  const links = hrefs.map((href, i) => ({ href, label: t.nav.links[i] }));

  return (
    <motion.header
      initial={{ y: -80, opacity: 0 }}
      animate={{ y: 0, opacity: 1 }}
      transition={{ duration: 0.6, ease: "easeOut" }}
      className={`fixed top-0 inset-x-0 z-50 transition-colors duration-300 ${
        scrolled
          ? "bg-white/90 dark:bg-navy-950/90 backdrop-blur border-b border-slate-200 dark:border-white/10"
          : "bg-transparent"
      }`}
    >
      <div className="mx-auto max-w-7xl px-6 flex items-center justify-between h-16">
        <a href="#top" className="flex items-center gap-2">
          <Logo className="h-8 w-8" />
          <span className="text-ink-900 dark:text-white font-semibold tracking-wide text-sm leading-none">
            INTELLIGENCE
            <br />
            <span className="text-brand-600 dark:text-brand-400">LOGISTIQUE</span>
          </span>
        </a>

        <nav className="hidden md:flex items-center gap-8">
          {links.map((l) => (
            <a
              key={l.href}
              href={l.href}
              className="text-sm text-slate-600 dark:text-slate-300 hover:text-ink-900 dark:hover:text-white transition-colors"
            >
              {l.label}
            </a>
          ))}
          <button
            onClick={toggle}
            aria-label="Toggle language"
            className="flex items-center gap-1.5 text-sm text-slate-600 dark:text-slate-300 hover:text-ink-900 dark:hover:text-white transition-colors"
          >
            <Globe className="h-4 w-4" />
            {lang === "en" ? "FR" : "EN"}
          </button>
          <ThemeToggle />
          <Link
            href="/login"
            className="text-sm text-slate-600 dark:text-slate-300 hover:text-ink-900 dark:hover:text-white transition-colors"
          >
            {t.nav_extra.login}
          </Link>
          <a
            href="#partnership"
            className="rounded-full bg-brand-600 hover:bg-brand-500 transition-colors px-4 py-2 text-sm font-medium text-white"
          >
            {t.nav.cta}
          </a>
        </nav>

        <div className="flex items-center gap-4 md:hidden">
          <ThemeToggle />
          <button
            onClick={toggle}
            aria-label="Toggle language"
            className="flex items-center gap-1 text-sm text-slate-600 dark:text-slate-300"
          >
            <Globe className="h-4 w-4" />
            {lang === "en" ? "FR" : "EN"}
          </button>
          <button
            aria-label="Toggle menu"
            className="text-ink-900 dark:text-white"
            onClick={() => setOpen((o) => !o)}
          >
            {open ? <X /> : <Menu />}
          </button>
        </div>
      </div>

      <AnimatePresence>
        {open && (
          <motion.div
            initial={{ height: 0, opacity: 0 }}
            animate={{ height: "auto", opacity: 1 }}
            exit={{ height: 0, opacity: 0 }}
            transition={{ duration: 0.25 }}
            className="md:hidden overflow-hidden bg-white dark:bg-navy-950 border-t border-slate-200 dark:border-white/10"
          >
            <div className="px-6 py-4 flex flex-col gap-4">
              {links.map((l) => (
                <a
                  key={l.href}
                  href={l.href}
                  onClick={() => setOpen(false)}
                  className="text-slate-600 dark:text-slate-300 hover:text-ink-900 dark:hover:text-white text-sm"
                >
                  {l.label}
                </a>
              ))}
              <Link
                href="/login"
                onClick={() => setOpen(false)}
                className="text-slate-600 dark:text-slate-300 hover:text-ink-900 dark:hover:text-white text-sm"
              >
                {t.nav_extra.login}
              </Link>
              <a
                href="#partnership"
                onClick={() => setOpen(false)}
                className="rounded-full bg-brand-600 px-4 py-2 text-sm font-medium text-white text-center"
              >
                {t.nav.cta}
              </a>
            </div>
          </motion.div>
        )}
      </AnimatePresence>
    </motion.header>
  );
}
