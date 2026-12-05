# Decisions made without asking

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- exclusion list in force: audit/scripts/scope.mjs
- rule: Autonomous Run §3. Anything not on the stop list is decided, logged here with its reasoning, and the run continues.

Each entry: what was decided, why, and where it applies.

## Process and tooling

**D1 — The gate accepts a ledger of expected string diffs (`audit/expected-diffs.json`).**
The run asks for the keys-used diff to be "empty". But the authorised AppLayout
phase must remove the mobile-drawer close label (`dashboardDict.closeMenu`)
from 20 pages and add it once to the shared layout. A strict per-file diff
would make that phase red by design. The gate therefore compares the after-files
with *before + ledger*. Each ledger entry names the exact line, count, phase and
reason, and the gate enforces two rules on the ledger itself: a new
`keys-used` or `literals` line must either be an a11y addition or a *move*
(the same key or value removed elsewhere in the ledger), and dictionaries may
only gain a11y entries, never lose one. A dropped call site with no matching
ledger entry still turns the gate red. `a11y-additions.md` is regenerated from
the ledger so the two cannot drift.

**D2 — measure-debt counts the redesign tokens.**
After migration, classes such as `text-body`, `bg-surface`, `text-success` or
`bg-accent` would not match the Tailwind-palette regexes, so every metric would
fall to zero just because the names changed. The script now counts type tokens
as font sizes, neutral tokens as greys, and accent/semantic tokens as hue
families. It also adds "shadow utilities (distinct)", to measure the
"2 tokens" target. None of these names exist at the baseline, so
`debt-before.md` is numerically unchanged (checked after the change).

**D3 — The C6 gate fails closed.**
`Login.jsx` shows the demo block only when `appEnv` is present *and* not
`production`. If the shared prop is ever missing (a test harness, a future
refactor of the middleware), the credentials stay hidden rather than shown.

**D4 — The baseline moved to `01c484d`.**
The run asks for C6 on `main` and the branch rebased onto it. `BASELINE_SHA` in
`scope.mjs` now points to that commit, and every `-before` file was regenerated
there. The content diff against the files generated at 7a879d6 is 0 lines for
keys, keys-used and literals. C6 changed visibility, not copy.

**D5 — Untracked root documents stay out of git.**
`public.zip`, the three PDFs, `index.html`, `workflow.html` and
`base-de-donnees.html` were not part of the WIP commit (they are not source).
`public.zip` contains old builds with the demo credentials; see SECURITY.md.

## Phase 2 — Tokens

**D6 — Landing-only utilities keep their class names; their colours become `--landing-*` variables.**
`text-gradient` and `grid-fade` are used by landing components (and `grid-fade` by AuthLayout until Phase 11). Renaming the classes would mean editing out-of-scope landing files. They now live in a marked "landing page (out of scope)" block in index.css, coloured by `--landing-grid-line`, `--landing-gradient-from` and `--landing-gradient-to`. The legacy Tailwind colours `navy-*` / `brand-*` stay under their own names for the same reason (landing class names use them). The sweep (Phase 12) deletes every legacy item with no remaining reference. `animate-float`, `animate-spin-slow`, `ink-900`, `navy-700` and `navy-850` already have none.

**D7 — The pre-paint script also sets `<html lang dir>`.**
The baseline capture showed CLS 0.91 on every Arabic page: `LanguageContext` set `dir` in an effect, so the first paint was left-to-right and then flipped. The script that applies the theme before first paint now applies the saved language and direction too. The flip is gone (CLS 0 on Stock and Livraisons in ar).

**D8 — One preferences file, `resources/js/theme/ui-prefs.json`.**
Storage keys (`il-theme`, `il-lang`), the defaults (dark, fr) and the RTL list are read by `app.blade.php` (PHP, for the pre-paint script), `ThemeContext.jsx` and `LanguageContext.jsx`. ThemeContext's default changes from light to dark as decided (§2.4). Existing users keep their saved choice.

**D9 — Fonts are preloaded.**
With `font-display: swap`, Inter arriving after first paint reflowed the TopBar on every page (CLS 0.002–0.023). The blade template now preloads the Inter latin file, and the Arabic weights only when the page is in Arabic, using `Vite::asset()` (CSS-referenced fonts are already in the Vite manifest, so `vite.config.js` is unchanged). The font-swap shifts are gone.

**D10 — The type scale has its own utility names.**
`text-label` 11, `text-meta` 12, `text-body` 13, `text-heading` 15, `text-title` 20, `text-display` 24. Redefining Tailwind's `text-xs/sm/base/lg/xl` instead would have resized the landing page, which is out of scope.

