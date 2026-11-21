# Backlog — features deferred out of the redesign

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b (7a879d6 + the C6 gate commit)
- exclusion list in force: audit/scripts/scope.mjs
- decision: Phase 2 §2.2 (2026-11-21). The redesign builds only the density toggle (40 / 32 px) and column show/hide, both saved per browser in `localStorage`. The four items below are deferred: none of them is built, not even partly.
- produced by hand; existing building blocks were checked with:
  - `git grep -n -E "ctrlKey|metaKey|searchRef" 01c484d -- resources/js/components/logistics-dashboard/TopBar.jsx`
  - `git grep -n "unreadAlertsCount" 01c484d -- app resources/js`
  - `git grep -n "router.get(" 01c484d -- resources/js/Pages`

Every item must follow the CLAUDE.md rules: data only through Inertia props, no
`/api` route, no `fetch` / `axios`, and logic in `app/Services`.

## P1 — Hardcoded `€` on amounts (currency inconsistency)

`Pages/Stock.jsx:272`, `Pages/Produits.jsx:326, 329`, `Pages/FournisseurDetail.jsx:248`
and `Pages/Dlc.jsx:142` append a literal `€` to amounts formatted client-side.
The product is Moroccan (`App\Support\Money`, `DemoMoroccanSeeder`), and
server-formatted amounts elsewhere end in `DH`, which `dashboardDict.js` maps to
`MAD` / `د.م.` in en / ar. An operator therefore sees the same kind of figure in
two currencies on different screens. Fix: one client-side money formatter
(currency from the company, label per language), used by these five sites.
Left untouched by the redesign (currencies are on the untouchable list,
Autonomous Run §1). Priority P1: a wrong currency on a cost figure can mislead
a purchasing decision.

## i18n bug — six French strings on ForgotPassword / ResetPassword

`Pages/Auth/ForgotPassword.jsx:22, 25, 62` and `Pages/Auth/ResetPassword.jsx:29, 73, 99`
write French copy directly in JSX ("Mot de passe oublié", "Indiquez votre
adresse email, …", "Envoyer le lien de réinitialisation", "Réinitialiser le mot
de passe" ×2, "Confirmer le mot de passe"), although both screens already read
the rest of their copy through `useSiteT()`. In en / ar these strings stay
French. Fix: add the six strings to `i18n/translations.js` (fr / en / ar,
`auth.forgot.*` / `auth.reset.*`) and read them through `t`. Left untouched by
the redesign (copy is untouchable, Autonomous Run §1).

## 1. Column resize and reorder

Lets operators drag column edges to change widths, and drag headers to change
column order, in every table built on the shared table primitive (redesign
phase 5). The state is per table, keyed the same way as the column-visibility
setting the redesign adds. It lives in `localStorage` first, and moves to a
per-user server setting if operators need it on several machines. It needs
pointer and keyboard interaction (arrow keys on a focused header), a
minimum-width rule per column type (identifier, numeric, status), and a "reset
layout" action. It also has to work with the pinned identifier column and with
RTL, where dragging is mirrored. No backend work unless the per-user setting
is chosen.

## 2. Saved views / segments

Named, reusable filter sets per list page, for example "Risque de rupture —
Zone A" on `/stock`. Today, filters are already applied server-side through
`router.get(route(...), filters)` and reflected in the URL, so a view can
already be shared by copying the link. A saved view would store that query
string under a name. That needs a `saved_views` table (user, company, route
name, name, query), a controller that validates and writes it through a
service, and a view switcher in the secondary toolbar, which passes the saved
views as an Inertia prop to each list page. Open question: personal views only,
or views shared at company level.

## 3. Global search grouped by entity

The TopBar search field exists, and Ctrl/⌘ K focuses it, but typing in it does
nothing. The feature would search products, suppliers, customers, deliveries,
purchase orders, vehicles and storage zones, and group the results by entity
type, each result linking to its existing page. With no API layer allowed, it
works as an Inertia partial reload: a `search` query parameter on a shared
route, answered by a `GlobalSearchService` in `app/Services` and returned
through `router.reload({ only: ['searchResults'] })` with debouncing.
Scoping by company, ranking, and a result limit per group are service rules,
each with its own test.

## 4. Notification centre

Today the bell in the TopBar shows the `unreadAlertsCount` shared prop and
navigates to `/alertes` (the alerts journal). A notification centre would open
a panel instead, with recent alerts grouped by day, read and unread shown by
font weight plus a dot, and "mark as read" / "mark all as read" actions. The
data would come as a deferred shared prop (latest N alerts for the user's
company), and the actions would be `router.post` mutations through the
existing alert status logic, followed by `router.reload({ only:
['unreadAlertsCount', 'recentAlerts'] })`. The `/alertes` page stays the full
history. Open question: which alert levels belong in the panel versus only in
the journal.

- **Landing RTL arrows** — `ArrowRight` in the Ambition journey and CTAs points the wrong way in ar. A one-class fix (`rtl:-scale-x-100`), deferred because it changes an icon's meaning in RTL, which needs a product call.
