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
  PanelLeftClose,
  PanelLeftOpen,
} from "lucide-react";
import { useLayoutEffect, useRef, useState } from "react";
import { Link, usePage } from "@inertiajs/react";
import { useTheme } from "../../theme/ThemeContext";
import { cx } from "../ui/cx";
import { StatusDot } from "../ui/Chip";
import { Brand, UserMenu } from "./TopBar";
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
  // A saved choice always wins. With none saved, the sidebar starts as the
  // icon rail below 1440px (redesign brief §6) and expanded above.
  const [collapsed, setCollapsed] = useState(() => {
    if (typeof window === "undefined") return false;
    const saved = window.localStorage.getItem(COLLAPSED_STORAGE_KEY);
    if (saved === "1" || saved === "0") return saved === "1";
    return window.matchMedia?.("(max-width: 1439px)").matches ?? false;
  });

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

  const company = props.auth?.company;

  return (
    <aside
      data-sidebar=""
      className={cx(
        "flex w-62 shrink-0 flex-col border-e border-line bg-surface transition-[width] duration-200 ease-out",
        collapsed && "lg:w-14",
        className
      )}
    >
      <div className={cx("hidden h-13 shrink-0 items-center gap-2 border-b border-line-subtle px-3 lg:flex", collapsed && "lg:justify-center lg:px-0")}>
        {!collapsed && <Brand className="min-w-0 flex-1" />}
        <button
          data-sidebar-toggle=""
          onClick={toggleCollapsed}
          aria-label={collapsed ? t.expand : t.collapse}
          aria-expanded={!collapsed}
          title={collapsed ? t.expand : t.collapse}
          className="flex h-8 w-8 shrink-0 items-center justify-center rounded-sm text-fg-muted transition-colors duration-150 hover:bg-hover hover:text-fg"
        >
          {collapsed ? <PanelLeftOpen className="h-4 w-4 rtl:-scale-x-100" /> : <PanelLeftClose className="h-4 w-4 rtl:-scale-x-100" />}
        </button>
      </div>

      {company && (
        <div className={cx("shrink-0 border-b border-line-subtle px-4 py-3", collapsed && "lg:hidden")}>
          <p className="truncate text-body font-medium text-fg">{company.name}</p>
          {company.planLabel && <p className="truncate text-meta text-fg-muted">{company.planLabel}</p>}
        </div>
      )}

      <nav
        ref={navRef}
        onScroll={saveScroll}
        className={cx(
          "flex-1 space-y-5 overflow-y-auto overflow-x-hidden px-2 py-3",
          collapsed && "lg:space-y-3 lg:[scrollbar-width:none] lg:[&::-webkit-scrollbar]:hidden"
        )}
      >
        {sections.map((section, index) => (
          <div key={section.key}>
            {collapsed && index > 0 && <div className="mx-auto mb-3 hidden h-px w-6 bg-line lg:block" />}
            <p className={cx("label-caps mb-1 px-2 text-fg-muted", collapsed && "lg:hidden")}>{t.sections[section.key]}</p>
            <div className="space-y-px">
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
                    className={cx(
                      "group flex h-8 w-full items-center gap-2 rounded-sm border-s-2 px-2 text-body transition-colors duration-150",
                      collapsed && "lg:mx-auto lg:h-9 lg:w-9 lg:justify-center lg:border-s-0 lg:px-0",
                      isActive
                        ? "border-accent bg-accent-subtle font-medium text-fg"
                        : "border-transparent text-fg-secondary hover:bg-hover hover:text-fg"
                    )}
                  >
                    <Icon
                      aria-hidden="true"
                      className={cx(
                        "h-5 w-5 shrink-0 transition-colors duration-150",
                        isActive ? "text-accent-text" : "text-fg-muted group-hover:text-fg-secondary"
                      )}
                    />
                    <span className={cx("truncate", collapsed && "lg:hidden")}>{label}</span>
                  </Link>
                );
              })}
            </div>
          </div>
        ))}
      </nav>

      <div className="shrink-0 space-y-2 border-t border-line-subtle p-2">
        <div className="grid grid-cols-2 gap-2 sm:hidden">
          <button
            onClick={toggle}
            title={themeLabel}
            aria-label={themeLabel}
            className="flex h-9 items-center justify-center gap-2 rounded-sm border border-line text-body text-fg-secondary transition-colors duration-150 hover:bg-hover hover:text-fg"
          >
            {theme === "dark" ? <SunIcon className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
            {theme === "dark" ? t.light : t.dark}
          </button>
          <Link
            href={route(routeNames.settings)}
            aria-current={isItemActive("settings") ? "page" : undefined}
            className="flex h-9 items-center justify-center gap-2 rounded-sm border border-line text-body text-fg-secondary transition-colors duration-150 hover:bg-hover hover:text-fg"
          >
            <Settings className="h-4 w-4" />
            {t.shortSettings}
          </Link>
        </div>

        <div title={collapsed ? t.status : undefined} className={cx("px-2 py-1", collapsed && "lg:flex lg:justify-center lg:px-0")}>
          <div className="flex items-center gap-2 text-meta text-fg-secondary">
            <StatusDot tone="success" />
            <span className={cx(collapsed && "lg:hidden")}>{t.status}</span>
          </div>
          <p className={cx("ps-4 text-label text-fg-muted", collapsed && "lg:hidden")}>{t.lastSync}</p>
        </div>

        <UserMenu collapsed={collapsed} />
      </div>
    </aside>
  );
}
