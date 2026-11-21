import {
  FileSpreadsheet,
  EyeOff,
  PackageX,
  Clock,
  TrendingUp,
  Users,
  BarChart3,
  TrendingDown,
  Gauge,
  Frown,
} from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const problemIcons = [FileSpreadsheet, EyeOff, PackageX, Clock, TrendingUp, Users];
const resultIcons = [TrendingDown, Gauge, Frown, BarChart3];

export default function Challenge() {
  const t = useSiteT();
  const problems = t.challenge.problems.map((label, i) => ({
    icon: problemIcons[i],
    label,
  }));
  const results = t.challenge.results.map((label, i) => ({
    icon: resultIcons[i],
    label,
  }));

  return (
    <section className="relative overflow-hidden bg-raised py-16 px-6">
      <div className="relative mx-auto max-w-6xl">
        <SectionHeading
          eyebrow={t.challenge.eyebrow}
          title={t.challenge.title}
          description={t.challenge.description}
        />

        <div className="mt-14 grid sm:grid-cols-2 gap-4">
          {problems.map(({ icon: Icon, label }, i) => (
            <Reveal key={label} delay={i * 0.06}>
              <div className="h-full flex items-start gap-3 rounded-md border border-line bg-surface p-4">
                <Icon className="h-5 w-5 shrink-0 text-accent-text" />
                <span className="text-body text-fg-secondary">{label}</span>
              </div>
            </Reveal>
          ))}
        </div>

        <Reveal delay={0.35}>
          <div className="mt-8 rounded-md border border-line p-6 sm:p-8">
            <p className="label-caps mb-6 text-accent-text">
              {t.challenge.resultLabel}
            </p>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:divide-x sm:divide-line">
              {results.map(({ icon: Icon, label }) => (
                <div
                  key={label}
                  className="flex flex-col items-center text-center gap-2 px-2"
                >
                  <Icon className="h-6 w-6 text-accent-text" />
                  <span className="text-body font-medium text-fg">
                    {label}
                  </span>
                </div>
              ))}
            </div>
          </div>
        </Reveal>
      </div>
      <SlideNumber n="03" />
    </section>
  );
}
