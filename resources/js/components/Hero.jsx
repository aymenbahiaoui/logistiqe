import { ArrowRight, PlayCircle } from "lucide-react";
import Logo from "./Logo";
import HeroGraphic from "./HeroGraphic";
import SlideNumber from "./SlideNumber";
import { buttonClass } from "./ui/Button";
import { useSiteT } from "../i18n/useSiteT";

/** Landing hero: product name, 24px heading, tagline, two actions, corridor diagram. */
export default function Hero() {
  const t = useSiteT();

  return (
    <section id="top" className="relative border-b border-line bg-canvas px-4 pb-16 pt-28 sm:px-6">
      <div className="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-2">
        <div>
          <div className="mb-6 flex items-center gap-3">
            <Logo className="h-9 w-9" />
            <span className="leading-tight">
              <span className="block text-heading font-semibold tracking-wide text-fg">INTELLIGENCE</span>
              <span className="block text-heading font-semibold tracking-wide text-fg-muted">LOGISTIQUE</span>
            </span>
          </div>

          <h1 className="max-w-xl text-display font-semibold text-fg">
            {t.hero.headingBefore}
            <span className="text-accent-text">{t.hero.headingHighlight}</span>
            {t.hero.headingAfter}
          </h1>

          <p className="mt-4 text-heading font-medium text-accent-text">{t.hero.tagline}</p>

          <p className="mt-2 max-w-lg text-body text-fg-muted">{t.hero.description}</p>

          <div className="mt-8 flex flex-wrap items-center gap-3">
            <a href="#partnership" className={buttonClass("primary", "md")}>
              {t.hero.ctaPrimary}
              <ArrowRight aria-hidden="true" className="h-4 w-4 rtl:rotate-180" />
            </a>
            <a href="#vision" className={buttonClass("secondary", "md")}>
              <PlayCircle aria-hidden="true" className="h-4 w-4" />
              {t.hero.ctaSecondary}
            </a>
          </div>

          <p className="label-caps mt-10 text-fg-muted">
            {t.hero.poweredByLabel}
            <br />
            <span className="text-fg-secondary">{t.hero.poweredByName}</span>
          </p>
        </div>

        <HeroGraphic />
      </div>

      <SlideNumber n="01" />
    </section>
  );
}
