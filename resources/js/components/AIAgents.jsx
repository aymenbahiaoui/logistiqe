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
import { motion } from "framer-motion";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import Logo from "./Logo";
import SlideNumber from "./SlideNumber";
import { useLanguage } from "../i18n/LanguageContext";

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
  const { t } = useLanguage();
  const agents = t.aiAgents.agents.map((label, i) => ({
    icon: agentIcons[i],
    label,
  }));
  const radius = 42;

  return (
    <section id="ai" className="relative overflow-hidden bg-slate-50 dark:bg-navy-900 py-24 px-6">
      <div className="mx-auto max-w-6xl">
        <SectionHeading
          center
          eyebrow={t.aiAgents.eyebrow}
          title={t.aiAgents.title}
          description={t.aiAgents.description}
        />

        <Reveal delay={0.15} className="mt-16">
          <div className="relative mx-auto aspect-square w-full max-w-lg">
            <div className="absolute inset-[12%] rounded-full border border-slate-200 dark:border-white/10" />

            <div className="absolute inset-0 flex items-center justify-center">
              <motion.div
                animate={{
                  boxShadow: [
                    "0 0 0px rgba(59,125,250,0.35)",
                    "0 0 36px rgba(59,125,250,0.35)",
                    "0 0 0px rgba(59,125,250,0.35)",
                  ],
                }}
                transition={{ duration: 4, repeat: Infinity }}
                className="flex flex-col h-24 w-24 items-center justify-center gap-1 rounded-full bg-white border border-brand-400/40 shadow-md"
              >
                <Logo className="h-9 w-9" onLight />
                <span className="text-[9px] font-semibold tracking-wider text-brand-600">
                  {t.aiAgents.orchestrator}
                </span>
              </motion.div>
            </div>

            {agents.map(({ icon: Icon, label }, i) => {
              const angle = (i / agents.length) * 2 * Math.PI - Math.PI / 2;
              const x = 50 + radius * Math.cos(angle);
              const y = 50 + radius * Math.sin(angle);
              return (
                <div
                  key={label}
                  className="absolute flex flex-col items-center gap-1.5 -translate-x-1/2 -translate-y-1/2 w-24"
                  style={{ left: `${x}%`, top: `${y}%` }}
                >
                  <div className="flex h-11 w-11 items-center justify-center rounded-full bg-white dark:bg-navy-800 shadow-md dark:shadow-none ring-1 ring-slate-200 dark:ring-white/10 text-brand-600 dark:text-brand-300">
                    <Icon className="h-5 w-5" />
                  </div>
                  <span className="text-[11px] font-medium text-slate-600 dark:text-slate-300 text-center leading-tight">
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
