import KpiCard from "../KpiCard";
import { stockStats, stockItems, stockStatusLabels } from "../../../data/dashboardData";

const statusStyles = {
  ok: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
  low: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  critical: "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300",
};

export default function StockPage() {
  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Stocks</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Niveaux et santé des stocks dans tous les entrepôts.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {stockStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Inventaire détaillé</h2>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                <th className="pb-2 font-medium">SKU</th>
                <th className="pb-2 font-medium">Produit</th>
                <th className="pb-2 font-medium">Entrepôt</th>
                <th className="pb-2 font-medium text-right">Stock</th>
                <th className="pb-2 font-medium text-right">Statut</th>
              </tr>
            </thead>
            <tbody>
              {stockItems.map((item) => (
                <tr
                  key={item.sku}
                  className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
                >
                  <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{item.sku}</td>
                  <td className="py-2.5 text-slate-700 dark:text-slate-200">{item.product}</td>
                  <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{item.warehouse}</td>
                  <td className="py-2.5 text-right font-medium text-slate-900 dark:text-white whitespace-nowrap">
                    {item.stock.toLocaleString("fr-FR")}
                  </td>
                  <td className="py-2.5 text-right">
                    <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${statusStyles[item.status]}`}>
                      {stockStatusLabels[item.status]}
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
