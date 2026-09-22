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
import { motion } from "framer-motion";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useLanguage } from "../i18n/LanguageContext";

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
  const { t } = useLanguage();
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
    <section className="relative overflow-hidden bg-slate-50 dark:bg-navy-900 py-24 px-6">
      <div className="pointer-events-none absolute inset-0 grid-fade opacity-50" />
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
                <div className="flex items-center gap-3 border-b border-slate-200 dark:border-white/10 py-3.5">
                  <Icon className="h-5 w-5 shrink-0 text-brand-600 dark:text-brand-400" />
                  <span className="text-sm font-medium text-slate-700 dark:text-slate-200">
                    {label}
                  </span>
                </div>
              </Reveal>
            ))}
          </div>
        </div>

        <Reveal delay={0.2} className="flex justify-center">
          <div className="relative flex h-72 w-72 sm:h-80 sm:w-80 items-center justify-center">
            <motion.div
              className="absolute inset-0 rounded-full border border-dashed border-slate-300 dark:border-white/15"
              animate={{ rotate: 360 }}
              transition={{ duration: 30, repeat: Infinity, ease: "linear" }}
            />
            <div className="absolute inset-10 rounded-full border border-slate-200 dark:border-white/10" />

            <motion.div
              animate={{
                boxShadow: [
                  "0 0 0px rgba(59,125,250,0.4)",
                  "0 0 40px rgba(59,125,250,0.5)",
                  "0 0 0px rgba(59,125,250,0.4)",
                ],
              }}
              transition={{ duration: 4, repeat: Infinity }}
              className="flex h-28 w-28 items-center justify-center rounded-full bg-white dark:bg-navy-800 border border-brand-400/40"
            >
              <Truck className="h-12 w-12 text-brand-600 dark:text-brand-400" />
            </motion.div>

            {chips.map(({ icon: Icon, label, pos }) => (
              <motion.div
                key={label}
                animate={{ y: [0, -8, 0] }}
                transition={{ duration: 5, repeat: Infinity, ease: "easeInOut" }}
                className={`absolute ${pos} flex items-center gap-2 rounded-full border border-slate-200 dark:border-white/10 bg-white/90 dark:bg-navy-900/90 px-3 py-1.5 shadow-lg`}
              >
                <Icon className="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" />
                <span className="text-[11px] font-medium text-ink-900 dark:text-white">
                  {label}
                </span>
              </motion.div>
            ))}
          </div>
        </Reveal>
      </div>
      <SlideNumber n="06" />
    </section>
  );
}
