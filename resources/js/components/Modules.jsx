import { Package, Warehouse, ShoppingCart, Users } from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const moduleIcons = [Package, Warehouse, ShoppingCart, Users];

export default function Modules() {
  const t = useSiteT();
  const modules = t.modules.items.map((m, i) => ({
    icon: moduleIcons[i],
    ...m,
  }));

  return (
    <section id="platform" className="relative overflow-hidden bg-surface py-16 px-6">
      <div className="mx-auto max-w-6xl">
        <SectionHeading
          eyebrow={t.modules.eyebrow}
          title={t.modules.title}
          description={t.modules.description}
        />

        <div className="mt-14 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
          {modules.map(({ icon: Icon, title, items }, i) => (
            <Reveal key={title} delay={i * 0.08}>
              <div className="h-full rounded-md border border-line p-6 hover:border-line transition-colors">
                <div className="flex h-12 w-12 items-center justify-center rounded-md bg-accent-subtle text-accent-text mb-5">
                  <Icon className="h-6 w-6" />
                </div>
                <h3 className="font-semibold text-fg mb-4">{title}</h3>
                <ul className="space-y-2">
                  {items.map((item) => (
                    <li
                      key={item}
                      className="text-body text-fg-muted flex items-center gap-2"
                    >
                      <span className="h-1 w-1 rounded-full bg-accent shrink-0" />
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
