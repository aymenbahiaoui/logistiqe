import { useEffect, useRef, useState } from "react";
import { Bot, Send, RotateCcw, X } from "lucide-react";
import TopBar from "../components/logistics-dashboard/TopBar";
import SidebarNav from "../components/logistics-dashboard/SidebarNav";
import Footer from "../components/logistics-dashboard/Footer";
import { useLanguage, useT } from "../i18n/LanguageContext";
import { dashboardDict } from "../i18n/dashboardDict";
import { agentDemoDict } from "../i18n/pages/agentDemo";
import { agentDemoScript } from "../data/agentDemoScript";

/**
 * "Démo agent IA" page — /agent-demo
 * (App\Http\Controllers\AgentDemoController).
 *
 * Takes NO Inertia props: the conversation is scripted client-side in
 * resources/js/data/agentDemoScript.js (see that file's header for why).
 * Nothing on this screen is computed from the company's data, hence the
 * explicit "Démonstration" badge and the disclaimer under the input — this
 * page is a presentation surface, not a reporting one.
 *
 * The page shell (TopBar + SidebarNav + mobile drawer + Footer) and every
 * panel class are cloned from resources/js/Pages/Roi.jsx; the agent/visitor
 * bubbles reuse the palette already in use elsewhere (the active-nav
 * brand-600/10 fill from SidebarNav, the blue-800/15 avatar circle from
 * AiRecommendations.jsx), so no new visual language is introduced.
 */
// How long the agent "thinks" before its scripted reply appears (ms).
const THINKING_DELAY = 900;

