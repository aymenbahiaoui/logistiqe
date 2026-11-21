import {
  TrendingUp,
  Route,
  Coins,
  ScanEye,
  ClipboardList,
  BarChart4,
  ShieldAlert,
  FileText,
  Lightbulb,
  RefreshCw,
  Brain,
} from "lucide-react";
import { motion } from "framer-motion";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const leftIcons = [TrendingUp, Route, Coins, ScanEye, ClipboardList];
const rightIcons = [BarChart4, ShieldAlert, FileText, Lightbulb, RefreshCw];

function Item({ icon: Icon, label, align }) {
  return (
    <div
      className={`flex items-center gap-3 ${
        align === "right" ? "sm:flex-row-reverse sm:text-right" : ""
      }`}
    >
      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-600/15 text-brand-600 dark:text-brand-400">
        <Icon className="h-5 w-5" />
      </div>
      <span className="text-sm font-medium text-slate-600 dark:text-slate-300">{label}</span>
    </div>
  );
}

export default function AI() {
  const t = useSiteT();
  const left = t.ai.left.map((label, i) => ({ icon: leftIcons[i], label }));
  const right = t.ai.right.map((label, i) => ({ icon: rightIcons[i], label }));

  return (
    <section className="relative overflow-hidden bg-white dark:bg-navy-950 py-24 px-6">
      <div className="mx-auto max-w-5xl">
        <SectionHeading
          center
          eyebrow={t.ai.eyebrow}
          title={t.ai.title}
          description={t.ai.description}
        />

        <div className="mt-16 grid sm:grid-cols-3 gap-10 items-center">
          <div className="space-y-6 order-2 sm:order-1">
            {left.map((item, i) => (
              <Reveal key={item.label} delay={i * 0.07}>
                <Item {...item} />
              </Reveal>
            ))}
          </div>

          <Reveal delay={0.2} className="order-1 sm:order-2 flex justify-center">
            <motion.div
              animate={{ y: [0, -12, 0] }}
              transition={{ duration: 5, repeat: Infinity, ease: "easeInOut" }}
              className="flex h-36 w-36 items-center justify-center rounded-full bg-gradient-to-br from-ink-900 to-navy-800 text-brand-400 shadow-xl shadow-brand-100"
            >
              <Brain className="h-16 w-16" />
            </motion.div>
          </Reveal>

          <div className="space-y-6 order-3">
            {right.map((item, i) => (
              <Reveal key={item.label} delay={i * 0.07}>
                <Item {...item} align="right" />
              </Reveal>
            ))}
          </div>
        </div>
      </div>
      <SlideNumber n="09" />
    </section>
  );
}
