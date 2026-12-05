import { Cloud, KeySquare, Sparkles, Wrench, Headset } from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const planIcons = [Cloud, KeySquare, Sparkles, Wrench, Headset];

export default function BusinessModel() {
  const t = useSiteT();
  const plans = t.businessModel.plans.map((p, i) => ({
    icon: planIcons[i],
    ...p,
  }));

  return (
    <section id="business" className="relative overflow-hidden bg-white dark:bg-navy-950 py-24 px-6">
      <div className="pointer-events-none absolute inset-0 grid-fade opacity-50" />
      <div className="relative mx-auto max-w-6xl">
        <SectionHeading
          center
          eyebrow={t.businessModel.eyebrow}
          title={t.businessModel.title}
          description={t.businessModel.description}
        />

        <div className="mt-14 grid sm:grid-cols-2 lg:grid-cols-5 gap-5">
          {plans.map(({ icon: Icon, title, desc }, i) => (
            <Reveal key={title} delay={i * 0.08}>
              <div className="flex h-full flex-col items-center text-center gap-3 rounded-2xl border border-slate-200 dark:border-white/10 bg-gradient-to-b from-slate-50 dark:from-white/5 to-transparent p-6">
                <div className="flex h-14 w-14 items-center justify-center rounded-full bg-brand-50 dark:bg-brand-600/15 text-brand-600 dark:text-brand-400 ring-1 ring-brand-100 dark:ring-brand-500/30">
                  <Icon className="h-6 w-6" />
                </div>
                <h3 className="font-semibold text-ink-900 dark:text-white text-sm">{title}</h3>
                <p className="text-xs text-slate-500 dark:text-slate-400">{desc}</p>
              </div>
            </Reveal>
          ))}
        </div>
      </div>
      <SlideNumber n="12" />
    </section>
  );
}