**D11 — The semantic "neutral" state uses the neutral tokens.**
success / warning / danger / info each have text, subtle-background and line tokens. "neutral" (draft, archived, no operational state) maps to `fg-secondary` / `hover` / `line`. A sixth hue would be a second grey.

**D12 — Three token values were adjusted to pass contrast.**
`audit/scripts/contrast.mjs` failed three pairs on the first draft: light `fg-muted` on `pressed` (4.41), light `line-strong` on `canvas` (2.83) and dark `accent-hover` under white text (4.29). The values were darkened until every pair passed in both themes (`audit/contrast.md`).

**D13 — `body` paints `--canvas` everywhere, the landing page included.**
The landing root paints its own background (`bg-white dark:bg-navy-950`), so nothing visible changes there. The inline `#050b16` is gone from the blade template.

**D14 — Screenshot harness, and the local database restarted once.**
`audit/scripts/shoot.mjs` drives headless Chrome over the DevTools protocol with Node's built-in WebSocket (no dependency). During Phase 2 the local XAMPP MySQL stopped (connection refused; not caused by this work). It was restarted as a background task of this session (`mysqld --standalone`), so screenshots could continue. Killing processes by name pattern was refused by the environment, so only processes this session started are stopped.

**D15 — Screenshots are git-ignored.**
`audit/screens/` is listed in `.gitignore`: each phase writes about 50 JPEGs. visual-risk.md and VERIFICATION.md record what they showed and the command that regenerates them.


## Phase 3 — Primitives and status vocabulary

**D16 — How the 19 local colour maps were mapped.** Applied the decided table literally (emerald → success, amber → warning, red → danger, blue/cyan → info, slate → neutral), defined once in `components/ui/status.js`:
- `stock`, `purchaseOrder`, `deliveryLine`, `alertLevel`, `alertStatus`, `dlcEscalation`, `supplierLevel`: status key → tone, the previous colours carried over one for one.
- **violet** reached the UI in three places, each marking progress or an informational event, so violet → **info**: purchase order `confirmee` (Achats, FournisseurDetail), alert-feed events on the dashboard (`AlertsPanel`, server colour key), and the delivery KPI card colour. No violet meaning fell outside the vocabulary, so none was mapped to neutral for lack of a home.
- **Zone types** (réception / picking / réserve / expédition, `ZonesStockage`) are categories, not states. Giving picking the warning tone would say "picking is a risk". They render as neutral chips; the label carries the meaning.
- **Decorative maps with no meaning**: `KpiCard`, `LogisticsFlow` and `AiRecommendations` mapped every key to the same `blue-800`. They now use the accent token (KPI, flow) or neutral (recommendation tiles); the KPI row and flow are rebuilt in Phase 7. `LogisticsFlow`'s connector gradients became solid accent / line fills.
- Server-sent colour names (`color => 'violet'` etc.) stay as they are (props contract); `toneForColor()` maps them.

**D17 — `chipClass(tone)` next to `<StatusChip>`.** Pages that render a status inside an existing `<span>` call `chipClass(toneFor(domain, key))`, so Phase 3 could swap the colour source without restructuring each page before its own phase. Both produce identical classes.

**D18 — Flash messages are toasts.** `FlashBanner` keeps its name and its 12 call sites but renders through `components/ui/Toast.jsx`: bottom-end, success auto-dismisses after 4s, errors persist until dismissed, `role="status"` / `role="alert"`. The close button needed an accessible name and no existing key meant "close" (`closeMenu` = "close the menu"), so `commonDict.dismiss` (fr "Fermer", en "Close", ar "إغلاق") was added: the first a11y addition, logged in the ledger.

**D19 — The extractor no longer treats code as copy in two cases**, found when the primitives turned the gate red with false positives: (1) operands of an equality test (`status === "brouillon"`, `e.key === "Escape"`, `typeof x === "function"`) are compared, never rendered; (2) placement values such as `"bottom end"`. The before-files were regenerated on the baseline sources (tracked changes stashed). keys and keys-used: 0 changed lines. literals: 15 lines removed, every one a comparison operand (`"brouillon"` ×3, `"envoyee"` ×2, `"ignoree"`, `"gamme"` ×2, `"marque"`, `"produit"`, `"dark"` ×4, `"up"`, `"dlc"`, `"high"`, `"Enter"`, `"Escape"`, `"non_livree"`). No added line. The required-field `*` was moved to CSS (`after:content-['*']`) instead of being exempted.

**D20 — Primitive choices.** `Select` stays a native `<select>` (keyboard, screen readers and mobile pickers for free), with the chevron positioned by logical properties. Headless UI powers `Menu`, `Dialog` and `Tabs`. No custom listbox or disclosure was built: no screen needs one, and a primitive nobody uses is dead code. `Field` ties label, helper and error to the control with ids. `IconButton` takes its name from a required `aria-label`.

