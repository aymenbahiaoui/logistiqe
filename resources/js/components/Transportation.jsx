import {
  Truck,
  UserCog,
  Wrench,
  Route,
  Fuel,
  PackageCheck,
  ClipboardCheck,
  Bell,
} from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const featureIcons = [
  Truck,
  UserCog,
  Wrench,
  Route,
  Fuel,
  PackageCheck,
  ClipboardCheck,
  Bell,
];
const chipIcons = [Route, Fuel, Bell];
const chipPositions = ["top-2 left-6", "bottom-8 right-2", "bottom-2 left-8"];

export default function Transportation() {
  const t = useSiteT();
  const features = t.transportation.features.map((label, i) => ({
    icon: featureIcons[i],
    label,
  }));
  const chips = t.transportation.chips.map((label, i) => ({
    icon: chipIcons[i],
    label,
    pos: chipPositions[i],
  }));

  return (
    <section className="relative overflow-hidden bg-raised py-16 px-6">
      <div className="relative mx-auto max-w-6xl grid lg:grid-cols-2 gap-16 items-center">
        <div>
          <SectionHeading
            eyebrow={t.transportation.eyebrow}
            title={t.transportation.title}
            description={t.transportation.description}
          />

          <div className="mt-10 grid sm:grid-cols-2">
            {features.map(({ icon: Icon, label }, i) => (
              <Reveal key={label} delay={i * 0.05}>
                <div className="flex items-center gap-3 border-b border-line py-3.5">
                  <Icon className="h-5 w-5 shrink-0 text-accent-text" />
                  <span className="text-body font-medium text-fg-secondary">
                    {label}
                  </span>
                </div>
              </Reveal>
            ))}
          </div>
        </div>

        <Reveal delay={0.2} className="flex justify-center">
          <div className="relative flex h-72 w-72 sm:h-80 sm:w-80 items-center justify-center">
            <div
              className="absolute inset-0 rounded-full border border-line"
             
             
            />
            <div className="absolute inset-10 rounded-full border border-line" />

            <div
             
             
              className="flex h-24 w-24 items-center justify-center rounded-lg border border-line-strong bg-surface"
            >
              <Truck className="h-12 w-12 text-accent-text" />
            </div>

            {chips.map(({ icon: Icon, label, pos }) => (
              <div
                key={label}
               
               
                className={`absolute ${pos} flex items-center gap-2 rounded-sm border border-line bg-surface px-3 py-2`}
              >
                <Icon className="h-3.5 w-3.5 text-accent-text" />
                <span className="text-label font-medium text-fg">
                  {label}
                </span>
              </div>
            ))}
          </div>
        </Reveal>
      </div>
      <SlideNumber n="06" />
    </section>
  );
}
