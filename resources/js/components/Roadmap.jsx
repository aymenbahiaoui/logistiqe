import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

export default function Roadmap() {
  const t = useSiteT();
  const phases = t.roadmap.phases;

  return (
    <section id="roadmap" className="relative overflow-hidden bg-surface py-16 px-6">
      <div className="mx-auto max-w-6xl">
        <SectionHeading
          eyebrow={t.roadmap.eyebrow}
          title={t.roadmap.title}
          description={t.roadmap.description}
        />

        <div className="mt-16 relative">
          <div className="hidden lg:block absolute top-3 left-0 right-0 h-px bg-pressed" />

          <div className="grid gap-8 lg:grid-cols-4">
            {phases.map(({ phase, range, items }, i) => (
              <Reveal key={phase} delay={i * 0.1}>
                <div className="relative">
                  <div className="hidden lg:flex h-7 w-7 items-center justify-center rounded-full bg-accent text-accent-fg text-meta font-semibold mb-6 relative z-10">
                    {i + 1}
                  </div>
                  <p className="text-body font-semibold text-fg">{phase}</p>
                  <p className="text-meta font-medium text-accent-text mb-4">
                    {range}
                  </p>
                  <ul className="space-y-2">
                    {items.map((item) => (
                      <li
                        key={item}
                        className="text-body text-fg-muted"
                      >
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
