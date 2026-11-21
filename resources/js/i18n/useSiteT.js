import { useLanguage } from "./LanguageContext";
import { translations } from "./translations";

/**
 * The public site + auth dictionary (`translations.js`, which itself pulls in
 * `translations.ar.js` — ~92 kB of source between them).
 *
 * This used to be exposed as `t` straight off the LanguageContext value, which
 * meant `app.jsx` -> `LanguageContext.jsx` -> `translations.js` dragged all
 * three languages' full dictionaries into the entry bundle, loaded on *every*
 * page. Only the landing sections and the auth screens actually read it: the
 * 20 dashboard pages carry their own per-component dictionaries through
 * `useT(dict)` and touch the context only for `lang` / `locale` / `dir`.
 *
 * Importing it from here instead lets Vite keep it in the chunks that use it.
 * The lookup and its English fallback are unchanged from the old context
 * value, so every call site reads the same strings as before.
 */
export function useSiteT() {
  const { lang } = useLanguage();
  return translations[lang] ?? translations.en;
}