## Phase 4 — AppLayout

**D21 — AppLayout wraps each page; it is not an Inertia persistent layout.** Pages still remount on navigation exactly as before, so SidebarNav's collapse state (localStorage) and nav-scroll restore (`useLayoutEffect` + sessionStorage) behave as they did, untouched. A persistent layout would have changed those mechanics.

**D22 — Sidebar: full height, 248px / 56px rail.** The collapse state, its storage key and the `transition-[width]` animation are unchanged; only the widths and the styling changed. One addition: with *no saved choice*, the sidebar starts as the rail below 1440px (brief §6). A saved choice always wins. Verified: 248 → 56 → 248, animated.

**D23 — Brand and user block are defined in TopBar.jsx, rendered in the sidebar.** `Brand` and `UserMenu` are exported from TopBar.jsx, so their strings (`INTELLIGENCE`, `LOGISTIQUE`, `IC`, `t.role`, `t.logout`) keep their file attribution and the string diff stays empty. The account block moves to the sidebar foot (brief §4.1). Its logout dropdown is now a Headless UI menu (keyboard, Escape, outside click) instead of a hand-rolled click-outside listener.

**D24 — Company block in the sidebar header.** Shows `auth.company.name` and `planLabel` from the shared props (real data, no new copy). It is not a switcher: a user belongs to one company, so a switcher would be an invented feature.

**D25 — No breadcrumb, no quick-create in the top bar.** Each page already has its single 20px title, so a breadcrumb would repeat it, and no quick-create action exists in the product. The top bar carries search, language, theme, alerts, settings, date and the (mock) weather block.

**D26 — Mobile drawer on Headless UI Dialog.** Focus trap, Escape, scroll lock, backdrop click. Verified at 390px: opens with focus inside, 16 links, closes on Escape.

**D27 — Dashboard columns are scroll regions.** The dashboard had no `scroll-region`, so its scroll position was never restored. Each of its scroll containers now carries one. All other pages keep `<main scroll-region>` exactly (verified: 400px restored after a visit and back).

**D28 — Incident: `node_modules` deleted by `rebaseline.mjs`, then restored.** The first version linked the temporary worktree's `node_modules` to the project's with a Windows junction, and `git worktree remove --force` deleted the real packages through it. `npm ci` restored exactly the committed lockfile (215 packages); the gate went green again with an identical bundle. The script now unlinks the junction before removing the worktree. `rebaseline.mjs` exists because stashing tracked changes is not enough to regenerate a baseline: untracked new files and committed phases leak in. The first attempt did exactly that and was discarded.

**D29 — Rail labels use the native `title`.** The Tooltip primitive would be clipped by the nav's `overflow-x-hidden`. The previous implementation also used `title`.

**D30 — Bundle cost of Headless UI.** The installed `@headlessui/react` is now used (menus, dialogs, drawer, tabs): +87 kB raw JS in the shared AppLayout chunk, entry chunk unchanged (356 kB). No new dependency.

**D31 — Decorative motion removed from the shell.** The pinging dot on "Système opérationnel" is now a static success dot. Motion is limited to 150ms hover/open transitions and the sidebar width.

**D32 — Print is always on white.** `html, body` are forced white in `@media print`. Without it, the dark theme printed the route sheet on a dark page below the content (seen in the Phase 4 print check, fixed in the same phase).

**D33 — Media queries are code for the extractor.** `matchMedia("(max-width: 1439px)")` turned the gate red as a "literal". Strings shaped like `(min-|max-|prefers-…: value)` are now code. `rebaseline.mjs` re-read the baseline commit: one line removed from literals-before (`"(prefers-color-scheme: dark)"` in ThemeContext), nothing else.

## Phase 5 — Table system

**D34 — Density is one preference; column visibility is per table.** An operator who wants compact rows wants them everywhere (`table-density` key). Which columns matter differs per screen (`table-columns:<tableId>`). Both live in localStorage only, as decided.

**D35 — Cards or table, never both in the DOM.** Below 768px the DataTable renders stacked record cards with *every* visible column (no data hidden without a way to reach it). The choice comes from a media query read synchronously at first render, so there is no layout shift and no duplicated DOM. Card labels use the column's header value, so no new copy.

**D36 — Virtualisation: desktop, fixed row height, past 100 rows.** Rows render at exactly 40px / 32px with cells kept on one line, and spacer rows (the only runtime inline `style` heights) stand in for off-screen rows. Below 100 rows nothing changes.

**D37 — Sorting is client-side and opt-in per column (`sortValue`).** It reorders the rows already loaded and never asks the server for anything. A page enables it only for columns where its whole dataset is in the props; this is checked page by page in Phase 8.

