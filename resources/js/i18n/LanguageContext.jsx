import { createContext, useContext, useEffect, useMemo, useState } from "react";

const LanguageContext = createContext(null);

export const LANGUAGES = [
  { code: "fr", label: "Français", short: "FR" },
  { code: "ar", label: "العربية", short: "AR" },
  { code: "en", label: "English", short: "EN" },
];

// Intl locale per UI language — used for dates/numbers formatted client-side.
// ar-MA keeps Western digits, matching the Moroccan market.
const LOCALES = { fr: "fr-FR", en: "en-GB", ar: "ar-MA" };

function isSupported(code) {
  return LANGUAGES.some((l) => l.code === code);
}

function getInitialLang() {
  try {
    const saved = localStorage.getItem("il-lang");
    if (isSupported(saved)) return saved;
  } catch {
    // ignore
  }
  return "fr";
}

export function LanguageProvider({ children }) {
  const [lang, setLang] = useState(getInitialLang);
  const dir = lang === "ar" ? "rtl" : "ltr";

  useEffect(() => {
    try {
      localStorage.setItem("il-lang", lang);
    } catch {
      // ignore
    }
    document.documentElement.lang = lang;
    document.documentElement.dir = dir;
  }, [lang, dir]);

  // Deliberately does NOT carry the site dictionary: `translations.js` +
  // `translations.ar.js` are ~92 kB of source, and exposing them here put
  // them in the entry bundle on every page even though only the landing and
  // auth screens read them. They now live behind `useSiteT()` — see
  // resources/js/i18n/useSiteT.js.
  const value = useMemo(
    () => ({
      lang,
      dir,
      locale: LOCALES[lang],
      setLang: (code) => isSupported(code) && setLang(code),
    }),
    [lang, dir]
  );

  return (
    <LanguageContext.Provider value={value}>
      {children}
    </LanguageContext.Provider>
  );
}

export function useLanguage() {
  const ctx = useContext(LanguageContext);
  if (!ctx) throw new Error("useLanguage must be used within LanguageProvider");
  return ctx;
}

/**
 * Per-component dictionaries: `const t = useT(dict)` where
 * `dict = { fr: {...}, en: {...}, ar: {...} }`. Falls back to French.
 */
export function useT(dict) {
  const { lang } = useLanguage();
  return dict[lang] ?? dict.fr;
}
