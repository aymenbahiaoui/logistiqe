import { useState } from "react";
import { Link } from "@inertiajs/react";
import { Menu, X } from "lucide-react";
import Logo from "./Logo";
import ThemeToggle from "./ThemeToggle";
import LanguageSwitcher from "./LanguageSwitcher";
import { buttonClass } from "./ui/Button";
import { useSiteT } from "../i18n/useSiteT";

const hrefs = ["#about", "#platform", "#ai", "#business", "#roadmap"];

const linkClass = "text-body text-fg-secondary transition-colors duration-150 hover:text-fg";

/** Landing navigation: an opaque bar with a bottom border; no blur, no entrance animation. */
export default function Navbar() {
  const [open, setOpen] = useState(false);
  const t = useSiteT();

  const links = hrefs.map((href, i) => ({ href, label: t.nav.links[i] }));

  return (
    <header className="fixed inset-x-0 top-0 z-50 border-b border-line bg-surface">
      <div className="mx-auto flex h-14 max-w-6xl items-center justify-between px-4 sm:px-6">
        <a href="#top" className="flex items-center gap-2">
          <Logo className="h-7 w-7" />
          <span className="text-label font-semibold leading-tight tracking-wide text-fg">
            INTELLIGENCE
            <br />
            <span className="text-fg-muted">LOGISTIQUE</span>
          </span>
        </a>

        <nav className="hidden items-center gap-6 md:flex">
          {links.map((l) => (
            <a key={l.href} href={l.href} className={linkClass}>
              {l.label}
            </a>
          ))}
          <LanguageSwitcher buttonClassName={linkClass} />
          <ThemeToggle />
          <Link href="/login" className={linkClass}>
            {t.nav_extra.login}
          </Link>
          <a href="#partnership" className={buttonClass("primary", "sm")}>
            {t.nav.cta}
          </a>
        </nav>

        <div className="flex items-center gap-3 md:hidden">
          <ThemeToggle />
          <LanguageSwitcher buttonClassName={linkClass} />
          <button
            aria-label="Toggle menu"
            aria-expanded={open}
            className="flex h-9 w-9 items-center justify-center rounded-sm text-fg hover:bg-hover"
            onClick={() => setOpen((o) => !o)}
          >
            {open ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
          </button>
        </div>
      </div>

      {open && (
        <div className="border-t border-line bg-surface md:hidden">
          <div className="flex flex-col gap-4 px-4 py-4">
            {links.map((l) => (
              <a key={l.href} href={l.href} onClick={() => setOpen(false)} className={linkClass}>
                {l.label}
              </a>
            ))}
            <Link href="/login" onClick={() => setOpen(false)} className={linkClass}>
              {t.nav_extra.login}
            </Link>
            <a href="#partnership" onClick={() => setOpen(false)} className={`${buttonClass("primary", "md")} w-full`}>
              {t.nav.cta}
            </a>
          </div>
        </div>
      )}
    </header>
  );
}
