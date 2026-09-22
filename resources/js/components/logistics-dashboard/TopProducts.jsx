import { TrendingUp } from "lucide-react";
import { topProducts } from "../../data/dashboardData";

export default function TopProducts() {
  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
      <div className="flex items-center justify-between mb-4">
        <h2 className="text-sm font-semibold text-slate-900 dark:text-white">Top produits (ventes)</h2>
        <a href="#" className="text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors">
          Voir tout →
        </a>
      </div>

      <table className="w-full text-sm">
        <thead>
          <tr className="text-left text-[11px] uppercase tracking-wider text-slate-400 dark:text-slate-500 whitespace-nowrap">
            <th className="pb-2 font-medium w-5">#</th>
            <th className="pb-2 font-medium">Produit</th>
            <th className="pb-2 font-medium text-right pl-3">Ventes</th>
            <th className="pb-2 font-medium text-right pl-3">Évol.</th>
          </tr>
        </thead>
        <tbody>
          {topProducts.map((p) => (
            <tr
              key={p.sku}
              className="border-t border-slate-100 dark:border-white/5 hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors duration-100"
            >
              <td className="py-2.5 text-slate-400 dark:text-slate-500">{p.rank}</td>
              <td className="py-2.5 max-w-0">
                <div className="flex items-center gap-2">
                  <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-brand-600/15 text-[10px] font-bold text-brand-600 dark:text-brand-400">
                    {p.sku.slice(0, 2)}
                  </span>
                  <span className="text-slate-700 dark:text-slate-200 truncate">
                    {p.sku} – {p.name}
                  </span>
                </div>
              </td>
              <td className="py-2.5 pl-3 text-right font-medium text-slate-900 dark:text-white whitespace-nowrap">
                {p.sales.toLocaleString("fr-FR")}
              </td>
              <td className="py-2.5 pl-3 text-right">
                <span className="inline-flex items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                  <TrendingUp className="h-3.5 w-3.5" />
                  {p.change}
                </span>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
