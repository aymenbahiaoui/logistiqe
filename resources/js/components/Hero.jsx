import { motion } from "framer-motion";
import { ArrowRight, PlayCircle } from "lucide-react";
import Logo from "./Logo";
import HeroGraphic from "./HeroGraphic";
import SlideNumber from "./SlideNumber";
import { useLanguage } from "../i18n/LanguageContext";

export default function Hero() {
  const { t } = useLanguage();

  return (
    <section
      id="top"
      className="relative overflow-hidden bg-white dark:bg-navy-950 pt-40 pb-20 px-6"
    >
      <div className="pointer-events-none absolute inset-0">
        <motion.div
          className="absolute -top-24 -left-24 h-96 w-96 rounded-full bg-brand-600/20 blur-3xl"
          animate={{ scale: [1, 1.15, 1], opacity: [0.35, 0.55, 0.35] }}
          transition={{ duration: 8, repeat: Infinity, ease: "easeInOut" }}
        />
        <motion.div
          className="absolute top-1/3 -right-10 h-[28rem] w-[28rem] rounded-full bg-brand-500/10 blur-3xl"
          animate={{ scale: [1, 1.1, 1], opacity: [0.25, 0.45, 0.25] }}
          transition={{
            duration: 10,
            repeat: Infinity,
            ease: "easeInOut",
            delay: 1,
          }}
        />
        <div className="absolute inset-0 grid-fade" />
      </div>

      <div className="relative mx-auto max-w-6xl grid lg:grid-cols-[1.1fr_0.9fr] gap-16 items-center">
        <div>
          <motion.div
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6 }}
            className="mb-8 flex items-center gap-3"
          >
            <Logo className="h-10 w-10" />
            <span className="leading-tight">
              <span className="block text-lg font-bold tracking-wide text-ink-900 dark:text-white">
                INTELLIGENCE
              </span>
              <span className="block text-lg font-bold tracking-wide text-brand-600 dark:text-brand-400 -mt-1">
                LOGISTIQUE
              </span>
            </span>
          </motion.div>

          <motion.h1
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6, delay: 0.1 }}
            className="text-4xl sm:text-5xl font-bold tracking-tight text-ink-900 dark:text-white"
          >
            {t.hero.headingBefore}
            <span className="text-gradient">{t.hero.headingHighlight}</span>
            {t.hero.headingAfter}
          </motion.h1>

          <motion.p
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6, delay: 0.2 }}
            className="mt-6 text-lg font-medium text-brand-600 dark:text-brand-300"
          >
            {t.hero.tagline}
          </motion.p>

          <motion.p
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6, delay: 0.25 }}
            className="mt-4 text-base text-slate-600 dark:text-slate-400 max-w-lg"
          >
            {t.hero.description}
          </motion.p>

          <motion.div
            initial={{ opacity: 0, y: 16 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6, delay: 0.35 }}
            className="mt-10 flex flex-wrap items-center gap-4"
          >
            <a
              href="#partnership"
              className="group inline-flex items-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition-colors"
            >
              {t.hero.ctaPrimary}
              <ArrowRight className="h-4 w-4 transition-transform group-hover:translate-x-1" />
            </a>
            <a
              href="#vision"
              className="inline-flex items-center gap-2 rounded-full border border-slate-300 dark:border-white/15 px-6 py-3 text-sm font-semibold text-ink-900 dark:text-white hover:bg-slate-100 dark:hover:bg-white/5 transition-colors"
            >
              <PlayCircle className="h-4 w-4" />
              {t.hero.ctaSecondary}
            </a>
          </motion.div>

          <motion.p
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            transition={{ duration: 0.6, delay: 0.5 }}
            className="mt-14 text-xs font-semibold tracking-[0.25em] uppercase text-slate-400 dark:text-slate-500"
          >
            {t.hero.poweredByLabel}
            <br />
            <span className="text-slate-600 dark:text-slate-300">{t.hero.poweredByName}</span>
          </motion.p>
        </div>

        <motion.div
          initial={{ opacity: 0, scale: 0.92 }}
          animate={{ opacity: 1, scale: 1 }}
          transition={{ duration: 0.7, delay: 0.2 }}
        >
          <HeroGraphic />
        </motion.div>
      </div>

      <SlideNumber n="01" />
    </section>
  );
}