**D38 — Row selection and the bulk-action bar are built but enabled nowhere.** No bulk mutation exists in the product. Checkboxes with no action behind them would be the kind of inert UI commit `24f55ea` ("remove UI actions that claimed effects they did not have") removed. A page turns it on by passing `selectable` and a `bulkBar` with a real action.

**D39 — The error state needs a page to have an error.** Inertia pages receive their rows as props; a failed visit is handled by Inertia's error response, not by the table. DataTable renders an `error` node (with the page's retry action) when given one. No page has a reachable error path today, so none is wired and no copy was invented for it.

**D40 — No page-level sticky secondary toolbar.** The table scrolls inside its panel (`max-h-table`), under its sticky header, with its 44px toolbar above, so filters and controls stay in view without a page-level sticky bar.

**D41 — Exceptions get a 2px inline-start edge in the row's tone.** `rowTone(row)` marks e.g. a stock-out risk with a danger edge on the identifier cell (logical border, mirrors in RTL). Visible in a 200-row scan without turning the table into a traffic light; the status chip still carries the word.

**D42 — Three a11y strings for the table controls.** `commonDict.compactView`, `visibleColumns` and `rowActions` (fr/en/ar) name the icon-only density toggle, column menu and row menu. They are logged in the ledger as a11y additions.

## Phase 6 — Chart system

**D43 — One Recharts theme, kept out of the chart library's chunk.** `components/charts/chartTheme.js` holds plain values (series colours, grid, axis, cursor, tooltip classes) and never imports recharts, so pages and skeletons can use it without bundling the library. Colours are `var(--chart-n)` tokens set on SVG attributes, so charts follow the theme without re-rendering. The gate's bundle check still passes: no page or entry chunk reaches Recharts statically.

**D44 — Legend chips above the plot, clickable.** Each chip is a button (`aria-pressed`) that hides or shows its series. The legend row has a fixed 24px height and the plot a fixed 224px, matching the skeletons, so no shift.

**D45 — Units and time ranges only where the copy has them.** ForecastChart's title already carries its range ("prochaines 4 semaines"). DemandChart and the stock donut have no unit or range in their dictionaries, and inventing one is forbidden, so their headers show the existing title only. Listed in VERIFICATION.md.

**D46 — Instant render.** Animations are off on every series, tooltip included. Line dots are removed (a dot appears on hover via `activeDot`).

**D47 — Sizes on the 4px scale.** Plot height 230 → 224px; donut 170 → 176px. Each skeleton changed with its chart.

**D48 — Y-axis labels no longer clipped.** The inherited `left: -12` margin with a 36px axis cut the first digit of three-digit labels ("250" read "!50", seen in the Phase 6 screenshot). Margin 0, axis width 44px.

**D49 — Series styling.** DemandChart: actual sales on chart-1 (solid), AI forecast on chart-2 (dashed). The `strokeDasharray="5 4"` value is kept byte for byte because the extractor counts it as a literal. ForecastChart: forecast demand on chart-1, estimated sales on chart-5 (slate). The pairs differ in hue and lightness, and the forecast also by dash.

**D50 — Donut colours by position.** The mock dataset carries its own hex/rgba colours. The chart now takes the palette by segment order and ignores them; the data itself is untouched (known-debt A1).

## Phase 7 — Dashboard

**D51 — The KPI cards became one KPI row.** `KpiRow` is one bordered container with 1px dividers (`gap-px` over the line colour, which works in both directions and when the row wraps). Each `KpiCard` cell has an 11px uppercase label, a 24px tabular value, the delta with direction on its own line, and the note clamped to two lines (full text in `title`). Halo, blur, top bar, icon tile and hover lift are gone. The delta first shared the value's line, but in the narrow 1440px layout the value got truncated (`… 113` in Arabic). A truncated figure is unacceptable, so the delta moved under it. The cell height is fixed, and `KpiCardSkeleton` is the identical box. Dashboard CLS went from 0.024 to **0** in fr/ar, dark/light, 390/1440/1600px.

**D52 — The AI narrative has a fixed three-line slot.** The deferred narrative arriving under the title pushed the KPI row down. Its slot is now 60px, the text clamped to three lines with the full text in `title`. This trades a little visible text on narrow screens for zero layout shift; the full narrative stays reachable on hover.

**D53 — Small widget tables use a light Table primitive.** TopProducts and SupplierTable are fixed five-row widgets. They render through `components/ui/table/Table.jsx` (the same header, border, hover and number rules), not the full DataTable, whose toolbar, density and column menu would be noise in a widget.

