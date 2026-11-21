import { motion } from "framer-motion";
import { MapPin, ArrowRight } from "lucide-react";
import Reveal from "./Reveal";
import Logo from "./Logo";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

export default function Ambition() {
  const t = useSiteT();
  const journey = t.ambition.journey;

  return (
    <section className="relative overflow-hidden bg-white dark:bg-navy-950 pt-24 pb-16 px-6">
      <div className="pointer-events-none absolute inset-0 grid-fade opacity-40" />
      <div className="pointer-events-none absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-brand-500/40 to-transparent" />

      <div className="relative mx-auto max-w-6xl">
        <div className="grid lg:grid-cols-2 gap-10 items-center">
          <Reveal>
            <span className="inline-block text-xs font-semibold tracking-[0.2em] uppercase text-brand-600 dark:text-brand-300 mb-3">
              {t.ambition.eyebrow}
            </span>
            <h2 className="text-3xl sm:text-4xl font-bold tracking-tight text-ink-900 dark:text-white">
              {t.ambition.titleBefore}
              <span className="text-gradient">{t.ambition.titleHighlight}</span>
            </h2>
            <p className="mt-4 max-w-2xl text-base sm:text-lg leading-relaxed text-slate-600 dark:text-slate-300">
              {t.ambition.description}
            </p>
          </Reveal>

          <Reveal delay={0.3} className="flex flex-col items-center lg:items-end gap-3 text-center lg:text-right">
            <div className="rounded-2xl bg-white dark:bg-white p-3 shadow-lg border border-slate-200 dark:border-transparent">
              <Logo className="h-10 w-10" onLight />
            </div>
            <p className="text-ink-900 dark:text-white font-semibold tracking-wide">
              INTELLIGENCE <span className="text-brand-600 dark:text-brand-400">LOGISTIQUE</span>
            </p>
            <p className="text-sm text-slate-500 dark:text-slate-400">
              {t.ambition.tagline}
            </p>
          </Reveal>
        </div>

        <Reveal delay={0.35} className="mt-16">
          <div className="flex flex-wrap items-center justify-center gap-3 sm:gap-5">
            {journey.map((step, i) => (
              <div key={step} className="flex items-center gap-3 sm:gap-5">
                <motion.div
                  initial={{ opacity: 0, scale: 0.85 }}
                  whileInView={{ opacity: 1, scale: 1 }}
                  viewport={{ once: true }}
                  transition={{ duration: 0.5, delay: i * 0.15 }}
                  className="flex items-center gap-2 rounded-full border border-slate-200 dark:border-white/15 bg-slate-50 dark:bg-white/5 px-4 py-2.5"
                >
                  <MapPin className="h-4 w-4 text-brand-600 dark:text-brand-400" />
                  <span className="text-sm font-medium text-ink-900 dark:text-white whitespace-nowrap">
                    {step}
                  </span>
                </motion.div>
                {i < journey.length - 1 && (
                  <ArrowRight className="h-4 w-4 text-slate-400 dark:text-slate-500 shrink-0" />
                )}
              </div>
            ))}
          </div>
        </Reveal>

        <Reveal delay={0.45} className="mt-14 flex justify-center">
          <a
            href="#partnership"
            className="inline-flex items-center gap-2 rounded-full bg-brand-600 hover:bg-brand-500 transition-colors px-6 py-3 text-sm font-semibold text-white"
          >
            {t.ambition.cta}
            <ArrowRight className="h-4 w-4" />
          </a>
        </Reveal>
      </div>

      <div className="relative mt-20 border-t border-slate-200 dark:border-white/10 pt-8 flex items-center justify-center gap-4 max-w-6xl mx-auto text-xs text-slate-400 dark:text-slate-500">
        <span>
          {t.ambition.footerRights.replace("{year}", new Date().getFullYear())}
        </span>
      </div>

      <SlideNumber n="15" />
    </section>
  );
}
