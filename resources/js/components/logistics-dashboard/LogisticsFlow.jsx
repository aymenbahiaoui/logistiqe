import { ShoppingCart, Package, Warehouse, Truck, PackageCheck, CheckCircle2, ChevronRight } from "lucide-react";
import { logisticsFlow, pendingDeliveries } from "../../data/dashboardData";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict, tr } from "../../i18n/dashboardDict";

const icons = { ShoppingCart, Package, Warehouse, Truck, PackageCheck };

const colorMap = {
  emerald: { ring: "border-blue-800", icon: "text-blue-800 dark:text-blue-400", hex: "#1e40af" },
  blue: { ring: "border-blue-800", icon: "text-blue-800 dark:text-blue-400", hex: "#1e40af" },
  cyan: { ring: "border-blue-800", icon: "text-blue-800 dark:text-blue-400", hex: "#1e40af" },
  violet: { ring: "border-blue-800", icon: "text-blue-800 dark:text-blue-400", hex: "#1e40af" },
  amber: { ring: "border-blue-800", icon: "text-blue-800 dark:text-blue-400", hex: "#1e40af" },
};

const NODE_SIZE = 52;

export default function LogisticsFlow() {
  const t = useT(dashboardDict);
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-6">{t.flowTitle}</h2>

      <div className="flex items-start overflow-x-auto pb-2">
        {logisticsFlow.map((step, i) => {
          const Icon = icons[step.icon];
          const c = colorMap[step.color];
          const next = logisticsFlow[i + 1];
          return (
            <div key={step.key} className="flex items-start">
              <div className="flex w-28 shrink-0 flex-col items-center text-center">
                <div
                  className={`relative flex items-center justify-center rounded-full border-2 bg-white dark:bg-navy-900 ${c.ring}`}
                  style={{ height: NODE_SIZE, width: NODE_SIZE }}
                >
                  <Icon className={`h-5 w-5 ${c.icon}`} />
                  <span className="absolute -bottom-1 -end-1 flex h-4 w-4 items-center justify-center rounded-full bg-white dark:bg-navy-900">
                    <CheckCircle2 className="h-4 w-4 text-blue-800 dark:text-blue-400" />
                  </span>
                </div>
                <p className="mt-2 text-[15px] font-semibold text-slate-900 dark:text-white">{step.percent}%</p>
                <p className="text-xs font-medium text-slate-600 dark:text-slate-300">{tr(t, step.label)}</p>
                <p className="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">{tr(t, step.metric)}</p>
              </div>

              {next && (
                <div className="flex items-center pt-6 w-10 shrink-0 justify-center">
                  <div
                    className="h-0.5 w-6"
                    style={{ background: `linear-gradient(to right, ${c.hex}, ${colorMap[next.color].hex})` }}
                  />
                  <ChevronRight className="h-3.5 w-3.5 text-slate-300 dark:text-slate-600 -ml-1" />
                </div>
              )}
            </div>
          );
        })}

        <div className="flex items-center pt-6 w-10 shrink-0 justify-center">
          <div
            className="h-0.5 w-6"
            style={{ background: `linear-gradient(to right, ${colorMap.amber.hex}, transparent)` }}
          />
          <ChevronRight className="h-3.5 w-3.5 text-slate-300 dark:text-slate-600 -ml-1" />
        </div>
        <div className="flex w-16 shrink-0 flex-col items-center text-center">
          <div
            className="flex items-center justify-center rounded-full border-2 border-dashed border-slate-300 text-sm font-bold text-slate-500 dark:border-white/20 dark:text-slate-400"
            style={{ height: NODE_SIZE, width: NODE_SIZE }}
          >
            {pendingDeliveries}
          </div>
          <p className="mt-2 text-[11px] text-slate-400 dark:text-slate-500">{t.pendingDeliveries}</p>
        </div>
      </div>
    </div>
  );
}
