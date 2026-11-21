import {
  Package,
  Warehouse,
  Truck,
  ShoppingCart,
  Users,
  LineChart,
  ShieldAlert,
  UserCheck,
} from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import Logo from "./Logo";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const agentIcons = [
  Package,
  Warehouse,
  Truck,
  ShoppingCart,
  Users,
  LineChart,
  ShieldAlert,
  UserCheck,
];

export default function AIAgents() {
  const t = useSiteT();
  const agents = t.aiAgents.agents.map((label, i) => ({
    icon: agentIcons[i],
    label,
  }));
  const radius = 42;

  return (
    <section id="ai" className="relative overflow-hidden bg-raised py-16 px-6">
      <div className="mx-auto max-w-6xl">
        <SectionHeading
          center
          eyebrow={t.aiAgents.eyebrow}
          title={t.aiAgents.title}
          description={t.aiAgents.description}
        />

        <Reveal delay={0.15} className="mt-16">
          <div className="relative mx-auto aspect-square w-full max-w-lg">
            <div className="absolute inset-10 rounded-full border border-line" />

            <div className="absolute inset-0 flex items-center justify-center">
              <div
               
               
                className="flex h-24 w-24 flex-col items-center justify-center gap-1 rounded-lg border border-line-strong bg-surface"
              >
                <Logo className="h-9 w-9" onLight />
                <span className="text-label font-semibold text-accent-text">
                  {t.aiAgents.orchestrator}
                </span>
              </div>
            </div>

            {agents.map(({ icon: Icon, label }, i) => {
              const angle = (i / agents.length) * 2 * Math.PI - Math.PI / 2;
              const x = 50 + radius * Math.cos(angle);
              const y = 50 + radius * Math.sin(angle);
              return (
                <div
                  key={label}
                  className="absolute flex flex-col items-center gap-2 -translate-x-1/2 -translate-y-1/2 w-24"
                  style={{ left: `${x}%`, top: `${y}%` }}
                >
                  <div className="flex h-10 w-10 items-center justify-center rounded-md border border-line bg-surface text-accent-text">
                    <Icon className="h-5 w-5" />
                  </div>
                  <span className="text-label font-medium text-fg-secondary text-center leading-tight">
                    {label}
                  </span>
                </div>
              );
            })}
          </div>
        </Reveal>
      </div>
      <SlideNumber n="07" />
    </section>
  );
}
