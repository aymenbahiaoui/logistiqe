import { usePage } from "@inertiajs/react";

/**
 * Reads the shared `flash.success`/`flash.error` Inertia props (wired in
 * App\Http\Middleware\HandleInertiaRequests) and renders them.
 *
 * No prior screen in this codebase renders a flash message at all (Stock.jsx
 * and AlertsJournal.jsx only display errors inline per-field via
 * `form.errors`, and neither reads `usePage().props.flash` — see
 * docs/frontend-inventory.md, which documents no toast/banner convention
 * anywhere in the existing design). This is therefore a new, minimal
 * component built for the 5 CRUD screens in this task, but it invents no new
 * visual language: it reuses the exact `rounded-2xl border ... p-4` card
 * shape used by every content card in this design system, and the
 * emerald/red color pairing already used everywhere else for
 * success/danger status badges (e.g. Stock.jsx's `statusStyles`,
 * AlertsJournal.jsx's `statutBadge`).
 */
export default function FlashBanner() {
  const { flash } = usePage().props;

  if (!flash?.success && !flash?.error) {
    return null;
  }

  return (
    <div className="space-y-2">
      {flash.success && (
        <div className="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
          {flash.success}
        </div>
      )}
      {flash.error && (
        <div className="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300">
          {flash.error}
        </div>
      )}
    </div>
  );
}
