import KpiCard from "../KpiCard";
import { transportStats, fleet, fleetStatusLabels } from "../../../data/dashboardData";

const statusStyles = {
  transit: "bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300",
  idle: "bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300",
  maintenance: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
};

export default function TransportPage() {
  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Transport</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          État de la flotte en direct et performance des tournées.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {transportStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Flotte en temps réel</h2>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                <th className="pb-2 font-medium">Véhicule</th>
                <th className="pb-2 font-medium">Chauffeur</th>
                <th className="pb-2 font-medium">Itinéraire</th>
                <th className="pb-2 font-medium text-right">ETA</th>
                <th className="pb-2 font-medium text-right">Statut</th>
              </tr>
            </thead>
            <tbody>
              {fleet.map((v) => (
                <tr
                  key={v.vehicle}
                  className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
                >
                  <td className="py-2.5 text-slate-700 dark:text-slate-200 font-medium whitespace-nowrap">{v.vehicle}</td>
                  <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{v.driver}</td>
                  <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{v.route}</td>
                  <td className="py-2.5 text-right text-slate-500 dark:text-slate-400 whitespace-nowrap">{v.eta}</td>
                  <td className="py-2.5 text-right">
                    <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${statusStyles[v.status]}`}>
                      {fleetStatusLabels[v.status]}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
