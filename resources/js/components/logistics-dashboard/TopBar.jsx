import { useEffect, useRef } from "react";
import { Link, router, usePage } from "@inertiajs/react";
import { Search, Bell, Settings, ChevronsUpDown, LogOut, Menu as MenuIcon, Sun as SunIcon, Moon } from "lucide-react";
import Logo from "../Logo";
import LanguageSwitcher from "../LanguageSwitcher";
import Menu, { MenuItem } from "../ui/Menu";
import { cx } from "../ui/cx";
import { useTheme } from "../../theme/ThemeContext";
import { useLanguage, useT } from "../../i18n/LanguageContext";
import { currentUser } from "../../data/dashboardData";

const dict = {
  fr: {
    openMenu: "Ouvrir le menu",
    search: "Rechercher un produit, commande, fournisseur, entrepôt…",
    theme: "Changer de thème",
    themeLight: "Passer en mode clair",
    themeDark: "Passer en mode sombre",
    notifications: "Notifications",
    messages: "Messages",
    settings: "Réglages",
    logout: "Déconnexion",
    role: "Administrateur",
    city: "Casablanca",
  },
  en: {
    openMenu: "Open menu",
    search: "Search a product, order, supplier, warehouse…",
    theme: "Toggle theme",
    themeLight: "Switch to light mode",
    themeDark: "Switch to dark mode",
    notifications: "Notifications",
    messages: "Messages",
    settings: "Settings",
    logout: "Log out",
    role: "Administrator",
    city: "Casablanca",
  },
  ar: {
    openMenu: "فتح القائمة",
    search: "ابحث عن منتج، طلب، مورد، مستودع…",
    theme: "تغيير المظهر",
    themeLight: "التبديل إلى المظهر الفاتح",
    themeDark: "التبديل إلى المظهر الداكن",
    notifications: "الإشعارات",
    messages: "الرسائل",
    settings: "الإعدادات",
    logout: "تسجيل الخروج",
    role: "مدير النظام",
    city: "الدار البيضاء",
  },
};

const iconButton =
  "flex h-8 w-8 items-center justify-center rounded-sm text-fg-muted transition-colors duration-150 hover:bg-hover hover:text-fg";

/**
 * Product wordmark. Rendered by the sidebar header (desktop) and the top bar
 * (below `lg`, where the sidebar lives in the mobile drawer).
 */
export function Brand({ className }) {
  return (
    <a href="/" className={cx("flex items-center gap-2", className)}>
      <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-sm">
        <Logo className="h-full w-full" />
      </span>
      <span className="min-w-0 leading-tight">
        <span className="block truncate text-label font-semibold tracking-wide text-fg">INTELLIGENCE</span>
        <span className="block truncate text-label font-semibold tracking-wide text-fg-muted">LOGISTIQUE</span>
      </span>
    </a>
  );
}

/**
 * Account block, pinned at the bottom of the sidebar. In the collapsed rail
 * only the avatar shows. The name comes from the mock `currentUser`
 * (audit/known-debt.md A9), restyled as found.
 */
export function UserMenu({ collapsed = false }) {
  const t = useT(dict);
  return (
    <Menu
      anchor="top start"
      trigger={
        <button
          type="button"
          className={cx(
            "flex w-full items-center gap-2 rounded-sm p-1 text-start transition-colors duration-150 hover:bg-hover",
            collapsed && "lg:justify-center lg:p-1"
          )}
        >
          <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-accent text-label font-semibold text-accent-fg">
            IC
          </span>
          <span className={cx("min-w-0 flex-1 leading-tight", collapsed && "lg:hidden")}>
            <span className="block truncate text-body font-medium text-fg">{currentUser.name}</span>
            <span className="block truncate text-meta text-fg-muted">{t.role}</span>
          </span>
          <ChevronsUpDown aria-hidden="true" className={cx("h-4 w-4 shrink-0 text-fg-muted", collapsed && "lg:hidden")} />
        </button>
      }
    >
      <MenuItem icon={LogOut} onClick={() => router.post(route("logout"))}>
        {t.logout}
      </MenuItem>
    </Menu>
  );
}

