import { useEffect, useRef, useState } from "react";
import { Globe, Check } from "lucide-react";
import { LANGUAGES, useLanguage } from "../i18n/LanguageContext";

const ARIA_LABEL = { fr: "Changer de langue", en: "Change language", ar: "تغيير اللغة" };

/**
 * Globe button + FR / AR / EN menu. `buttonClassName` lets each host
 * (landing Navbar, dashboard TopBar) keep its own button styling.
 */
export default function LanguageSwitcher({ buttonClassName = "", showCode = true }) {
  const { lang, setLang } = useLanguage();
  const [open, setOpen] = useState(false);
  const ref = useRef(null);
  const current = LANGUAGES.find((l) => l.code === lang);

  useEffect(() => {
    const onClickOutside = (e) => {
      if (ref.current && !ref.current.contains(e.target)) setOpen(false);
    };
    const onKeyDown = (e) => e.key === "Escape" && setOpen(false);
    document.addEventListener("mousedown", onClickOutside);
    document.addEventListener("keydown", onKeyDown);
    return () => {
      document.removeEventListener("mousedown", onClickOutside);
      document.removeEventListener("keydown", onKeyDown);
    };
  }, []);

  return (
    <div ref={ref} className="relative">
      <button
        type="button"
        onClick={() => setOpen((o) => !o)}
        aria-label={ARIA_LABEL[lang]}
        aria-haspopup="listbox"
        aria-expanded={open}
        title={ARIA_LABEL[lang]}
        className={`flex items-center gap-1.5 ${buttonClassName}`}
      >
        <Globe className="h-4 w-4" />
        {showCode && <span className="text-xs font-semibold">{current?.short}</span>}
      </button>

      {open && (
        <ul
          role="listbox"
          aria-label={ARIA_LABEL[lang]}
          className="absolute end-0 top-full mt-2 w-40 rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg dark:border-white/10 dark:bg-navy-800 z-50"
        >
          {LANGUAGES.map((l) => (
            <li key={l.code}>
              <button
                type="button"
                role="option"
                aria-selected={l.code === lang}
                lang={l.code}
                dir={l.code === "ar" ? "rtl" : "ltr"}
                onClick={() => {
                  setLang(l.code);
                  setOpen(false);
                }}
                className={`flex w-full items-center justify-between gap-2 px-3 py-2 text-sm transition-colors hover:bg-slate-100 dark:hover:bg-white/5 ${
                  l.code === lang
                    ? "font-semibold text-brand-700 dark:text-white"
                    : "text-slate-600 dark:text-slate-300"
                }`}
              >
                <span>{l.label}</span>
                {l.code === lang && <Check className="h-4 w-4 text-brand-600 dark:text-brand-400" />}
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
