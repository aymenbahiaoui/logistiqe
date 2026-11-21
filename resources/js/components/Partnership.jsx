import { Handshake, Check, ArrowRight } from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

export default function Partnership() {
  const t = useSiteT();

  return (
    <section id="partnership" className="relative overflow-hidden bg-raised py-16 px-6">
      <div className="mx-auto max-w-4xl">
        <Reveal>
          <div className="rounded-3xl border border-line bg-surface p-8 sm:p-12">
            <div className="grid sm:grid-cols-[auto_1fr] gap-8 items-start">
              <div className="flex h-16 w-16 items-center justify-center rounded-md bg-accent-subtle text-accent-text mx-auto sm:mx-0">
                <Handshake className="h-8 w-8" />
              </div>

              <div>
                <SectionHeading
                  eyebrow={t.partnership.eyebrow}
                  title={t.partnership.title}
                  description={t.partnership.description}
                />

                <ul className="mt-8 grid sm:grid-cols-2 gap-3">
                  {t.partnership.points.map((p) => (
                    <li key={p} className="flex items-start gap-2 text-body text-fg-secondary">
                      <Check className="h-4 w-4 text-accent-text mt-1 shrink-0" />
                      {p}
                    </li>
                  ))}
                </ul>

                <div className="mt-8 flex justify-center">
                  <a
                    href="https://intel-sigma.vercel.app/contact"
                    className="inline-flex items-center gap-2 rounded-sm bg-accent hover:bg-accent-hover transition-colors px-6 py-3 text-body font-semibold text-accent-fg"
                  >
                    {t.partnership.cta}
                    <ArrowRight className="h-4 w-4" />
                  </a>
                </div>
              </div>
            </div>
          </div>
        </Reveal>
      </div>
      <SlideNumber n="14" />
    </section>
  );
}
