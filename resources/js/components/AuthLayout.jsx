import { Link } from "@inertiajs/react";
import { ArrowLeft } from "lucide-react";
import Logo from "./Logo";
import ThemeToggle from "./ThemeToggle";
import { useSiteT } from "../i18n/useSiteT";

/**
 * Shell for the auth screens (login, register, forgot / reset password).
 * A plain canvas, the wordmark, theme toggle and back link, and one bordered
 * card — no animated blobs, grid texture, blur or entrance animation.
 */
export default function AuthLayout({ children }) {
  const t = useSiteT();

  return (
    <div className="app-shell flex min-h-screen flex-col bg-canvas px-4 py-6 text-body text-fg sm:px-6">
      <div className="flex items-center justify-between">
        <Link href="/" className="flex items-center gap-2">
          <Logo className="h-7 w-7" />
          <span className="text-label font-semibold leading-tight tracking-wide text-fg">
            INTELLIGENCE
            <br />
            <span className="text-fg-muted">LOGISTIQUE</span>
          </span>
        </Link>
        <div className="flex items-center gap-4">
          <ThemeToggle />
          <Link href="/" className="flex items-center gap-1 text-body text-fg-muted transition-colors duration-150 hover:text-fg">
            <ArrowLeft aria-hidden="true" className="h-4 w-4 rtl:rotate-180" />
            {t.auth.backHome}
          </Link>
        </div>
      </div>

      <div className="flex flex-1 items-center justify-center py-10">
        <div className="w-full max-w-md rounded-lg border border-line bg-surface p-6 sm:p-8">{children}</div>
      </div>
    </div>
  );
}
