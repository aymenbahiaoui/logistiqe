import { useEffect, useState } from "react";
import { createPortal } from "react-dom";
import { CheckCircle2, AlertCircle, X } from "lucide-react";
import { cx } from "./cx";
import { toneClasses } from "./status";

const SUCCESS_MS = 4000;

/**
 * Toast — one message in the bottom-end corner.
 * Success dismisses itself after 4s; errors stay until dismissed.
 * Announced through a live region (polite for success, assertive for errors).
 * `dismissLabel` is the close button's accessible name (from a dictionary).
 */
export function Toast({ tone = "success", message, dismissLabel, onDismiss }) {
  useEffect(() => {
    if (tone !== "success") return undefined;
    const timer = setTimeout(onDismiss, SUCCESS_MS);
    return () => clearTimeout(timer);
  }, [tone, message, onDismiss]);

  const t = toneClasses(tone);
  const Icon = tone === "success" ? CheckCircle2 : AlertCircle;
  return (
    <div
      role={tone === "danger" ? "alert" : "status"}
      className="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-md border border-line bg-raised px-3 py-3 text-body text-fg shadow-overlay"
    >
      <Icon aria-hidden="true" className={cx("mt-0.5 h-4 w-4 shrink-0", t.text)} />
      <p className="min-w-0 flex-1">{message}</p>
      <button
        type="button"
        onClick={onDismiss}
        aria-label={dismissLabel}
        className="-m-1 rounded-sm p-1 text-fg-muted transition-colors duration-150 hover:bg-hover hover:text-fg"
      >
        <X aria-hidden="true" className="h-4 w-4" />
      </button>
    </div>
  );
}

/**
 * Toaster — renders the given messages in a fixed bottom-end stack. Each
 * `messages` item is { id, tone, message }. Re-shows when a new object
 * arrives (each Inertia response carries a fresh flash object).
 */
export function Toaster({ messages, dismissLabel }) {
  const [visible, setVisible] = useState(messages);
  useEffect(() => setVisible(messages), [messages]);
  if (typeof document === "undefined" || visible.length === 0) return null;
  return createPortal(
    <div className="pointer-events-none fixed bottom-4 end-4 z-50 flex w-full max-w-sm flex-col gap-2">
      {visible.map((m) => (
        <Toast
          key={m.id}
          tone={m.tone}
          message={m.message}
          dismissLabel={dismissLabel}
          onDismiss={() => setVisible((list) => list.filter((x) => x.id !== m.id))}
        />
      ))}
    </div>,
    document.body
  );
}
