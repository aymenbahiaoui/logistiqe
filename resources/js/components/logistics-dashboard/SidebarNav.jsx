import {
  LayoutDashboard,
  Sparkles,
  Bot,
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
  Menu,
} from "lucide-react";
import { useLayoutEffect, useRef, useState } from "react";
import { Link, usePage } from "@inertiajs/react";
import { useTheme } from "../../theme/ThemeContext";
import { useT } from "../../i18n/LanguageContext";
import { sidebarNav } from "../../data/dashboardData";

const icons = {
  LayoutDashboard,
  Sparkles,
  Bot,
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
  { key: "overview", keys: ["dashboard", "forecast", "agentDemo", "objectifs", "roi", "analytics"] },
  { key: "inventory", keys: ["stock", "dlc", "warehouses", "purchasing"] },
  { key: "operations", keys: ["suppliers", "transport", "deliveries"] },
  { key: "system", keys: ["reports", "settings"] },
];

// Nav item labels are keyed by `sidebarNav[].key`; dashboardData's French
// `label` stays as the fallback.
const dict = {
  fr: {
    sections: { overview: "Aperçu", inventory: "Inventaire", operations: "Opérations", system: "Système" },
    items: {},
    collapse: "Replier le menu",
    expand: "Déplier le menu",
    theme: "Changer de thème",
    themeLight: "Passer en mode clair",
    themeDark: "Passer en mode sombre",
    light: "Clair",
    dark: "Sombre",
    shortSettings: "Réglages",
    status: "Système opérationnel",
    lastSync: "Dernière synchronisation : 14:28",
  },
  en: {
    sections: { overview: "Overview", inventory: "Inventory", operations: "Operations", system: "System" },
    items: {
      dashboard: "Dashboard",
      forecast: "AI Forecasts",
      agentDemo: "AI agent demo",
      objectifs: "Targets",
      roi: "Return on investment",
      stock: "Stock",
      dlc: "Expiry tracking",
      warehouses: "Warehouses",
      purchasing: "Purchasing",
      suppliers: "Suppliers",
      transport: "Transport",
      deliveries: "Deliveries",
      analytics: "Analytics",
      reports: "Reports",
      settings: "Settings",
    },
    collapse: "Collapse menu",
    expand: "Expand menu",
    theme: "Toggle theme",
    themeLight: "Switch to light mode",
    themeDark: "Switch to dark mode",
    light: "Light",
    dark: "Dark",
    shortSettings: "Settings",
    status: "All systems operational",
    lastSync: "Last sync: 14:28",
  },
  ar: {
    sections: { overview: "نظرة عامة", inventory: "المخزون", operations: "العمليات", system: "النظام" },
    items: {
      dashboard: "لوحة التحكم",
      forecast: "توقعات الذكاء الاصطناعي",
      agentDemo: "تجربة وكيل الذكاء الاصطناعي",
      objectifs: "الأهداف",
      roi: "العائد على الاستثمار",
      stock: "المخزون",
      dlc: "تتبع تاريخ الصلاحية",
      warehouses: "المستودعات",
      purchasing: "المشتريات",
      suppliers: "الموردون",
      transport: "النقل",
      deliveries: "التسليمات",
      analytics: "التحليلات",
      reports: "التقارير",
      settings: "الإعدادات",
    },
    collapse: "طي القائمة",
    expand: "توسيع القائمة",
    theme: "تغيير المظهر",
    themeLight: "التبديل إلى المظهر الفاتح",
    themeDark: "التبديل إلى المظهر الداكن",
    light: "فاتح",
    dark: "داكن",
    shortSettings: "الإعدادات",
    status: "النظام يعمل",
    lastSync: "آخر مزامنة: 14:28",
  },
};

/**
 * Every nav key's real Inertia route name, per routes/web.php. Used both to
 * build each item's `href` (via Ziggy's global `route()` helper — same
 * convention as Login.jsx/Register.jsx) and to derive its relative path for
 * active-state comparison against `usePage().url`.
 */
