import { useEffect, useRef, useState } from "react";
import { Link, router, usePage } from "@inertiajs/react";
import {
  Search,
  Bell,
  Settings,
  ChevronDown,
  LogOut,
  Menu,
  Sun as SunIcon,
  Moon,
} from "lucide-react";
import Logo from "../Logo";
import LanguageSwitcher from "../LanguageSwitcher";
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
  "rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors";

export default function TopBar({ onMenuClick }) {
  const { theme, toggle } = useTheme();
  const { locale } = useLanguage();
  const t = useT(dict);
  // Tooltip/screen-reader label names the mode the click will switch TO —
  // matching the icon already shown (Sun while dark = "go light"), so both
  // follow the theme instead of staying on a fixed "Changer de thème".
  const themeLabel = theme === "dark" ? t.themeLight : t.themeDark;
  const { props } = usePage();
  const unreadAlertsCount = props.unreadAlertsCount ?? 0;
  const [profileOpen, setProfileOpen] = useState(false);
  const searchRef = useRef(null);
  const profileRef = useRef(null);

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

  useEffect(() => {
    const onClickOutside = (e) => {
      if (profileRef.current && !profileRef.current.contains(e.target)) {
        setProfileOpen(false);
      }
    };
    document.addEventListener("mousedown", onClickOutside);
    return () => document.removeEventListener("mousedown", onClickOutside);
  }, []);

  return (
    <header className="flex h-14 shrink-0 items-center gap-4 border-b border-slate-200 bg-white px-4 dark:border-white/10 dark:bg-navy-900/80">
      <button
        onClick={onMenuClick}
        aria-label={t.openMenu}
        className="lg:hidden -ms-1 p-2 text-slate-600 dark:text-slate-300"
      >
        <Menu className="h-5 w-5" />
      </button>

      <a href="/" className="flex items-center gap-2 shrink-0 max-sm:hidden">
        <span className="flex h-9 w-9 items-center justify-center rounded-lg p-1.5">
          <Logo className="h-full w-full" />
        </span>
        <span className="hidden sm:block leading-tight">
          <span className="block text-[13px] font-semibold text-slate-900 dark:text-white">
            INTELLIGENCE
          </span>
          <span className="block text-[13px] font-semibold text-slate-500 dark:text-slate-400 -mt-0.5">
            LOGISTIQUE
          </span>
        </span>
      </a>

      <div className="flex-1 flex justify-center px-2">
        <div className="relative w-full max-w-[500px]">
          <Search className="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
          <input
            ref={searchRef}
            type="text"
            placeholder={t.search}
            className="w-full rounded-lg border border-slate-200 bg-slate-50 py-2 ps-10 pe-16 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:border-brand-400 focus-visible:ring-2 focus-visible:ring-brand-500/30 dark:border-white/10 dark:bg-white/5 dark:text-white dark:placeholder:text-slate-500 transition-colors"
          />
          <kbd className="absolute end-2.5 top-1/2 -translate-y-1/2 rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-400 dark:border-white/10 dark:bg-white/5 dark:text-slate-500">
            Ctrl K
          </kbd>
        </div>
      </div>

      <div className="flex items-center gap-1 shrink-0">
        <LanguageSwitcher buttonClassName={iconButton} />

        <button
          onClick={toggle}
          title={themeLabel}
          aria-label={themeLabel}
          className={`${iconButton} max-sm:hidden`}
        >
          {theme === "dark" ? <SunIcon className="h-4.5 w-4.5" /> : <Moon className="h-4.5 w-4.5" />}
        </button>

        <button
          onClick={() => router.visit("/alertes")}
          aria-label={t.notifications}
          className={`relative ${iconButton}`}
        >
          <Bell className="h-4.5 w-4.5" />
          {unreadAlertsCount > 0 && (
            <span className="absolute -top-0.5 -end-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-semibold text-white">
              {unreadAlertsCount}
            </span>
          )}
        </button>

        <Link
          href={route("parametres.index")}
          aria-label={t.settings}
          className={`${iconButton} max-sm:hidden`}
        >
          <Settings className="h-4.5 w-4.5" />
        </Link>

        <span className="mx-1 h-6 w-px bg-slate-200 dark:bg-white/10" />

        <div ref={profileRef} className="relative">
          <button
            onClick={() => setProfileOpen((o) => !o)}
            aria-expanded={profileOpen}
            className="flex items-center gap-2 rounded-lg py-1.5 ps-1 pe-2 hover:bg-slate-100 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:hover:bg-white/5 transition-colors"
          >
            <div className="flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white">
              IC
            </div>
            <span className="hidden md:block text-start leading-tight">
              <span className="block text-xs font-semibold text-slate-900 dark:text-white">
                {currentUser.name}
              </span>
              <span className="block text-[11px] text-slate-500 dark:text-slate-400">
                {t.role}
              </span>
            </span>
            <ChevronDown className="hidden md:block h-3.5 w-3.5 text-slate-400 dark:text-slate-500" />
          </button>

          {profileOpen && (
            <div className="absolute end-0 top-full mt-2 w-48 rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg dark:border-white/10 dark:bg-navy-800 z-50">
              <button
                onClick={() => router.post(route("logout"))}
                className="flex w-full items-center gap-2 px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5 transition-colors"
              >
                <LogOut className="h-4 w-4 rtl:rotate-180" />
                {t.logout}
              </button>
            </div>
          )}
        </div>

        <span className="mx-1 hidden lg:block h-6 w-px bg-slate-200 dark:bg-white/10" />

        <div className="hidden lg:block text-end leading-tight">
          <span className="block text-xs font-medium text-slate-700 dark:text-slate-200">{dateLabel}</span>
          <span className="block text-[11px] text-slate-400 dark:text-slate-500">{timeLabel}</span>
        </div>

        <span className="mx-1 hidden xl:block h-6 w-px bg-slate-200 dark:bg-white/10" />

        <div className="hidden xl:flex items-center gap-1.5 pe-1 text-end">
          <SunIcon className="h-4 w-4 text-blue-800 dark:text-blue-400" />
          <span className="leading-tight">
            <span className="block text-xs font-medium text-slate-700 dark:text-slate-200">
              {currentUser.temperatureC}°C
            </span>
            <span className="block text-[11px] text-slate-400 dark:text-slate-500">{t.city}</span>
          </span>
        </div>
      </div>
    </header>
  );
}
