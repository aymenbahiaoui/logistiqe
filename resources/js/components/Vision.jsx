import {
  Package,
  Warehouse,
  Truck,
  ShoppingCart,
  Users,
  BrainCircuit,
  LineChart,
} from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import Logo from "./Logo";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const nodeIcons = [
  Package,
  Warehouse,
  Truck,
  ShoppingCart,
  Users,
  BrainCircuit,
  LineChart,
];

export default function Vision() {
  const t = useSiteT();
  const nodes = t.vision.nodes.map((label, i) => ({
    icon: nodeIcons[i],
    label,
  }));
  const radius = 42;

  return (
    <section
      id="vision"
      className="relative overflow-hidden bg-surface py-16 px-6"
    >
      <div className="relative mx-auto max-w-6xl grid lg:grid-cols-2 gap-16 items-center">
        <SectionHeading
          eyebrow={t.vision.eyebrow}
          title={t.vision.title}
          description={t.vision.description}
        />

        <Reveal delay={0.15}>
          <div className="relative mx-auto aspect-square w-full max-w-md">
            <div
              className="absolute inset-0 rounded-full border border-line"
             
             
            />
            <div className="absolute inset-12 rounded-full border border-line" />

            <div className="absolute inset-0 flex items-center justify-center">
              <div
               
               
                className="flex h-20 w-20 items-center justify-center rounded-lg border border-line-strong bg-surface p-2"
              >
                <Logo className="h-full w-full" onLight />
              </div>
            </div>

            {nodes.map(({ icon: Icon, label }, i) => {
              const angle = (i / nodes.length) * 2 * Math.PI - Math.PI / 2;
              const x = 50 + radius * Math.cos(angle);
              const y = 50 + radius * Math.sin(angle);
              return (
                <div
                  key={label}
                  className="absolute flex flex-col items-center gap-2 -translate-x-1/2 -translate-y-1/2"
                  style={{ left: `${x}%`, top: `${y}%` }}
                >
                  <div className="flex h-10 w-10 items-center justify-center rounded-md border border-line bg-surface text-accent-text">
                    <Icon className="h-5 w-5" />
                  </div>
                  <span className="text-label font-medium text-fg-secondary text-center whitespace-nowrap">
                    {label}
                  </span>
                </div>
              );
            })}
          </div>
        </Reveal>
      </div>
      <SlideNumber n="04" />
    </section>
  );
}
