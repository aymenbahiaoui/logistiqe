import { Users } from "lucide-react";
import KpiCard from "../KpiCard";
import { warehouseStats, warehousesList, warehouseStatusLabels } from "../../../data/dashboardData";

const statusStyles = {
  active: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  maintenance: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
};

export default function WarehousesPage() {
  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Entrepôts</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Capacité, personnel et statut de votre réseau.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        {warehouseStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        {warehousesList.map((w) => (
          <div
            key={w.name}
            className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]"
          >
            <div className="flex items-start justify-between">
              <div>
                <h3 className="font-semibold text-slate-900 dark:text-white">{w.name}</h3>
                <p className="text-xs text-slate-400 dark:text-slate-500">{w.location}</p>
              </div>
              <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[w.status]}`}>
                {warehouseStatusLabels[w.status]}
              </span>
            </div>

            <div className="mt-5">
              <div className="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 mb-1.5">
                <span>Utilisation</span>
                <span>{w.utilization}%</span>
              </div>
              <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                <div
                  className="h-full rounded-full bg-blue-800 dark:bg-blue-400"
                  style={{ width: `${w.utilization}%` }}
                />
              </div>
            </div>

            <div className="mt-4 flex items-center gap-1.5 text-sm text-slate-500 dark:text-slate-400">
              <Users className="h-4 w-4" />
              {w.staff} employés
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
