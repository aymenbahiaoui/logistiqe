 import { Truck } from "lucide-react";
import KpiCard from "../KpiCard";
import { deliveryStats, deliveriesFull } from "../../../data/dashboardData";

const dotClass = {
  blue: "bg-blue-500",
  violet: "bg-blue-800",
  amber: "bg-amber-500",
  emerald: "bg-emerald-500",
  red: "bg-red-500",
};

const textClass = {
  blue: "text-blue-600 dark:text-blue-400",
  violet: "text-blue-800 dark:text-blue-400",
  amber: "text-amber-600 dark:text-amber-400",
  emerald: "text-emerald-600 dark:text-emerald-400",
  red: "text-red-600 dark:text-red-400",
};

export default function DeliveriesPage() {
  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Livraisons</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Suivi en temps réel de toutes les livraisons en cours et passées.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {deliveryStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Toutes les livraisons</h2>
        <ul className="divide-y divide-slate-100 dark:divide-white/5">
          {deliveriesFull.map((s) => (
            <li key={s.ref} className="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
              <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-600/15 text-brand-600 dark:text-brand-400">
                <Truck className="h-4.5 w-4.5" />
              </span>
              <div className="min-w-0 flex-1">
                <p className="text-sm font-medium text-slate-800 dark:text-slate-100 truncate">
                  {s.ref} · {s.route}
                </p>
                <p className="text-[11px] text-slate-400 dark:text-slate-500">{s.date}</p>
              </div>
              <span className={`flex shrink-0 items-center gap-1.5 text-xs font-medium ${textClass[s.statusColor]}`}>
                <span className={`h-1.5 w-1.5 rounded-full ${dotClass[s.statusColor]}`} />
                {s.status}
              </span>
            </li>
          ))}
        </ul>
      </div>
    </div>
  );
}
