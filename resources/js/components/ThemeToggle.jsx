import { Sun, Moon } from "lucide-react";
import { useTheme } from "../theme/ThemeContext";
import { useT } from "../i18n/LanguageContext";

// Local per-component dictionary, same pattern as TopBar.jsx/SidebarNav.jsx —
// this toggle previously carried a hardcoded English "Toggle theme" that was
// never translated (it renders on the landing Navbar and on AuthLayout).
const dict = {
  fr: {
    themeLight: "Passer en mode clair",
    themeDark: "Passer en mode sombre",
  },
  en: {
    themeLight: "Switch to light mode",
    themeDark: "Switch to dark mode",
  },
  ar: {
    themeLight: "التبديل إلى المظهر الفاتح",
    themeDark: "التبديل إلى المظهر الداكن",
  },
};

export default function ThemeToggle({ className = "" }) {
  const { theme, toggle } = useTheme();
  const t = useT(dict);
  // The label names the mode the click switches TO, matching the icon shown.
  const themeLabel = theme === "dark" ? t.themeLight : t.themeDark;

  return (
    <button
      onClick={toggle}
      title={themeLabel}
      aria-label={themeLabel}
      className={`flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition-colors ${className}`}
    >
      {theme === "dark" ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
    </button>
  );
}
