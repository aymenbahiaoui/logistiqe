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
    <section id="business" className="relative overflow-hidden bg-surface py-16 px-6">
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
              <div className="flex h-full flex-col items-center text-center gap-3 rounded-md border border-line p-6">
                <div className="flex h-10 w-10 items-center justify-center rounded-md bg-accent-subtle text-accent-text">
                  <Icon className="h-6 w-6" />
                </div>
                <h3 className="font-semibold text-fg text-body">{title}</h3>
                <p className="text-meta text-fg-muted">{desc}</p>
              </div>
            </Reveal>
          ))}
        </div>
      </div>
      <SlideNumber n="12" />
    </section>
  );
}
