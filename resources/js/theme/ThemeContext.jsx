import { createContext, useContext, useEffect, useMemo, useState } from "react";
// Shared with the pre-paint script in resources/views/app.blade.php, which
// applies the same theme before first paint so there is no flash.
import uiPrefs from "./ui-prefs.json";

const ThemeContext = createContext(null);

function getInitialTheme() {
  try {
    const saved = localStorage.getItem(uiPrefs.themeKey);
    if (saved === "light" || saved === "dark") return saved;
  } catch {
    // ignore
  }
  return uiPrefs.defaultTheme;
}

export function ThemeProvider({ children }) {
  const [theme, setTheme] = useState(getInitialTheme);

  useEffect(() => {
    try {
      localStorage.setItem(uiPrefs.themeKey, theme);
    } catch {
      // ignore
    }
    document.documentElement.classList.toggle("dark", theme === "dark");
  }, [theme]);

  // Browser tab icon — keyed on the BROWSER/OS colour scheme, deliberately
  // NOT on the in-app toggle above: the tab strip is painted by the browser,
  // so the mark has to contrast with that, not with the page. Dark browser ->
  // logodark.png (white mark); light browser -> logolight.png (navy mark).
  //
  // Two traps, both of which silently produce "the icon never changes":
  //
  // 1. The declarative form — two <link rel="icon"> tags scoped with
  //    `media="(prefers-color-scheme: …)"` — is a no-op in Chrome and Edge,
  //    which ignore `media` on an icon link altogether (only Safari honours
  //    it). Hence matchMedia here rather than markup in app.blade.php.
  // 2. Mutating `link.href` in place is unreliable: Chrome keeps painting the
  //    icon it already cached. Replacing the element AND giving each variant
  //    its own URL (the `?v=` suffix) forces an actual repaint.
  //
  // Empty dep array: this never re-runs on a theme toggle; the matchMedia
  // listener is what keeps it in sync when the OS/browser scheme changes.
  useEffect(() => {
    let mq;
    try {
      mq = window.matchMedia("(prefers-color-scheme: dark)");
    } catch {
      return undefined;
    }

    const apply = (browserIsDark) => {
      try {
        const variant = browserIsDark ? "dark" : "light";
        const href = browserIsDark ? "/images/logodark.png" : "/images/logolight.png";
        // Exact attribute match, so rel="apple-touch-icon" is left alone.
        document.querySelectorAll('link[rel="icon"]').forEach((link) => link.remove());
        const icon = document.createElement("link");
        icon.rel = "icon";
        icon.type = "image/png";
        icon.href = `${href}?v=${variant}`;
        document.head.appendChild(icon);
      } catch {
        // ignore
      }
    };

    apply(mq.matches);

    const onChange = (event) => apply(event.matches);
    // addListener/removeListener is the pre-Safari-14 spelling.
    if (typeof mq.addEventListener === "function") {
      mq.addEventListener("change", onChange);
      return () => mq.removeEventListener("change", onChange);
    }
    mq.addListener(onChange);
    return () => mq.removeListener(onChange);
  }, []);

  const value = useMemo(
    () => ({
      theme,
      setTheme,
      toggle: () => setTheme((t) => (t === "dark" ? "light" : "dark")),
    }),
    [theme]
  );

  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

export function useTheme() {
  const ctx = useContext(ThemeContext);
  if (!ctx) throw new Error("useTheme must be used within ThemeProvider");
  return ctx;
}
