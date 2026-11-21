import { useEffect, useRef, useState } from "react";
import { buttonClass } from "../components/ui/Button";
import AppLayout from "../components/layout/AppLayout";
import PageHeader from "../components/ui/PageHeader";
import { Bot, Send, RotateCcw } from "lucide-react";
import { useLanguage, useT } from "../i18n/LanguageContext";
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
  const t = useT(agentDemoDict);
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
    <AppLayout>
          <PageHeader title={t.title} description={t.subtitle} />

          <div className="rounded-md border border-line bg-surface p-4">
            <div className="flex items-center justify-between gap-3 border-b border-line-subtle pb-4">
              <div className="flex items-center gap-3">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent-subtle text-accent-text">
                  <Bot className="h-4.5 w-4.5" />
                </span>
                <div>
                  <p className="text-body font-semibold text-fg">{t.agentName}</p>
                  <span className="flex items-center gap-2 text-label text-fg-muted">
                    <span className="relative flex h-2 w-2 shrink-0">
                                            <span className="relative inline-flex h-2 w-2 rounded-full bg-success" />
                    </span>
                    {t.online}
                  </span>
                </div>
              </div>
              <div className="flex items-center gap-2">
                <span className="rounded-sm border border-line px-2 py-1 font-semibold label-caps text-fg-muted">
                  {t.demoBadge}
                </span>
                <button
                  onClick={reset}
                  title={t.reset}
                  aria-label={t.reset}
                  className="rounded-sm p-2 text-fg-muted hover:bg-hover hover:text-fg focus-visible:ring-2 transition-colors"
                >
                  <RotateCcw className="h-4 w-4" />
                </button>
              </div>
            </div>

            <ul className="h-105 space-y-3 overflow-y-auto py-4">
              {messages.map((message, index) => (
                <li
                  key={index}
                  className={`flex ${message.role === "user" ? "justify-end" : "justify-start"}`}
                >
                  <div
                    className={`max-w-[85%] rounded-md px-4 py-3 sm:max-w-[75%] ${
                      message.role === "user"
                        ? "bg-accent-subtle text-accent-text"
                        : "bg-raised text-fg-secondary"
                    }`}
                  >
                    <p className="text-body leading-relaxed">{message.text}</p>
                    {message.bullets && (
                      <ul className="mt-2 space-y-2">
                        {message.bullets.map((bullet) => (
                          <li key={bullet} className="flex items-start gap-2 text-meta leading-relaxed">
                            <span className="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-accent" />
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
                  <div className="flex items-center gap-2 rounded-md bg-raised px-4 py-3">
                    <span className="flex gap-1">
                      <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-fg-muted motion-reduce:animate-none" />
                      <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-fg-muted motion-reduce:animate-none [animation-delay:150ms]" />
                      <span className="h-1.5 w-1.5 animate-pulse rounded-full bg-fg-muted motion-reduce:animate-none [animation-delay:300ms]" />
                    </span>
                    <span className="text-meta text-fg-muted">{t.thinking}</span>
                  </div>
                </li>
              )}
              <li ref={endRef} aria-hidden="true" />
            </ul>

            <div className="border-t border-line-subtle pt-4">
              <p className="mb-2 px-1 font-semibold label-caps text-fg-muted">
                {t.suggestionsTitle}
              </p>
              <div className="flex flex-wrap gap-2">
                {script.exchanges.map((exchange) => (
                  <button
                    key={exchange.id}
                    onClick={() => respond(exchange.question, exchange)}
                    disabled={pending}
                    className="rounded-sm border border-line px-3 py-2 text-meta font-medium text-fg-secondary hover:bg-hover hover:text-fg focus-visible:ring-2 disabled:opacity-50 transition-colors"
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
                  className="flex-1 rounded-sm border border-line bg-surface px-3 py-2 text-body text-fg-secondary placeholder:text-fg-muted focus-visible:ring-2"
                />
                <button
                  type="submit"
                  disabled={pending || !draft.trim()}
                  title={t.send}
                  aria-label={t.send}
                  className={`${buttonClass("primary", "md")} shrink-0`}
                >
                  <Send className="h-4 w-4 rtl:rotate-180" />
                  <span className="hidden sm:inline">{t.send}</span>
                </button>
              </form>

              <p className="mt-2 text-label text-fg-muted">{t.disclaimer}</p>
            </div>
          </div>
        </AppLayout>
  );
}