**D54 — Mock panels restyled as found.** All nine keep their mock sources (known-debt A1–A9). Their "Voir tout" links point to `#`; they were kept (wiring them would be a behaviour change) and logged as known-debt E1.

**D55 — Decorative tiles removed, meaningful icons kept.** Removed: the SKU-initials badge (TopProducts), the round icon tiles (recommendations, shipments) and the KPI icon tiles. Kept as a plain 16px icon, coloured by the status vocabulary: the alert-type icon in the alerts feed.

**D56 — Alert rows are one line each, full text on hover.** The title and detail lines are truncated with `title` attributes, so the three rows have a fixed height and the Deferred fallback (same structure) reserves exactly their space.

## Phase 8 — List pages

**D57 — Stock.** Column order SKU | Produit | Statut | Stock | Entrepôt | Proposition: the status sits next to the identity, where a scan reads it first. Sorting is on SKU, product and stock: the controller returns the whole filtered list (102 rows, the "SKU actifs" KPI), so a client sort reorders complete data. The table virtualises (over 100 rows) at a fixed row height, so product, warehouse and proposal text are width-capped and truncated, with the full text in `title`. For the proposal, `title` is copied from the rendered text at mount, so no dictionary read or literal is duplicated. "Accepter" uses a 28px `xs` button. Stock-out risk and expiring DLC rows get a danger edge, low stock a warning edge. Fixes found on screen: the forms plugin's 8px vertical padding clipped text in 32px selects (all controls are now `py-0`), and at 1440px in Arabic the proposal column ran past the panel until the caps above.

**D58 — Livraisons.** The delivery list stays a list: its copy has no column headers, and adding them would be new copy. The pool, stop and cost tables use the light Table primitive (small, per-round tables; no toolbar). Each round is a bordered sub-section: identity line, meta line (date, fill rate, picking status, last picking, estimated cost), picking and route-sheet actions, then its stop table. Row actions stay inline (move up/down as icon buttons with their existing aria-labels, then the three status actions) on one line; the reason form opens in a raised row under the stop. Literal fragments (`·` ×3, `:` ×2, `% (`, `/`, `)`) are unchanged JSX text. Raw float quantities from the server logged as known-debt D4.

**D59 — Token codemod for the remaining pages (`audit/scripts/codemod-tokens.mjs`).** Twelve-plus pages repeated the same legacy class strings (one card string 34 times, field errors 35, table headers 28). The codemod rewrites only `className` strings, `className` template text, `*Class` constants and class-string ternaries, using an explicit token map (greys to neutrals, hues to tones with violet to info, sizes to the type scale, 16/12px corners to 6px, pills to 4px, half-steps to the 4px scale, `dark:` colour variants dropped, decorative shadow/blur/gradient/lift removed). It never touches text or other attributes, so the string gate still guards copy. Each page then gets its structural pass (PageHeader, KpiRow, Panel, primitives) in its own commit.

**D60 — AlertsJournal.** One Panel: a 44px filter toolbar (status as a segmented control with `aria-pressed`; agent and level Selects; date range with the existing `→`) above the alert list. The level tone moves to a plain 16px icon; titles are neutral text and the status chip carries the word, so a long journal is not a wall of red. New and validation badges use the shared chip classes (info; success or warning). Actions use the shared button looks (sm). The `Valider` action is secondary with a success label instead of a second filled colour (one accent).

**D61 — Structural codemod (`audit/scripts/codemod-structure.mjs`).** It runs after the token codemod and fires only on exact patterns: the h1+p header becomes PageHeader, the 4-column KpiCard grid becomes KpiRow, `h2` becomes the 15px heading, raw `table/th/td` become `Table inset/Th/Td`, and the page-local `inputClass` / `primaryButtonClass` / `secondaryButtonClass` constants take the Input sm / Button sm looks. Anything else is left for the manual pass. A scoped CSS rule places native select chevrons on the inline end with end padding, in both directions.

**D62 — Arabic figures read as written.** In Arabic, the server's plain-space thousands separator let the bidi algorithm reverse digit groups (`14 446 د.م.` displayed `446 14`; KPI `695 078` displayed `078 695`). This bug predates the redesign (visible in the baseline screenshots). Inline `span.num` elements are now isolated left-to-right in RTL; cells keep their alignment. Td (numeric), DataTable numeric cells, KpiCard and RevenueKpiCard values wrap their figures in such a span. No figure, separator or currency string changed.

**D63 — Achats.** Both codemods, then the amount cell figure wrapped for D62. The order table keeps its inline lifecycle actions (send, edit price, confirm, receive, cancel). They are state-dependent and few per row, and an overflow menu would hide the next step. Reception and price forms open in rows below, as before.

