import {
  Gauge,
  PiggyBank,
  PackageCheck,
  Truck,
  Eye,
  Workflow,
  BrainCog,
  CloudCog,
} from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const benefitIcons = [
  Gauge,
  PiggyBank,
  PackageCheck,
  Truck,
  Eye,
  Workflow,
  BrainCog,
  CloudCog,
];

export default function Benefits() {
  const t = useSiteT();
  const benefits = t.benefits.items.map((label, i) => ({
    icon: benefitIcons[i],
    label,
  }));

  return (
    <section className="relative overflow-hidden bg-raised py-16 px-6">
      <div className="relative mx-auto max-w-6xl">
        <SectionHeading
          center
          eyebrow={t.benefits.eyebrow}
          title={t.benefits.title}
          description={t.benefits.description}
        />

        <div className="mt-14 grid grid-cols-2 sm:grid-cols-4 rounded-md border border-line bg-surface divide-y divide-line sm:divide-y-0">
          {benefits.map(({ icon: Icon, label }, i) => (
            <Reveal key={label} delay={i * 0.06}>
              <div
                className={`flex h-full flex-col items-center text-center gap-3 p-6 sm:border-line ${
 i % 4 !== 3 ?"sm:border-r":""
 } ${i < 4 ?"sm:border-b":""}`}
              >
                <div className="flex h-12 w-12 items-center justify-center rounded-md bg-accent-subtle text-accent-text">
                  <Icon className="h-6 w-6" />
                </div>
                <span className="text-body font-medium text-fg-secondary">
                  {label}
                </span>
              </div>
            </Reveal>
          ))}
        </div>
      </div>
      <SlideNumber n="10" />
    </section>
  );
}
