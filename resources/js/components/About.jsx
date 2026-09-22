import { Boxes, Users2, Truck, Sparkles, Check } from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import Logo from "./Logo";
import { useLanguage } from "../i18n/LanguageContext";

const ecosystemIcons = [Boxes, Users2, Truck, Sparkles];
const activeIndex = 2;

export default function About() {
  const { t } = useLanguage();
  const ecosystem = t.about.ecosystem.map((label, i) => ({
    icon: ecosystemIcons[i],
    label,
    active: i === activeIndex,
  }));

  return (
    <section id="about" className="relative overflow-hidden bg-white dark:bg-navy-950 py-24 px-6">
      <div className="absolute top-0 left-0 h-32 w-32 bg-brand-600 dark:bg-brand-500/20 [clip-path:polygon(0_0,100%_0,0_100%)]" />
      <div className="mx-auto max-w-6xl grid md:grid-cols-2 gap-16 items-center">
        <div>
          <SectionHeading
            eyebrow={t.about.eyebrow}
            title={t.about.title}
            description={t.about.description}
          />

          <Reveal delay={0.15} className="mt-10">
            <p className="text-xs font-semibold tracking-[0.2em] uppercase text-slate-400 dark:text-slate-500 mb-4">
              {t.about.ecosystemLabel}
            </p>
            <ul className="space-y-3">
              {ecosystem.map(({ icon: Icon, label, active }) => (
                <li
                  key={label}
                  className={`flex items-center gap-3 rounded-xl border px-4 py-3 transition-colors ${
                    active
                      ? "border-brand-200 dark:border-brand-400/30 bg-brand-50 dark:bg-brand-500/10 text-brand-700 dark:text-brand-300"
                      : "border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300"
                  }`}
                >
                  <Icon className="h-5 w-5 shrink-0" />
                  <span className="font-medium">{label}</span>
                  {active && <Check className="h-4 w-4 ml-auto" />}
                </li>
              ))}
            </ul>
          </Reveal>
        </div>

        <Reveal delay={0.2} className="flex justify-center">
          <div className="relative flex h-72 w-72 sm:h-80 sm:w-80 items-center justify-center">
            <div className="absolute inset-0 rounded-full border border-brand-100 dark:border-white/10" />
            <div className="absolute inset-6 rounded-full border border-brand-100 dark:border-white/10" />
            <Logo className="h-32 w-32 sm:h-40 sm:w-40" />
          </div>
        </Reveal>
      </div>
      <SlideNumber n="02" />
    </section>
  );
}
