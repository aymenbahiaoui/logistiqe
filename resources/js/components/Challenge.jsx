import {
  FileSpreadsheet,
  EyeOff,
  PackageX,
  Clock,
  TrendingUp,
  Users,
  BarChart3,
  TrendingDown,
  Gauge,
  Frown,
} from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useLanguage } from "../i18n/LanguageContext";

const problemIcons = [FileSpreadsheet, EyeOff, PackageX, Clock, TrendingUp, Users];
const resultIcons = [TrendingDown, Gauge, Frown, BarChart3];

export default function Challenge() {
  const { t } = useLanguage();
  const problems = t.challenge.problems.map((label, i) => ({
    icon: problemIcons[i],
    label,
  }));
  const results = t.challenge.results.map((label, i) => ({
    icon: resultIcons[i],
    label,
  }));

  return (
    <section className="relative overflow-hidden bg-slate-50 dark:bg-navy-900 py-24 px-6">
      <div className="pointer-events-none absolute inset-0 grid-fade opacity-60" />
      <div className="relative mx-auto max-w-6xl">
        <SectionHeading
          eyebrow={t.challenge.eyebrow}
          title={t.challenge.title}
          description={t.challenge.description}
        />

        <div className="mt-14 grid sm:grid-cols-2 gap-4">
          {problems.map(({ icon: Icon, label }, i) => (
            <Reveal key={label} delay={i * 0.06}>
              <div className="h-full flex items-start gap-3 rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 p-4">
                <Icon className="h-5 w-5 shrink-0 text-brand-600 dark:text-brand-400" />
                <span className="text-sm text-slate-700 dark:text-slate-200">{label}</span>
              </div>
            </Reveal>
          ))}
        </div>

        <Reveal delay={0.35}>
          <div className="mt-8 rounded-2xl border border-slate-200 dark:border-white/10 bg-gradient-to-r from-white to-slate-100 dark:from-navy-800 dark:to-navy-950 p-6 sm:p-8">
            <p className="text-xs font-semibold tracking-[0.2em] uppercase text-brand-600 dark:text-brand-300 mb-6">
              {t.challenge.resultLabel}
            </p>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:divide-x sm:divide-slate-200 dark:sm:divide-white/10">
              {results.map(({ icon: Icon, label }) => (
                <div
                  key={label}
                  className="flex flex-col items-center text-center gap-2 px-2"
                >
                  <Icon className="h-6 w-6 text-brand-600 dark:text-brand-400" />
                  <span className="text-sm font-medium text-ink-900 dark:text-white">
                    {label}
                  </span>
                </div>
              ))}
            </div>
          </div>
        </Reveal>
      </div>
      <SlideNumber n="03" />
    </section>
  );
}