**D64 — Dlc.** Both codemods; product names kept on one line; level chips from the shared vocabulary (dlcEscalation). Every table (Table and DataTable) now sets tabular figures on the whole table: Inter's `tnum` only changes digits, so text is unaffected and every column of numbers aligns.

**D65 — CRUD row actions become icon buttons (Produits, then every CRUD page).** Edit and delete, with visible labels, overflowed the action column at 1440px. They are now 32px ghost icon buttons (pencil, trash), and the existing `c.edit` / `c.delete` strings become their accessible name and tooltip through `labelProps()` (one dictionary read each, so call-site counts are unchanged). The delete button turns danger on hover. The active/inactive badge uses the shared chip (success / neutral). The wording an operator sees on hover and hears from a screen reader is the same as before; it is no longer printed in every row.

**D66 — ZonesStockage: fixed box for the deferred reimplantation list.** The pre-existing CLS of 0.18 came from the deferred reimplantation table arriving at an unknown length and pushing the warehouse-KPI panel down. Its body is now a fixed 320px with internal scroll, and the skeleton fills the same box. The KPI panel, last on the page, can grow without moving anything in view. CLS 0.18 → 0. Zone cards use neutral type chips (D16) and icon row actions (D65).

**D67 — Forecast, Analyses, Objectifs, Rapports, Roi.** Both codemods, then:
- **Objectifs:** the achievement-rate thresholds (none / under 80% / under 100% / met) stay in the page as a display rule, and the colours come from the vocabulary (neutral / danger / warning / success).
- **Analyses:** per-region bars take the categorical series palette (regions are categories). The insight tiles are 32px squares with their skeleton matched. Region amounts and shares are wrapped for D62.
- **Roi:** months are one series, so every month bar takes the first series colour, not a colour per month. The KPI row became a KpiRow with matching skeleton cells; the monthly bars sit in a fixed 224px box, and the domain block reserves its 168px. CLS 0.078 → 0.
- Progress tracks lose the pill shape (4px). Bar widths stay as runtime inline styles (listed survivors).

**D68 — A BOM in 18 commit subjects, left in place.** Commits `553aa6a` (Phase 5) to `b98a732` were written from message files created with PowerShell 5.1 `Out-File -Encoding utf8`, which prepends a byte-order mark, and git kept it as the first character of the subject (invisible in most viewers). Stripping it would mean rewriting the branch history and every SHA recorded in progress.md, so the commits are left as they are. Later commits write their message file with `[IO.File]::WriteAllText` and UTF-8 without BOM.

## Phase 9 — Detail page pattern

**D69 — FournisseurDetail sets the detail-page pattern.** (1) Header: back link, the identifier as the page title with its status chip inline, and the key-facts line (contact · payment terms). There are no primary actions: none exist for a supplier on this page. (2) A definition row: lead times and order conditions in one divided strip (`dl`/`dt`/`dd`), replacing two panels of tiles; the two existing headings become its captions. (3) Reliability: section heading, KpiRow, then the explanation (the score never stands alone). (4) Related records in Headless UI tabs: products, price trend, incidents, order history. The existing section headings became the tab labels, with item counts from the data. The order history stays a table rather than a timeline: each order has line items with ordered/received quantities, which a table compares and a timeline does not. No literal or call-site count changed. The supplier has no timeline data (events with actor and place), so no timeline was invented.

## Phase 10 — Imports, Parametres

**D70 — Imports/Progress polling, read before touching (as required).** `usePoll(2000, { only: ["dataImport"] }, { autoStart: statut === "en_cours" })` requests a partial reload of the `dataImport` prop every 2s while the import runs; an effect calls `stop()` as soon as the status leaves `en_cours`. The percentage is computed client-side from `lignes_ok` / `lignes_ko` over `rapport.total`. The hook, its options and the effect are byte for byte unchanged; only class strings changed. The progress bar animates its width over 150ms (was a 500ms all-properties transition).

**D71 — The import wizard keeps its focused standalone layout.** The four steps render outside the app shell (centred column, no sidebar), as before: it is a guided flow. Its page root takes the `app-shell` class (tokens, icon stroke). Controls take the 36px Input look, labels 13px/500; status tiles and report stats use the tones (in progress = info, done = success, failed/rejected = danger, duplicates = warning); the pulsing clock is static. A typo in the original file-input classes (`file:me-3file:rounded-full`, so the file button had no margin or radius) is fixed along the way. Parametres: plan badge on the accent, quota bars success / warning / danger by threshold, the end-support-session button as a danger-outline button.

## Phase 11 — Auth, Error, print

