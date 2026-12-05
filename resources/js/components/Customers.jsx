import {
  Factory,
  Truck,
  Store,
  ShoppingBag,
  ShoppingCart,
  HeartPulse,
  HardHat,
  Globe2,
  Ship,
  Landmark,
} from "lucide-react";
import Reveal from "./Reveal";
import SectionHeading from "./SectionHeading";
import SlideNumber from "./SlideNumber";
import { useSiteT } from "../i18n/useSiteT";

const customerIcons = [
  Factory,
  Truck,
  Store,
  ShoppingBag,
  ShoppingCart,
  HeartPulse,
  HardHat,
  Globe2,
  Ship,
  Landmark,
];

export default function Customers() {
  const t = useSiteT();
  const customers = t.customers.items.map((label, i) => ({
    icon: customerIcons[i],
    label,
  }));

  return (
    <section className="relative overflow-hidden bg-slate-50 dark:bg-navy-900 py-24 px-6">
      <div className="mx-auto max-w-6xl">
        <SectionHeading
          center
          eyebrow={t.customers.eyebrow}
          title={t.customers.title}
          description={t.customers.description}
        />

        <div className="mt-14 grid grid-cols-2 sm:grid-cols-5 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-transparent divide-y divide-slate-200 dark:divide-white/10 sm:divide-y-0">
          {customers.map(({ icon: Icon, label }, i) => (
            <Reveal key={label} delay={i * 0.05}>
              <div
                className={`flex h-full flex-col items-center text-center gap-3 p-6 sm:border-slate-200 dark:sm:border-white/10 ${
                  i % 5 !== 4 ? "sm:border-r" : ""
                } ${i < 5 ? "sm:border-b" : ""}`}
              >
                <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-600/20 text-brand-600 dark:text-brand-400">
                  <Icon className="h-6 w-6" />
                </div>
                <span className="text-sm font-medium text-slate-600 dark:text-slate-200">
                  {label}
                </span>
              </div>
            </Reveal>
          ))}
        </div>
      </div>
      <SlideNumber n="11" />
    </section>
  );
}
