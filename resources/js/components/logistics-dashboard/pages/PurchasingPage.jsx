import KpiCard from "../KpiCard";
import { purchasingStats, purchaseOrders, purchaseOrderStatusLabels } from "../../../data/dashboardData";

const statusStyles = {
  pending: "bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300",
  approved: "bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300",
  shipped: "bg-blue-800/15 text-blue-800 dark:bg-blue-400/15 dark:text-blue-400",
  received: "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300",
};

export default function PurchasingPage() {
  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">Achats</h1>
        <p className="text-sm text-slate-500 dark:text-slate-400">
          Commandes d'achat et dépenses auprès de vos fournisseurs.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {purchasingStats.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white mb-4">Bons de commande</h2>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
                <th className="pb-2 font-medium">N° commande</th>
                <th className="pb-2 font-medium">Fournisseur</th>
                <th className="pb-2 font-medium text-right">Montant</th>
                <th className="pb-2 font-medium text-right">Statut</th>
                <th className="pb-2 font-medium text-right">Date</th>
              </tr>
            </thead>
            <tbody>
              {purchaseOrders.map((po) => (
                <tr
                  key={po.po}
                  className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
                >
                  <td className="py-2.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">{po.po}</td>
                  <td className="py-2.5 text-slate-500 dark:text-slate-400 whitespace-nowrap">{po.supplier}</td>
                  <td className="py-2.5 text-right font-medium text-slate-900 dark:text-white whitespace-nowrap">
                    {po.amount}
                  </td>
                  <td className="py-2.5 text-right">
                    <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${statusStyles[po.status]}`}>
                      {purchaseOrderStatusLabels[po.status]}
                    </span>
                  </td>
                  <td className="py-2.5 text-right text-slate-400 dark:text-slate-500 whitespace-nowrap">{po.date}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
