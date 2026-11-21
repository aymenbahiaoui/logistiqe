import { Dialog as HDialog, DialogBackdrop, DialogPanel, DialogTitle } from "@headlessui/react";
import { cx } from "./cx";

const SIZES = {
  confirm: "max-w-120", // 480px
  form: "max-w-160", // 640px
  detail: "max-w-220", // 880px
};

/**
 * Dialog — Headless UI dialog: focus trap, focus restore, Escape and
 * outside-click to close, scroll lock, aria-modal and labelled title.
 * Fixed header and footer, scrollable body, primary action at the footer end.
 */
export default function Dialog({ open, onClose, title, description, size = "form", footer, children }) {
  return (
    <HDialog open={open} onClose={onClose} className="relative z-50">
      <DialogBackdrop transition className="fixed inset-0 bg-scrim transition-opacity duration-150 data-[closed]:opacity-0" />
      <div className="fixed inset-0 flex items-end justify-center p-4 sm:items-center">
        <DialogPanel
          transition
          className={cx(
            "flex max-h-full w-full flex-col overflow-hidden rounded-lg border border-line bg-surface shadow-overlay",
            "transition duration-150 ease-out data-[closed]:translate-y-2 data-[closed]:opacity-0",
            SIZES[size]
          )}
        >
          <div className="border-b border-line-subtle px-5 py-4">
            <DialogTitle className="text-heading font-semibold text-fg">{title}</DialogTitle>
            {description && <p className="mt-1 text-body text-fg-muted">{description}</p>}
          </div>
          {children && <div className="min-h-0 flex-1 overflow-y-auto px-5 py-4 text-body text-fg">{children}</div>}
          {footer && <div className="flex flex-wrap items-center justify-end gap-2 border-t border-line-subtle px-5 py-3">{footer}</div>}
        </DialogPanel>
      </div>
    </HDialog>
  );
}
