import {
  Users,
  Smartphone,
  ShieldCheck,
  Briefcase,
  Bot,
  Database,
  LineChart,
  LayoutDashboard,
  ArrowRight,
  ArrowDown,
} from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useLanguage } from "../i18n/LanguageContext";

const row1Icons = [Users, Smartphone, ShieldCheck];
const row2Icons = [Briefcase, Bot, Database];
const row3Icons = [LineChart, LayoutDashboard];

function Node({ icon: Icon, label }) {
  return (
    <div className="flex items-center gap-3 rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 px-5 py-4 flex-1 min-w-[10rem]">
      <Icon className="h-5 w-5 text-brand-600 dark:text-brand-400 shrink-0" />
      <span className="text-sm font-medium text-slate-700 dark:text-slate-200">{label}</span>
    </div>
  );
}

export default function Architecture() {
  const { t } = useLanguage();
  const row1 = t.architecture.row1.map((label, i) => ({
    icon: row1Icons[i],
    label,
  }));
  const row2 = t.architecture.row2.map((label, i) => ({
    icon: row2Icons[i],
    label,
  }));
  const row3 = t.architecture.row3.map((label, i) => ({
    icon: row3Icons[i],
    label,
  }));

  return (
    <section className="relative overflow-hidden bg-white dark:bg-navy-950 py-24 px-6">
      <div className="pointer-events-none absolute inset-0 grid-fade opacity-50" />
      <div className="relative mx-auto max-w-5xl">
        <SectionHeading
          center
          eyebrow={t.architecture.eyebrow}
          title={t.architecture.title}
          description={t.architecture.description}
        />

        <div className="mt-14 space-y-4">
          <Reveal>
            <div className="flex flex-col sm:flex-row items-center gap-4">
              {row1.map((n, i) => (
                <div key={n.label} className="flex items-center gap-4 flex-1 w-full sm:w-auto">
                  <Node {...n} />
                  {i < row1.length - 1 && (
                    <ArrowRight className="hidden sm:block h-5 w-5 text-slate-500 shrink-0" />
                  )}
                </div>
              ))}
            </div>
          </Reveal>

          <Reveal delay={0.1} className="flex justify-center">
            <ArrowDown className="h-5 w-5 text-slate-500" />
          </Reveal>

          <Reveal delay={0.15}>
            <div className="flex flex-col sm:flex-row items-center gap-4">
              {row2.map((n, i) => (
                <div key={n.label} className="flex items-center gap-4 flex-1 w-full sm:w-auto">
                  <Node {...n} />
                  {i < row2.length - 1 && (
                    <ArrowRight className="hidden sm:block h-5 w-5 text-slate-500 shrink-0" />
                  )}
                </div>
              ))}
            </div>
          </Reveal>

          <Reveal delay={0.2} className="flex justify-center">
            <ArrowDown className="h-5 w-5 text-slate-500" />
          </Reveal>

          <Reveal delay={0.25}>
            <div className="flex flex-col sm:flex-row items-center gap-4 sm:max-w-md sm:mx-auto">
              {row3.map((n, i) => (
                <div key={n.label} className="flex items-center gap-4 flex-1 w-full sm:w-auto">
                  <Node {...n} />
                  {i < row3.length - 1 && (
                    <ArrowRight className="hidden sm:block h-5 w-5 text-slate-500 shrink-0" />
                  )}
                </div>
              ))}
            </div>
          </Reveal>
        </div>
      </div>
      <SlideNumber n="08" />
    </section>
  );
}