const routeNames = {
  dashboard: "dashboard",
  forecast: "forecast",
  agentDemo: "agent-demo",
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

// Every page mounts its own SidebarNav, so the collapsed state lives in
// localStorage to survive navigation. Collapsing only applies at `lg:` and
// up — the mobile drawer (rendered below `lg`) always shows full labels.
const COLLAPSED_STORAGE_KEY = "sidebar-collapsed";
// Same reason for the nav's scroll position: restored on mount so the menu
// stays where the user left it instead of jumping back to the top.
const SCROLL_STORAGE_KEY = "sidebar-scroll";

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
export default function SidebarNav({ className = "" }) {
  const { theme, toggle } = useTheme();
  const t = useT(dict);
  // Same convention as TopBar.jsx: the label names the mode the click
  // switches TO, so it follows the theme like the Sun/Moon icon does.
  const themeLabel = theme === "dark" ? t.themeLight : t.themeDark;
  const { url, props } = usePage();
  const currentPath = url.split("?")[0].split("#")[0];
  // Feature gate for the "Suivi DLC" nav entry — see
  // App\Http\Middleware\HandleInertiaRequests::share(). Invisible (not
  // merely disabled) for a company with zero perishable products; the
  // route itself still exists server-side for direct navigation/tests (see
  // App\Http\Controllers\DlcController).
  const aDesProduitsPerissables = Boolean(props.auth?.company?.aDesProduitsPerissables);
  const [collapsed, setCollapsed] = useState(
    () => typeof window !== "undefined" && window.localStorage.getItem(COLLAPSED_STORAGE_KEY) === "1"
  );

  const navRef = useRef(null);

  useLayoutEffect(() => {
    const saved = Number(window.sessionStorage.getItem(SCROLL_STORAGE_KEY));
    if (navRef.current && saved) navRef.current.scrollTop = saved;
  }, []);

  const saveScroll = (e) => {
    window.sessionStorage.setItem(SCROLL_STORAGE_KEY, String(e.currentTarget.scrollTop));
  };

  const toggleCollapsed = () => {
    setCollapsed((c) => {
      window.localStorage.setItem(COLLAPSED_STORAGE_KEY, c ? "0" : "1");
      return !c;
    });
  };

  const isItemActive = (key) => {
    const routeName = routeNames[key];
    if (!routeName) return false;

    return currentPath === route(routeName, undefined, false);
  };

  return (
    <aside
      className={`flex w-[200px] shrink-0 flex-col border-e border-slate-200 bg-white transition-[width] duration-200 dark:border-white/10 dark:bg-navy-900/60 ${
        collapsed ? "lg:w-16" : ""
      } ${className}`}
    >
      <div
        className={`hidden lg:flex border-b border-slate-100 dark:border-white/10 p-3 ${
          collapsed ? "justify-center" : ""
        }`}
      >
        <button
          onClick={toggleCollapsed}
          aria-label={collapsed ? t.expand : t.collapse}
          aria-expanded={!collapsed}
          title={collapsed ? t.expand : t.collapse}
          className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors"
        >
          <Menu className="h-4 w-4" />
        </button>
      </div>

      <nav
        ref={navRef}
        onScroll={saveScroll}
        className={`flex-1 overflow-y-auto overflow-x-hidden p-3 space-y-4 ${
          collapsed ? "lg:space-y-3 lg:[scrollbar-width:none] lg:[&::-webkit-scrollbar]:hidden" : ""
        }`}
      >
        {sections.map((section, index) => (
          <div key={section.key}>
            {collapsed && index > 0 && (
              <div className="hidden lg:block mx-auto mb-3 h-px w-6 bg-slate-200 dark:bg-white/10" />
            )}
            <p
              className={`px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 ${
                collapsed ? "lg:hidden" : ""
              }`}
            >
              {t.sections[section.key]}
            </p>
            <div className="space-y-0.5">
              {section.keys.map((key) => {
                if (key === "dlc" && !aDesProduitsPerissables) return null;
                const item = sidebarNav.find((n) => n.key === key);
                if (!item) return null;
                const Icon = icons[item.icon];
                const isActive = isItemActive(item.key);
                const label = t.items[item.key] ?? item.label;
                return (
                  <Link
                    key={item.key}
                    href={route(routeNames[item.key])}
                    aria-current={isActive ? "page" : undefined}
                    title={collapsed ? label : undefined}
                    className={`group relative flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-brand-500/40 ${
                      collapsed ? "lg:mx-auto lg:h-10 lg:w-10 lg:justify-center lg:p-0" : ""
                    } ${
                      isActive
                        ? "bg-brand-600/10 text-brand-700 dark:bg-brand-600/15 dark:text-white"
                        : "text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white"
                    }`}
                  >
                    {isActive && (
                      <span
                        className={`absolute start-0 top-1/2 h-4/5 w-[3px] -translate-y-1/2 rounded-e-full bg-brand-600 ${
                          collapsed ? "lg:hidden" : ""
                        }`}
                      />
                    )}
                    <Icon
                      className={`shrink-0 transition-colors ${collapsed ? "h-4 w-4 lg:h-[18px] lg:w-[18px]" : "h-4 w-4"} ${
                        isActive
                          ? "text-brand-600 dark:text-brand-400"
                          : "text-slate-400 group-hover:text-slate-600 dark:text-slate-500 dark:group-hover:text-slate-300"
                      }`}
                    />
                    <span className={`truncate ${collapsed ? "lg:hidden" : ""}`}>{label}</span>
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
            title={themeLabel}
            aria-label={themeLabel}
            className="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5 transition-colors"
          >
            {theme === "dark" ? <SunIcon className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
            {theme === "dark" ? t.light : t.dark}
          </button>
          <Link
            href={route(routeNames.settings)}
            aria-current={isItemActive("settings") ? "page" : undefined}
            className="flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5 transition-colors"
          >
            <Settings className="h-4 w-4" />
            {t.shortSettings}
          </Link>
        </div>

        <div
          title={collapsed ? t.status : undefined}
          className={`rounded-lg bg-slate-50 dark:bg-white/5 px-3 py-2.5 ${collapsed ? "lg:px-0" : ""}`}
        >
          <div
            className={`flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-300 ${
              collapsed ? "lg:justify-center" : ""
            }`}
          >
            <span className="relative flex h-2 w-2 shrink-0">
              <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75 motion-reduce:animate-none" />
              <span className="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
            </span>
            <span className={collapsed ? "lg:hidden" : ""}>{t.status}</span>
          </div>
          <p className={`mt-1 text-[11px] text-slate-400 dark:text-slate-500 ${collapsed ? "lg:hidden" : ""}`}>
            {t.lastSync}
          </p>
        </div>
      </div>
    </aside>
  );
}
