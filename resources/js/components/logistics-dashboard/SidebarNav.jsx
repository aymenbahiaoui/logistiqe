import {
  LayoutDashboard,
  Sparkles,
  ClipboardList,
  Package,
  Warehouse,
  ShoppingCart,
  Users,
  Truck,
  PackageCheck,
  BarChart3,
  FileText,
  Settings,
  CalendarClock,
  TrendingUp,
  Sun as SunIcon,
  Moon,
} from "lucide-react";
import { Link, usePage } from "@inertiajs/react";
import { useTheme } from "../../theme/ThemeContext";
import { sidebarNav } from "../../data/dashboardData";

const icons = {
  LayoutDashboard,
  Sparkles,
  ClipboardList,
  Package,
  Warehouse,
  ShoppingCart,
  Users,
  Truck,
  PackageCheck,
  BarChart3,
  FileText,
  Settings,
  CalendarClock,
  TrendingUp,
};

// "dlc" sits in "Inventaire" alongside Stocks/Entrepôts/Achats: it's a
// deeper, rotation-aware analysis of the exact same expiring-stock concern
// the Stocks page already touches on (its DlcProche status), so it belongs
// in the same functional group rather than a new section. It is filtered
// out of this list entirely (see the render loop below) unless the current
// company has at least one perishable product.
const sections = [
  { label: "Aperçu", keys: ["dashboard", "forecast", "objectifs", "roi", "analytics"] },
  { label: "Inventaire", keys: ["stock", "dlc", "warehouses", "purchasing"] },
  { label: "Opérations", keys: ["suppliers", "transport", "deliveries"] },
  { label: "Système", keys: ["reports", "settings"] },
];

/**
 * Every nav key's real Inertia route name, per routes/web.php. Used both to
 * build each item's `href` (via Ziggy's global `route()` helper — same
 * convention as Login.jsx/Register.jsx) and to derive its relative path for
 * active-state comparison against `usePage().url`.
 */
const routeNames = {
  dashboard: "dashboard",
  forecast: "forecast",
  objectifs: "objectifs.index",
  roi: "roi.index",
  analytics: "analyses.index",
  stock: "stock.index",
  dlc: "dlc.index",
  warehouses: "zones-stockage.index",
  purchasing: "achats.index",
  suppliers: "fournisseurs.index",
  transport: "vehicules.index",
  deliveries: "livraisons.index",
  reports: "rapports.index",
  settings: "parametres.index",
};

/**
 * SidebarNav now performs REAL routed Inertia navigation instead of the
 * client-side tab-switching it used to do (`active`/`onSelect` props,
 * previously driving a local `activeNav` useState on whichever page embedded
 * it — see resources/js/Pages/LogisticsDashboard.jsx's git history). Each of
 * the 11 items is a genuine `<Link href="...">` to its own URL; the
 * highlighted item is derived purely from the current URL
 * (`usePage().url`), never from any prop passed in by the embedding page —
 * so every page that renders this component can drop its `active`/`onSelect`
 * props entirely. 12 items as of Prompt 20 (added "objectifs" — see
 * routes/web.php's trailing comment).
 */
export default function SidebarNav({ className = "", onSwitchToSupervisor }) {
  const { theme, toggle } = useTheme();
  const { url, props } = usePage();
  const currentPath = url.split("?")[0].split("#")[0];
  // Feature gate for the "Suivi DLC" nav entry — see
  // App\Http\Middleware\HandleInertiaRequests::share(). Invisible (not
  // merely disabled) for a company with zero perishable products; the
  // route itself still exists server-side for direct navigation/tests (see
  // App\Http\Controllers\DlcController).
  const aDesProduitsPerissables = Boolean(props.auth?.company?.aDesProduitsPerissables);

  const isItemActive = (key) => {
    const routeName = routeNames[key];
    if (!routeName) return false;

    return currentPath === route(routeName, undefined, false);
  };

  return (
    <aside
      className={`flex w-[200px] shrink-0 flex-col border-r border-slate-200 bg-white dark:border-white/10 dark:bg-navy-900/60 ${className}`}
    >
      <nav className="flex-1 overflow-y-auto p-3 space-y-4">
        {sections.map((section) => (
          <div key={section.label}>
            <p className="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
              {section.label}
            </p>
            <div className="space-y-0.5">
              {section.keys.map((key) => {
                if (key === "dlc" && !aDesProduitsPerissables) return null;
                const item = sidebarNav.find((n) => n.key === key);
                if (!item) return null;
                const Icon = icons[item.icon];
                const isActive = isItemActive(item.key);
                return (
                  <Link
                    key={item.key}
                    href={route(routeNames[item.key])}
                    aria-current={isActive ? "page" : undefined}
                    className={`group relative flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-brand-500/40 ${
                      isActive
                        ? "bg-brand-600/10 text-brand-700 dark:bg-brand-600/15 dark:text-white"
                        : "text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white"
                    }`}
                  >
                    {isActive && (
                      <span className="absolute left-0 top-1/2 h-4/5 w-[3px] -translate-y-1/2 rounded-r-full bg-brand-600" />
                    )}
                    <Icon
                      className={`h-4 w-4 shrink-0 transition-colors ${
                        isActive
                          ? "text-brand-600 dark:text-brand-400"
                          : "text-slate-400 group-hover:text-slate-600 dark:text-slate-500 dark:group-hover:text-slate-300"
                      }`}
                    />
                    <span className="truncate">{item.label}</span>
                  </Link>
                );
              })}
            </div>
          </div>
        ))}
      </nav>

      <div className="border-t border-slate-100 dark:border-white/10 p-3 space-y-3">
        <div className="grid grid-cols-2 gap-2 sm:hidden">
          <button
            onClick={toggle}
            aria-label="Changer de thème"
            className="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5 transition-colors"
          >
            {theme === "dark" ? <SunIcon className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
            {theme === "dark" ? "Clair" : "Sombre"}
          </button>
          <Link
            href={route(routeNames.settings)}
            aria-current={isItemActive("settings") ? "page" : undefined}
            className="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5 transition-colors"
          >
            <Settings className="h-4 w-4" />
            Réglages
          </Link>
        </div>

        <div className="rounded-lg bg-slate-50 dark:bg-white/5 px-3 py-2.5">
          <div className="flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-300">
            <span className="relative flex h-2 w-2 shrink-0">
              <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75 motion-reduce:animate-none" />
              <span className="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
            </span>
            Système opérationnel
          </div>
          <p className="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
            Dernière synchronisation : 14:28
          </p>
        </div>

        {onSwitchToSupervisor && (
          <button
            onClick={onSwitchToSupervisor}
            className="px-1 text-[11px] font-medium text-slate-400 hover:text-brand-600 dark:text-slate-500 dark:hover:text-brand-400 transition-colors"
          >
            Mode superviseur global →
          </button>
        )}
      </div>
    </aside>
  );
}