**D72 — AuthLayout without decoration or framer-motion.** The two animated, blurred background blobs, the grid texture, the entrance animation and the 24px-radius shadowed card are replaced by a plain canvas, the wordmark, the theme toggle and back link, and one bordered 8px card. framer-motion is no longer imported by any in-scope file (only landing components and dead code). Auth inputs take the 36px Input look; their icons moved from physical `left-3` / `pl-10` to logical `start-3` / `ps-10`. In Arabic the icon used to sit on the wrong side, a pre-existing RTL bug. Eyebrows use the label style instead of 0.2em tracking; submit buttons are 36px primary buttons with a mirrored arrow. The C6 demo block keeps its gate.

**D73 — Codemod bug found and fixed in this phase.** The token codemod's DROP rule removed every `translate` token, including the non-hover `-translate-y-1/2` that vertically centres absolutely positioned icons. Only the seven auth-input icons were hit (checked: no committed page lost a centring translate); they were re-centred, and the rule now drops only hover / group-hover translates.

**D74 — Print.** A product-wide print rule (unlayered, after `.dark`) gives the dark theme the light theme's values in print, so any page prints dark-on-white whatever the screen theme. It is unlayered because a rule inside `@layer base` loses to the unlayered `.dark` variables, which is why the first attempt printed the table dark. `@page` sets 14mm margins. The route sheet prints title, meta line and stop table only (chrome hidden by AppLayout), with no hover and no sticky header; rows avoid page breaks. Verified in Chrome's PDF output from both themes.

**D75 — Error.jsx.** The 24px-radius blurred card became the 8px bordered card; the icon tile is a 40px square; the eyebrow uses the label style. Locally, 404s are rendered by Laravel's debug page (`APP_DEBUG`), not by Error.jsx, so the screen was checked by build and code only (visual-risk.md).

## Phase 12 — Sweep

**D76 — Legacy tokens.** No in-scope code references any legacy colour or utility now (the remaining mentions are docblock comments describing the old classes). Deleted, unreferenced anywhere: `--color-navy-850`, `--color-navy-700`, `--animate-float`, `--animate-spin-slow` and the `float` keyframes. Kept, used only by the out-of-scope landing page (its class names use them): `navy-950/900/800`, `ink-900`, `brand-200…700`, `.grid-fade`, `.text-gradient` (the last two coloured by `--landing-*` variables). Last references: navy/ink/brand in the landing components (`Hero.jsx`, `Navbar.jsx`, `Ambition.jsx` …) and in dead code; grid-fade in seven landing sections; text-gradient in `Hero.jsx` and `Ambition.jsx`.

**D77 — Spacing on the 4px scale.** Every half step (`gap-1.5`, `mt-0.5`, `px-1.5`, `py-1.5`, `gap-0.5`, `end-2.5`, mostly from the Phase 3 primitives) moved to the next 4px step; `ms-7` → `ms-8`; the TopBar search end padding `pe-16` → `pe-12`. Remaining by design: `gap-px` / `space-y-px` / `mb-px`, the 1px hairline dividers of KpiRow and the definition row (borders drawn as gaps, not spacing).

**D78 — One source for the button look.** `components/ui/Button` now exports `buttonClass(variant, size)`, used by the Button component itself and by every page-local `primaryButtonClass` / `secondaryButtonClass` / `BUTTON_*` constant and inline primary-button string (auth, imports, error, CRUD headers). Strings with the accent fill + accent text: 35 → 4, the Button primitive plus three things that are not buttons (TasksPanel's checked box, MenuCheckItem's checked box, the account avatar).

**D79 — Every table through the shared primitives.** The Imports Mapping and Review tables moved to `Table/Th/Td`; the only raw `<table>` elements left are inside `Table.jsx` and `DataTable.jsx`. The structural codemod's `<th>` rule missed a header cell whose `key` came before `className`, and the gate went red on the mismatched closing tag. Fixed on the second attempt: the cell by hand, and the rule now converts any opening `<th`.

**D80 — AgentDemo and the support banner.** AgentDemo (the scripted demo page, in the sidebar but not in the Phase 8 list) received both codemods. Its transcript is a fixed 420px box, so the scripted messages arriving no longer push the suggestions down (CLS 0.013 → 0). The pinging online dot is static; the three-dot typing indicator keeps its pulse (a live status signal in the demo, disabled under reduced motion). The support-session banner is on the danger token.

## Landing redesign (requested 2026-11-21, after Phase 13)

Decisions taken by the owner: the same design system as the app; framer-motion removed (instant render, 150ms hover only); the deck numbers kept as a quiet section index.

