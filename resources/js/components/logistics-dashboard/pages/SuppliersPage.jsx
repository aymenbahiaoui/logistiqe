import KpiCard from "../KpiCard";
import { supplierStats, suppliersDirectory } from "../../../data/dashboardData";

const levelClass = {
  good: "text-emerald-600 dark:text-emerald-400",
  warning: "text-amber-600 dark:text-amber-400",
  critical: "text-red-600 dark:text-red-400",
};

const dotClass = {
  good: "bg-emerald-500",
  warning: "bg-amber-500",
  critical: "bg-red-500",
};

export default function SuppliersPage() {
  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Fournisseurs</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Performance et fiabilité de votre réseau de fournisseurs.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {supplierStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Annuaire des fournisseurs</h2>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                <th className="pb-2 font-medium">Fournisseur</th>
                <th className="pb-2 font-medium">Catégorie</th>
                <th className="pb-2 font-medium text-right">Livraison</th>
                <th className="pb-2 font-medium text-right">Qualité</th>
                <th className="pb-2 font-medium text-right">Score</th>
              </tr>
            </thead>
            <tbody>
              {suppliersDirectory.map((s) => (
                <tr
                  key={s.name}
                  className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
                >
                  <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{s.name}</td>
                  <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{s.category}</td>
                  <td className={`py-2.5 text-right font-medium whitespace-nowrap ${levelClass[s.level]}`}>{s.onTime}%</td>
                  <td className={`py-2.5 text-right font-medium whitespace-nowrap ${levelClass[s.level]}`}>{s.quality}%</td>
                  <td className="py-2.5 text-right">
                    <span className={`inline-flex items-center gap-1.5 font-semibold whitespace-nowrap ${levelClass[s.level]}`}>
                      <span className={`h-1.5 w-1.5 rounded-full ${dotClass[s.level]}`} />
                      {s.score}%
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
