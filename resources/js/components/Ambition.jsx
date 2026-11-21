import { MapPin, ArrowRight } from "lucide-react";
import Reveal from "./Reveal";
import Logo from "./Logo";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

export default function Ambition() {
  const t = useSiteT();
  const journey = t.ambition.journey;

  return (
    <section className="relative overflow-hidden bg-surface pt-16 pb-16 px-6">

      <div className="relative mx-auto max-w-6xl">
        <div className="grid lg:grid-cols-2 gap-10 items-center">
          <Reveal>
            <span className="label-caps mb-2 inline-block text-accent-text">
              {t.ambition.eyebrow}
            </span>
            <h2 className="text-display font-semibold text-fg">
              {t.ambition.titleBefore}
              <span className="text-accent-text">{t.ambition.titleHighlight}</span>
            </h2>
            <p className="mt-4 max-w-2xl text-heading sm:text-lg leading-relaxed text-fg-secondary">
              {t.ambition.description}
            </p>
          </Reveal>

          <Reveal delay={0.3} className="flex flex-col items-center lg:items-end gap-3 text-center lg:text-right">
            <div className="rounded-md bg-surface p-3 border border-line">
              <Logo className="h-10 w-10" onLight />
            </div>
            <p className="text-fg font-semibold">
              INTELLIGENCE <span className="text-accent-text">LOGISTIQUE</span>
            </p>
            <p className="text-body text-fg-muted">
              {t.ambition.tagline}
            </p>
          </Reveal>
        </div>

        <Reveal delay={0.35} className="mt-16">
          <div className="flex flex-wrap items-center justify-center gap-3 sm:gap-5">
            {journey.map((step, i) => (
              <div key={step} className="flex items-center gap-3 sm:gap-5">
                <div
                 
                 
                 
                 
                  className="flex items-center gap-2 rounded-sm border border-line bg-raised px-4 py-3"
                >
                  <MapPin className="h-4 w-4 text-accent-text" />
                  <span className="text-body font-medium text-fg whitespace-nowrap">
                    {step}
                  </span>
                </div>
                {i < journey.length - 1 && (
                  <ArrowRight className="h-4 w-4 text-fg-muted shrink-0" />
                )}
              </div>
            ))}
          </div>
        </Reveal>

        <Reveal delay={0.45} className="mt-14 flex justify-center">
          <a
            href="#partnership"
            className="inline-flex items-center gap-2 rounded-sm bg-accent hover:bg-accent-hover transition-colors px-6 py-3 text-body font-semibold text-accent-fg"
          >
            {t.ambition.cta}
            <ArrowRight className="h-4 w-4" />
          </a>
        </Reveal>
      </div>

      <div className="relative mt-20 border-t border-line pt-8 flex items-center justify-center gap-4 max-w-6xl mx-auto text-meta text-fg-muted">
        <span>
          {t.ambition.footerRights.replace("{year}", new Date().getFullYear())}
        </span>
      </div>

      <SlideNumber n="15" />
    </section>
  );
}
