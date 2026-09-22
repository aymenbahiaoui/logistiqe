import { useState } from "react";
import { motion } from "framer-motion";
import { Search, Eye, PauseCircle, PlayCircle } from "lucide-react";
import { useLanguage } from "../../i18n/LanguageContext";

export default function CompaniesPage({ companies, onToggleStatus, onManageCompany }) {
  const { t } = useLanguage();
  const s = t.dashboard.supervisor;
  const [query, setQuery] = useState("");
  const [filter, setFilter] = useState("all");

  const filtered = companies.filter((c) => {
    const matchesQuery = c.name.toLowerCase().includes(query.toLowerCase());
    const matchesFilter = filter === "all" || c.status === filter;
    return matchesQuery && matchesFilter;
  });

  return (
    <motion.div initial={{ opacity: 0, y: 12 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <h1 className="text-2xl font-bold text-slate-900 dark:text-white">{s.companiesTitle}</h1>
      <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">{s.companiesSubtitle}</p>

      <div className="mt-6 flex flex-col sm:flex-row sm:items-center gap-3">
        <div className="relative flex-1 max-w-sm">
          <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
          <input
            type="text"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder={s.searchCompaniesPlaceholder}
            className="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:border-brand-400 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-brand-400/60 transition-colors"
          />
        </div>
        <div className="flex rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/5 p-1 text-xs font-medium w-fit">
          {["all", "active", "suspended"].map((f) => (
            <button
              key={f}
              onClick={() => setFilter(f)}
              className={`rounded-lg px-3 py-1.5 transition-colors ${
                filter === f
                  ? "bg-brand-600 text-white"
                  : "text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
              }`}
            >
              {s.filters[f]}
            </button>
          ))}
        </div>
      </div>

      <div className="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-xs uppercase tracking-wider text-slate-400 dark:text-slate-500">
                {s.companiesCols.map((c) => (
                  <th key={c} className="px-6 py-3 font-medium">
                    {c}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {filtered.map((c) => (
                <tr key={c.name} className="border-t border-slate-100 dark:border-white/5">
                  <td className="px-6 py-3.5 text-slate-700 dark:text-slate-200 font-medium">{c.name}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{c.plan}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{c.users}</td>
                  <td className="px-6 py-3.5 text-slate-500 dark:text-slate-400">{c.mrr}</td>
                  <td className="px-6 py-3.5">
                    <span
                      className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ${
                        c.status === "active"
                          ? "bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                          : "bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300"
                      }`}
                    >
                      <span
                        className={`h-1.5 w-1.5 rounded-full ${
                          c.status === "active" ? "bg-emerald-500 dark:bg-emerald-400" : "bg-red-500 dark:bg-red-400"
                        }`}
                      />
                      {s.statusOptions[c.status]}
                    </span>
                  </td>
                  <td className="px-6 py-3.5">
                    <div className="flex items-center gap-3">
                      <button
                        onClick={() => onManageCompany(c.name)}
                        className="flex items-center gap-1 text-xs font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300 transition-colors"
                      >
                        <Eye className="h-3.5 w-3.5" />
                        {s.viewAction}
                      </button>
                      <button
                        onClick={() => onToggleStatus(c.name)}
                        className="flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors"
                      >
                        {c.status === "active" ? (
                          <>
                            <PauseCircle className="h-3.5 w-3.5" />
                            {s.suspendAction}
                          </>
                        ) : (
                          <>
                            <PlayCircle className="h-3.5 w-3.5" />
                            {s.activateAction}
                          </>
                        )}
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
              {filtered.length === 0 && (
                <tr>
                  <td colSpan={6} className="px-6 py-10 text-center text-slate-400 dark:text-slate-500">
                    —
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </motion.div>
  );
}
