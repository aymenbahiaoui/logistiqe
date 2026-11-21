import { useState } from "react";
import { Dialog, DialogBackdrop, DialogPanel } from "@headlessui/react";
import { X } from "lucide-react";
import TopBar from "../logistics-dashboard/TopBar";
import SidebarNav from "../logistics-dashboard/SidebarNav";
import Footer from "../logistics-dashboard/Footer";
import { cx } from "../ui/cx";
import { useT } from "../../i18n/LanguageContext";
import { dashboardDict } from "../../i18n/dashboardDict";

// Page gutter: 12px mobile, 16px tablet, 24px desktop; 24px between blocks.
const MAIN_PADDING = "p-3 sm:p-4 lg:p-6";

/**
 * The one authenticated-app shell (replaces the 20 copies each page used to
 * carry): full-height sidebar (icon rail when collapsed), 52px top bar,
 * scrolling content, footer, and the mobile navigation drawer below `lg`.
 *
 * - `<main scroll-region>` is what Inertia uses to restore the scroll
 *   position on back/forward; it is preserved exactly.
 * - All chrome is hidden in print, so a page like FeuilleDeRoute prints its
 *   content alone.
 * - `aside` (dashboard only) adds the right-hand column that sits beside the
 *   content from 1440px and under it below; each column is a scroll region.
 */
export default function AppLayout({ aside, children }) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const d = useT(dashboardDict);

  return (
    <div className="app-shell flex h-dvh overflow-hidden bg-canvas text-body text-fg print:block print:h-auto print:overflow-visible print:bg-white print:text-black">
      <SidebarNav className="hidden lg:flex print:hidden" />

      <div className="flex min-w-0 flex-1 flex-col print:block">
        <TopBar onMenuClick={() => setMobileNavOpen(true)} className="print:hidden" />

        {aside ? (
          <div scroll-region="" className="flex min-h-0 flex-1 flex-col overflow-y-auto 3xl:flex-row 3xl:overflow-hidden">
            <main scroll-region="" className={cx("min-w-0 flex-1 space-y-6 3xl:overflow-y-auto", MAIN_PADDING)}>
              {children}
            </main>
            <aside
              scroll-region=""
              className="w-full shrink-0 space-y-4 border-t border-line p-3 sm:p-4 3xl:w-85 3xl:overflow-y-auto 3xl:border-s 3xl:border-t-0"
            >
              {aside}
            </aside>
          </div>
        ) : (
          <main
            scroll-region=""
            className={cx("min-h-0 flex-1 space-y-6 overflow-y-auto print:overflow-visible print:p-0", MAIN_PADDING)}
          >
            {children}
          </main>
        )}

        <Footer className="print:hidden" />
      </div>

      <Dialog open={mobileNavOpen} onClose={setMobileNavOpen} className="relative z-50 lg:hidden print:hidden">
        <DialogBackdrop transition className="fixed inset-0 bg-scrim transition-opacity duration-150 data-[closed]:opacity-0" />
        <DialogPanel
          transition
          className="fixed inset-y-0 start-0 flex transition duration-150 ease-out data-[closed]:-translate-x-4 data-[closed]:opacity-0 rtl:data-[closed]:translate-x-4"
        >
          <SidebarNav className="!flex h-full shadow-overlay" />
          <button
            type="button"
            onClick={() => setMobileNavOpen(false)}
            aria-label={d.closeMenu}
            className="ms-2 mt-3 flex h-9 w-9 items-center justify-center self-start rounded-sm border border-line bg-surface text-fg-secondary shadow-overlay"
          >
            <X className="h-4 w-4" />
          </button>
        </DialogPanel>
      </Dialog>
    </div>
  );
}
