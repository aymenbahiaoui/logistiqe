import { Package } from "lucide-react";

import KpiCard from "../KpiCard";
import DemandChart from "../DemandChart";
import { forecastPageStats, stockoutRisks } from "../../../data/dashboardData";

export default function ForecastPage() {
  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Prévisions IA</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Prévisions de la demande et recommandations générées par l'IA.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {forecastPageStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div className="lg:col-span-2">
          <DemandChart />
        </div>

        <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
          <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Risque de rupture</h2>
          <ul className="space-y-3">
            {stockoutRisks.map((r) => (
              <li key={r.sku} className="flex items-start gap-3">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400">
                  <Package className="h-4.5 w-4.5" />
                </span>
                <div>
                  <p className="text-[13px] font-medium text-slate-800 dark:text-slate-100">
                    {r.sku} – {r.product}
                  </p>
                  <p className="text-[11px] text-slate-400 dark:text-slate-500">
                    Rupture dans {r.daysLeft} jours · Commander {r.recommendedQty.toLocaleString("fr-FR")} unités
                  </p>
                </div>
              </li>
            ))}
          </ul>
        </div>
      </div>
    </div>
  );
}
