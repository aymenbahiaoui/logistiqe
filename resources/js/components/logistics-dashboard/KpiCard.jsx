import {
  Boxes,
  ClipboardList,
  Truck,
  AlertTriangle,
  Euro,
  RefreshCcw,
  Warehouse,
  Users,
  ShoppingCart,
  Clock3,
  PackageCheck,
  FileClock,
  ArrowUp,
  ArrowDown,
} from "lucide-react";

const icons = {
  Boxes,
  ClipboardList,
  Truck,
  AlertTriangle,
  Euro,
  RefreshCcw,
  Warehouse,
  Users,
  ShoppingCart,
  Clock3,
  PackageCheck,
  FileClock,
};

const colorMap = {
  blue: {
    icon: "bg-blue-800/15 text-blue-800 dark:text-blue-400",
    top: "bg-blue-800",
    halo: "bg-blue-800/20",
  },
  violet: {
    icon: "bg-blue-800/15 text-blue-800 dark:text-blue-400",
    top: "bg-blue-800",
    halo: "bg-blue-800/20",
  },
  cyan: {
    icon: "bg-blue-800/15 text-blue-800 dark:text-blue-400",
    top: "bg-blue-800",
    halo: "bg-blue-800/20",
  },
  amber: {
    icon: "bg-blue-800/15 text-blue-800 dark:text-blue-400",
    top: "bg-blue-800",
    halo: "bg-blue-800/20",
  },
  emerald: {
    icon: "bg-blue-800/15 text-blue-800 dark:text-blue-400",
    top: "bg-blue-800",
    halo: "bg-blue-800/20",
  },
};

export default function KpiCard({ kpi }) {
  const Icon = icons[kpi.icon];
  const c = colorMap[kpi.color];

  return (
    <div
      className={`relative overflow-hidden rounded-2xl border p-4 ${
        kpi.highlight
          ? "border-amber-500/25 bg-amber-500/[0.06]"
          : "border-slate-200 bg-white dark:border-white/10 dark:bg-white/[0.03]"
      }`}
    >
      <span className={`absolute inset-x-0 top-0 h-[3px] ${c.top}`} />
      <span className={`pointer-events-none absolute -top-6 -left-6 h-24 w-24 rounded-full blur-2xl ${c.halo}`} />

      <div className="relative flex items-start justify-between">
        <div className={`flex h-10 w-10 items-center justify-center rounded-xl ${c.icon}`}>
          <Icon className="h-5 w-5" />
        </div>
        <span
          className={`flex items-center gap-1 text-xs font-semibold ${
            kpi.changeGood ? "text-emerald-600 dark:text-emerald-400" : "text-red-600 dark:text-red-400"
          }`}
        >
          {kpi.changeDirection === "up" ? (
            <ArrowUp className="h-3.5 w-3.5" />
          ) : (
            <ArrowDown className="h-3.5 w-3.5" />
          )}
          {kpi.change}
        </span>
      </div>

      <p className="relative mt-3 text-2xl font-bold text-slate-900 dark:text-white">{kpi.value}</p>
      <p className="relative text-sm text-slate-500 dark:text-slate-400">{kpi.label}</p>
      <p className="relative mt-1 text-[11px] text-slate-400 dark:text-slate-500">{kpi.note}</p>
    </div>
  );
}
