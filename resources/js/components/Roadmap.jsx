import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useLanguage } from "../i18n/LanguageContext";

export default function Roadmap() {
  const { t } = useLanguage();
  const phases = t.roadmap.phases;

  return (
    <section id="roadmap" className="relative overflow-hidden bg-white dark:bg-navy-950 py-24 px-6">
      <div className="mx-auto max-w-6xl">
        <SectionHeading
          eyebrow={t.roadmap.eyebrow}
          title={t.roadmap.title}
        />

        <div className="mt-16 relative">
          <div className="hidden lg:block absolute top-[13px] left-0 right-0 h-px bg-slate-200 dark:bg-white/10" />

          <div className="grid gap-8 lg:grid-cols-4">
            {phases.map(({ phase, range, items }, i) => (
              <Reveal key={phase} delay={i * 0.1}>
                <div className="relative">
                  <div className="hidden lg:flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 text-white text-xs font-bold mb-6 relative z-10">
                    {i + 1}
                  </div>
                  <p className="text-sm font-bold text-ink-900 dark:text-white">{phase}</p>
                  <p className="text-xs font-medium text-brand-600 dark:text-brand-400 mb-4">
                    {range}
                  </p>
                  <ul className="space-y-2">
                    {items.map((item) => (
                      <li
                        key={item}
                        className="text-sm text-slate-500 dark:text-slate-400 flex items-center gap-2"
                      >
                        <span className="h-1 w-1 rounded-full bg-brand-400 shrink-0" />
                        {item}
                      </li>
                    ))}
                  </ul>
                </div>
              </Reveal>
            ))}
          </div>
        </div>
      </div>
      <SlideNumber n="13" />
    </section>
  );
}