export default function TopBar({ onMenuClick, className }) {
  const { theme, toggle } = useTheme();
  const { locale } = useLanguage();
  const t = useT(dict);
  // Tooltip/screen-reader label names the mode the click will switch TO —
  // matching the icon already shown (Sun while dark = "go light"), so both
  // follow the theme instead of staying on a fixed "Changer de thème".
  const themeLabel = theme === "dark" ? t.themeLight : t.themeDark;
  const { props } = usePage();
  const unreadAlertsCount = props.unreadAlertsCount ?? 0;
  const searchRef = useRef(null);

  const now = new Date();
  const dateLabel = now
    .toLocaleDateString(locale, { weekday: "short", day: "2-digit", month: "long", year: "numeric" })
    .replace(/^\p{L}/u, (c) => c.toUpperCase());
  const timeLabel = now.toLocaleTimeString(locale, { hour: "2-digit", minute: "2-digit" });

  useEffect(() => {
    const onKeyDown = (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        searchRef.current?.focus();
      }
    };
    window.addEventListener("keydown", onKeyDown);
    return () => window.removeEventListener("keydown", onKeyDown);
  }, []);

  return (
    <header className={cx("flex h-13 shrink-0 items-center gap-3 border-b border-line bg-surface px-3 sm:px-4 lg:px-6", className)}>
      <button onClick={onMenuClick} aria-label={t.openMenu} className={cx(iconButton, "-ms-1 lg:hidden")}>
        <MenuIcon className="h-5 w-5" />
      </button>

      <Brand className="shrink-0 max-sm:hidden lg:hidden" />

      <div className="min-w-0 flex-1">
        <div className="relative w-full max-w-md">
          <Search
            aria-hidden="true"
            className="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-fg-muted"
          />
          <input
            ref={searchRef}
            type="text"
            placeholder={t.search}
            aria-label={t.search}
            className="h-8 w-full rounded-sm border border-line bg-canvas ps-8 pe-12 text-body text-fg placeholder:text-fg-muted transition-colors duration-150 focus:border-accent focus:outline-none focus:ring-2 focus:ring-focus/30"
          />
          <kbd className="pointer-events-none absolute end-2 top-1/2 -translate-y-1/2 rounded-sm border border-line bg-surface px-1 font-sans text-label text-fg-muted">
            Ctrl K
          </kbd>
        </div>
      </div>

      <div className="flex shrink-0 items-center gap-1">
        <LanguageSwitcher buttonClassName={cx(iconButton, "w-auto gap-1 px-2")} />

        <button onClick={toggle} title={themeLabel} aria-label={themeLabel} className={cx(iconButton, "max-sm:hidden")}>
          {theme === "dark" ? <SunIcon className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
        </button>

        <button onClick={() => router.visit("/alertes")} aria-label={t.notifications} className={cx(iconButton, "relative")}>
          <Bell className="h-4 w-4" />
          {unreadAlertsCount > 0 && (
            <span className="num absolute -end-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-sm bg-danger px-1 text-label font-semibold text-canvas">
              {unreadAlertsCount}
            </span>
          )}
        </button>

        <Link href={route("parametres.index")} aria-label={t.settings} className={cx(iconButton, "max-sm:hidden")}>
          <Settings className="h-4 w-4" />
        </Link>
      </div>

      <span className="hidden h-6 w-px bg-line lg:block" />

      <div className="hidden text-end leading-tight lg:block">
        <span className="block text-meta font-medium text-fg-secondary">{dateLabel}</span>
        <span className="num block text-label text-fg-muted">{timeLabel}</span>
      </div>

      <span className="hidden h-6 w-px bg-line xl:block" />

      <div className="hidden items-center gap-2 text-end xl:flex">
        <SunIcon aria-hidden="true" className="h-4 w-4 text-fg-muted" />
        <span className="leading-tight">
          <span className="num block text-meta font-medium text-fg-secondary">
            {currentUser.temperatureC}°C
          </span>
          <span className="block text-label text-fg-muted">{t.city}</span>
        </span>
      </div>
    </header>
  );
}
