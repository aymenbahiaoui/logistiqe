import { suppliers } from "../../data/dashboardData";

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

export default function SupplierTable() {
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-center justify-between mb-4">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Performance des fournisseurs</h2>
        <a href="#" className="text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors">
          Voir tout →
        </a>
      </div>

      <table className="w-full text-sm">
        <thead>
          <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
            <th className="pb-2 font-medium" title="Fournisseur">Fournisseur</th>
            <th className="pb-2 font-medium text-right" title="Livraison à temps">Livraison</th>
            <th className="pb-2 font-medium text-right" title="Qualité">Qualité</th>
            <th className="pb-2 font-medium text-right" title="Score global">Score</th>
          </tr>
        </thead>
        <tbody>
          {suppliers.map((s) => (
            <tr
              key={s.name}
              className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
            >
              <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{s.name}</td>
              <td className={`py-2.5 text-right font-medium ${levelClass[s.level]}`}>{s.onTime}%</td>
              <td className={`py-2.5 text-right font-medium ${levelClass[s.level]}`}>{s.quality}%</td>
              <td className="py-2.5 text-right">
                <span className={`inline-flex items-center gap-1.5 font-semibold ${levelClass[s.level]}`}>
                  <span className={`h-1.5 w-1.5 rounded-full ${dotClass[s.level]}`} />
                  {s.score}%
                </span>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
