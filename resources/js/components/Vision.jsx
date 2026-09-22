import {
  Package,
  Warehouse,
  Truck,
  ShoppingCart,
  Users,
  BrainCircuit,
  LineChart,
} from "lucide-react";
import { motion } from "framer-motion";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import Logo from "./Logo";
import SlideNumber from "./SlideNumber";
import { useLanguage } from "../i18n/LanguageContext";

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
  const { t } = useLanguage();
  const nodes = t.vision.nodes.map((label, i) => ({
    icon: nodeIcons[i],
    label,
  }));
  const radius = 42;

  return (
    <section
      id="vision"
      className="relative overflow-hidden bg-white dark:bg-navy-950 py-24 px-6"
    >
      <div className="relative mx-auto max-w-6xl grid lg:grid-cols-2 gap-16 items-center">
        <SectionHeading
          eyebrow={t.vision.eyebrow}
          title={t.vision.title}
          description={t.vision.description}
        />

        <Reveal delay={0.15}>
          <div className="relative mx-auto aspect-square w-full max-w-md">
            <motion.div
              className="absolute inset-0 rounded-full border border-dashed border-slate-300 dark:border-white/15"
              animate={{ rotate: 360 }}
              transition={{ duration: 40, repeat: Infinity, ease: "linear" }}
            />
            <div className="absolute inset-[15%] rounded-full border border-slate-200 dark:border-white/10" />

            <div className="absolute inset-0 flex items-center justify-center">
              <motion.div
                animate={{ boxShadow: [
                  "0 0 0px rgba(59,125,250,0.4)",
                  "0 0 40px rgba(59,125,250,0.5)",
                  "0 0 0px rgba(59,125,250,0.4)",
                ] }}
                transition={{ duration: 4, repeat: Infinity }}
                className="flex h-20 w-20 items-center justify-center rounded-full bg-white border border-brand-400/40 p-2"
              >
                <Logo className="h-full w-full" onLight />
              </motion.div>
            </div>

            {nodes.map(({ icon: Icon, label }, i) => {
              const angle = (i / nodes.length) * 2 * Math.PI - Math.PI / 2;
              const x = 50 + radius * Math.cos(angle);
              const y = 50 + radius * Math.sin(angle);
              return (
                <div
                  key={label}
                  className="absolute flex flex-col items-center gap-1.5 -translate-x-1/2 -translate-y-1/2"
                  style={{ left: `${x}%`, top: `${y}%` }}
                >
                  <div className="flex h-11 w-11 items-center justify-center rounded-full bg-white dark:bg-navy-800 shadow-md dark:shadow-none ring-1 ring-slate-200 dark:ring-0 border-0 dark:border dark:border-white/10 text-brand-600 dark:text-brand-300">
                    <Icon className="h-5 w-5" />
                  </div>
                  <span className="text-[11px] font-medium text-slate-600 dark:text-slate-300 text-center whitespace-nowrap">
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
