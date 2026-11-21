import { Boxes, Users2, Truck, Sparkles, Check } from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import Logo from "./Logo";
import { useSiteT } from "../i18n/useSiteT";

const ecosystemIcons = [Boxes, Users2, Truck, Sparkles];
const activeIndex = 2;

export default function About() {
  const t = useSiteT();
  const ecosystem = t.about.ecosystem.map((label, i) => ({
    icon: ecosystemIcons[i],
    label,
    active: i === activeIndex,
  }));

  return (
    <section id="about" className="relative overflow-hidden bg-surface py-16 px-6">
      <div className="mx-auto max-w-6xl grid md:grid-cols-2 gap-16 items-center">
        <div>
          <SectionHeading
            eyebrow={t.about.eyebrow}
            title={t.about.title}
            description={t.about.description}
          />

          <Reveal delay={0.15} className="mt-10">
            <p className="label-caps mb-4 text-fg-muted">
              {t.about.ecosystemLabel}
            </p>
            <ul className="space-y-3">
              {ecosystem.map(({ icon: Icon, label, active }) => (
                <li
                  key={label}
                  className={`flex items-center gap-3 rounded-md border px-4 py-3 transition-colors ${
 active
 ?"border-accent bg-accent-subtle text-accent-text"
 :"border-line text-fg-secondary"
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
                                    <Logo className="h-32 w-32 sm:h-40 sm:w-40" />
          </div>
        </Reveal>
      </div>
      <SlideNumber n="02" />
    </section>
  );
}
