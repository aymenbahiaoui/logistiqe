import { Package, Warehouse, ShoppingCart, Users } from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useLanguage } from "../i18n/LanguageContext";

const moduleIcons = [Package, Warehouse, ShoppingCart, Users];

export default function Modules() {
  const { t } = useLanguage();
  const modules = t.modules.items.map((m, i) => ({
    icon: moduleIcons[i],
    ...m,
  }));

  return (
    <section id="platform" className="relative overflow-hidden bg-white dark:bg-navy-950 py-24 px-6">
      <div className="mx-auto max-w-6xl">
        <SectionHeading
          eyebrow={t.modules.eyebrow}
          title={t.modules.title}
          description={t.modules.description}
        />

        <div className="mt-14 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {modules.map(({ icon: Icon, title, items }, i) => (
            <Reveal key={title} delay={i * 0.08}>
              <div className="h-full rounded-2xl border border-slate-200 dark:border-white/10 p-6 hover:border-brand-200 dark:hover:border-brand-400/30 hover:shadow-lg hover:shadow-brand-100/50 dark:hover:shadow-none transition-all">
                <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-600/15 text-brand-600 dark:text-brand-400 mb-5">
                  <Icon className="h-6 w-6" />
                </div>
                <h3 className="font-semibold text-ink-900 dark:text-white mb-4">{title}</h3>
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
      <SlideNumber n="05" />
    </section>
  );
}