export default function AgentDemo() {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const t = useT(agentDemoDict);
  const common = useT(dashboardDict);
  const { lang } = useLanguage();
  const script = agentDemoScript[lang] ?? agentDemoScript.fr;

  const [messages, setMessages] = useState([]);
  const [pending, setPending] = useState(false);
  const [draft, setDraft] = useState("");

  const timerRef = useRef(null);
  const endRef = useRef(null);

  // Start (and restart, on a language switch) from the agent's greeting in
  // the active language. Not a data load — the script is a static import.
  useEffect(() => {
    clearTimeout(timerRef.current);
    setPending(false);
    setDraft("");
    setMessages([{ role: "agent", text: script.greeting }]);
  }, [lang, script.greeting]);

  useEffect(() => () => clearTimeout(timerRef.current), []);

  useEffect(() => {
    endRef.current?.scrollIntoView({ block: "end", behavior: "smooth" });
  }, [messages, pending]);

  const respond = (question, exchange) => {
    setMessages((previous) => [...previous, { role: "user", text: question }]);
    setPending(true);
    clearTimeout(timerRef.current);
    timerRef.current = setTimeout(() => {
      setPending(false);
      setMessages((previous) => [
        ...previous,
        exchange
          ? { role: "agent", text: exchange.answer, bullets: exchange.bullets }
          : { role: "agent", text: script.fallback },
      ]);
    }, THINKING_DELAY);
  };

  const submitDraft = (event) => {
    event.preventDefault();
    const question = draft.trim();
    if (!question || pending) return;
    setDraft("");
    // A freely typed question has no scripted answer: the agent says so.
    respond(question, script.exchanges.find((e) => e.question === question));
  };

  const reset = () => {
    clearTimeout(timerRef.current);
    setPending(false);
    setDraft("");
    setMessages([{ role: "agent", text: script.greeting }]);
  };

  return (
    <div className="flex h-screen flex-col bg-slate-50 dark:bg-navy-950">
      <TopBar onMenuClick={() => setMobileNavOpen(true)} />

      <div className="flex flex-1 overflow-hidden">
        <SidebarNav className="hidden lg:flex" />

        {mobileNavOpen && (
          <div className="fixed inset-0 z-50 lg:hidden">
            <div className="absolute inset-0 bg-black/50" onClick={() => setMobileNavOpen(false)} />
            <div className="absolute inset-y-0 start-0">
              <SidebarNav className="!flex h-full" />
            </div>
            <button
              onClick={() => setMobileNavOpen(false)}
              aria-label={common.closeMenu}
              className="absolute top-3 start-[212px] rounded-lg bg-white p-2 text-slate-600 shadow-lg dark:bg-navy-800 dark:text-slate-300"
            >
              <X className="h-4 w-4" />
            </button>
          </div>
        )}

        <main scroll-region="" className="flex-1 overflow-y-auto p-4 space-y-4">
          <div>
            <h1 className="text-[22px] font-bold text-slate-900 dark:text-white">{t.title}</h1>
            <p className="text-sm text-slate-500 dark:text-slate-400">{t.subtitle}</p>
          </div>

          <div className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 dark:border-white/10 dark:bg-white/[0.03]">
            <div className="flex items-center justify-between gap-3 border-b border-slate-100 pb-4 dark:border-white/10">
              <div className="flex items-center gap-3">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-800/15 text-blue-800 dark:text-blue-400">
                  <Bot className="h-4.5 w-4.5" />
                </span>
                <div>
                  <p className="text-sm font-semibold text-slate-900 dark:text-white">{t.agentName}</p>
                  <span className="flex items-center gap-1.5 text-[11px] text-slate-400 dark:text-slate-500">
                    <span className="relative flex h-2 w-2 shrink-0">
                      <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75 motion-reduce:animate-none" />
                      <span className="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
                    </span>
                    {t.online}
                  </span>
                </div>
              </div>
              <div className="flex items-center gap-2">
                <span className="rounded-full border border-slate-200 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:border-white/10 dark:text-slate-500">
                  {t.demoBadge}
                </span>
                <button
                  onClick={reset}
                  title={t.reset}
                  aria-label={t.reset}
                  className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:text-slate-400 dark:hover:bg-white/5 dark:hover:text-white transition-colors"
                >
                  <RotateCcw className="h-4 w-4" />
                </button>
              </div>
            </div>

            <ul className="max-h-[420px] space-y-3 overflow-y-auto py-4">
              {messages.map((message, index) => (
                <li
                  key={index}
                  className={`flex ${message.role === "user" ? "justify-end" : "justify-start"}`}
                >
                  <div
                    className={`max-w-[85%] rounded-2xl px-3.5 py-2.5 sm:max-w-[75%] ${
                      message.role === "user"
                        ? "bg-brand-600/10 text-brand-700 dark:bg-brand-600/15 dark:text-white"
                        : "bg-slate-50 text-slate-700 dark:bg-white/5 dark:text-slate-200"
                    }`}
                  >
                    <p className="text-[13px] leading-relaxed">{message.text}</p>
                    {message.bullets && (
                      <ul className="mt-2 space-y-1.5">
                        {message.bullets.map((bullet) => (
                          <li key={bullet} className="flex items-start gap-2 text-[12px] leading-relaxed">
                            <span className="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-800 dark:bg-blue-400" />
                            <span>{bullet}</span>
                          </li>
                        ))}
                      </ul>
                    )}
                  </div>
                </li>
              ))}

              {pending && (
                <li className="flex justify-start">
                  <div className="flex items-center gap-2 rounded-2xl bg-slate-50 px-3.5 py-2.5 dark:bg-white/5">
                    <span className="flex gap-1">
                      <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-slate-400 motion-reduce:animate-none dark:bg-slate-500" />
                      <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-slate-400 motion-reduce:animate-none dark:bg-slate-500 [animation-delay:150ms]" />
                      <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-slate-400 motion-reduce:animate-none dark:bg-slate-500 [animation-delay:300ms]" />
                    </span>
                    <span className="text-[12px] text-slate-400 dark:text-slate-500">{t.thinking}</span>
                  </div>
                </li>
              )}
              <li ref={endRef} aria-hidden="true" />
            </ul>

            <div className="border-t border-slate-100 pt-4 dark:border-white/10">
              <p className="mb-2 px-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                {t.suggestionsTitle}
              </p>
              <div className="flex flex-wrap gap-2">
                {script.exchanges.map((exchange) => (
                  <button
                    key={exchange.id}
                    onClick={() => respond(exchange.question, exchange)}
                    disabled={pending}
                    className="rounded-full border border-slate-200 px-3 py-1.5 text-[12px] font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-brand-500/40 disabled:opacity-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5 dark:hover:text-white transition-colors"
                  >
                    {exchange.question}
                  </button>
                ))}
              </div>

              <form onSubmit={submitDraft} className="mt-3 flex items-center gap-2">
                <input
                  value={draft}
                  onChange={(e) => setDraft(e.target.value)}
                  placeholder={t.placeholder}
                  aria-label={t.placeholder}
                  className="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 placeholder:text-slate-400 focus-visible:ring-2 focus-visible:ring-brand-500/40 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:placeholder:text-slate-500"
                />
                <button
                  type="submit"
                  disabled={pending || !draft.trim()}
                  title={t.send}
                  aria-label={t.send}
                  className="flex shrink-0 items-center gap-1.5 rounded-lg bg-blue-800 px-4 py-2 text-sm font-medium text-white hover:bg-blue-900 focus-visible:ring-2 focus-visible:ring-brand-500/40 disabled:opacity-50 transition-colors"
                >
                  <Send className="h-4 w-4 rtl:rotate-180" />
                  <span className="hidden sm:inline">{t.send}</span>
                </button>
              </form>

              <p className="mt-2 text-[11px] text-slate-400 dark:text-slate-500">{t.disclaimer}</p>
            </div>
          </div>
        </main>
      </div>

      <Footer />
    </div>
  );
}