**D81 — The landing page joins the scope.** `EXCLUDED.landing` is now empty, and `rebaseline.mjs` re-read the baseline commit with the current rules: +82 landing call sites in keys-used and their literals; keys unchanged (`translations.js` was always read). `rebaseline.mjs` now regenerates `debt-before` too. Two extractor refinements came with it, and the baseline was re-read after each: (1) a key stops before an array/string member read after it (`t.items.map(…)` reads `items`; `.map` is code), which re-keyed 18 lines without adding or dropping any; (2) dictionary arrays (`items[0]`) also define `items` for the unresolved-key self-check: 20 false `unresolved` → 0. The gate stays green: the landing copy is now guarded like the app's.

**D82 — Landing sections: tokens, no motion, flat diagrams.** `codemod-tokens.mjs` then a landing pass (`audit/scripts/codemod-landing.mjs`) removed every framer-motion prop and element and mapped the remaining legacy classes. Hand pass: label-style eyebrows; the logo rings and the clipped blue corner triangle in About removed; the empty overlays left by the grid texture removed; icon nodes of the Vision / AIAgents / Transportation diagrams and the AI / BusinessModel tiles became 6–8px-radius squares; orbit lines kept as solid 1px diagram geometry (they carry the layout of labelled nodes), dashed orbits and pulsing glows gone; section padding 96px → 64px. The gate went red twice. (1) The baseline had six CSS glow values (`0 0 40px rgba(…)`) classified as copy; the extractor now treats CSS values as code, and the baseline was re-read (−6 literal lines, nothing else). (2) A PowerShell helper unrolled single-pair edit lists and corrupted four files (single characters replaced); the build failed, the files were restored from HEAD, the codemods re-run and the edits redone with the Edit tool. Planned as four section commits, landed as one because a single codemod pass touched all fourteen sections at once.

**D83 — Landing sweep.** framer-motion is no longer imported by any built file, so it left `package.json` (runtime dependencies: `lucide-react`, `recharts`). The untouched dead code under `components/dashboard/` still imports it; those files are never imported or built, and stay as they are by rule. Legacy tokens deleted, none referenced by live code: `navy-*`, `ink-900`, `brand-*`, `.grid-fade`, `.text-gradient`, `--landing-*` (dead code uses some brand/navy classes, which now generate nothing). The last stray classes (`sm:text-lg`, `rounded-3xl`, `py-3.5`) and the two landing CTAs (`buttonClass`) were fixed. Remaining `rounded-full` on the landing: orbit circles (diagram geometry), list dots, roadmap step markers, the vehicle marker. The inline styles left are diagram-node and marker positions computed from coordinates.

## Landing revert (requested 2026-12-05)

**D84 — The landing redesign (L2–L5b) is reverted; D81–D83 stay untouched as the record of what it did.** The owner asked for the previous landing design back. The landing files had not changed between the baseline (`01c484d`) and L1, so `c42bd37` *is* the old design: the 21 landing files (`Pages/Welcome.jsx`, `Navbar`, `Hero`, `HeroGraphic`, `SectionHeading`, `SlideNumber`, `Reveal` and the fourteen sections) were restored from it and are byte-identical to it. Three shared files came back with them, because the old landing cannot render without them: `resources/js/index.css` (the four blocks L5 had deleted — `--color-navy-950/900/800`, `--color-ink-900`, `--color-brand-200…700`, the `--landing-*` variables in both themes, and `.grid-fade` / `.text-gradient`), and `package.json` / `package-lock.json` (framer-motion `^13.4.0`, which the old sections import). The whole `c42bd37..HEAD` diff on `index.css` was landing-only, so reverting that file restores those blocks and nothing else: phases 2–13 are untouched. Checked before writing, as asked: `--color-brand-*`, `--color-navy-*`, `--color-ink-*` and `--landing-*` have **no** occurrence anywhere in `resources/` (worktree or `HEAD`), so no reintroduced name collides with the current design system. The matching utility classes appear in 21 files, all inert: four are docblocks describing the old classes (`AlertsJournal.jsx:39`, `Clients.jsx:28`, `Fournisseurs.jsx:32`, `ZonesStockage.jsx:41`), the other seventeen are the dead code under `components/dashboard/` and `logistics-dashboard/pages/`, which no `import` reaches. L1 is kept: the landing stays in the audit scope (`EXCLUDED.landing` empty), so its copy is still guarded by the string gate, and restoring the baseline sources restores the baseline strings, so the `-before` files still match. `npm install` (3 packages) and `npm run build` pass; the `Welcome` chunk returns to 181.8 kB with framer-motion bundled. The gate reports keys / keys-used / literals differences, **none** of them from the landing: all 97 come from the uncommitted agent feature sitting in the worktree (`i18n/pages/aiAssist.js`, `components/agent/`, `components/ai/AiAssist.jsx`, `app.jsx`, the `mailto` on `Pages/Achats.jsx`). That feature is unrelated to this revert and was left exactly as it was.
