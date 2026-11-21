# Visual risk — screens that need human eyes

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- exclusion list in force: audit/scripts/scope.mjs
- evidence produced by: `node audit/scripts/shoot.mjs --label <phase> --plan audit/scripts/shoot-plan.json` (authenticated routes) and `--plan audit/scripts/shoot-plan-public.json` (login, auth, landing). Headless Chrome on the local app (`php artisan serve`, built assets, local MySQL demo data). Credentials come from environment variables. Screenshots are written to `audit/screens/<label>/` (git-ignored: regenerate them with the commands above).
- what the harness measures per shot: screenshot, cumulative layout shift (CLS) until the network has been idle for 1.2 s, console errors and exceptions, horizontal overflow, `<html dir>`, resolved font family. Checks: Inertia scroll restoration, sidebar collapse animation, FeuilleDeRoute printed to PDF in both themes.

**Limits, stated plainly.** Headless Chrome at 1440×900 and 390×844 only. No
Safari, Firefox or real devices. No zoom levels, Windows text scaling or
high-contrast mode. A screenshot catches wrapping, clipping and overlap. It
does not catch hover and focus states (except where the harness clicks), long
real-world data, or how the screen reads to an operator. Each phase below lists
what was looked at and what still needs a person.

## Phase 2 — Tokens (font swap, forms plugin, dark default)

Screens captured: every authenticated route in fr/dark (35 shots), Stock and
Livraisons in fr and ar, light and dark, Stock at 390 px in fr and ar, Stock
in en, plus login (fr/ar, light/dark, 390 px), register, forgot/reset password,
and the landing page (fr/ar, light/dark). Compared against `audit/screens/before/`,
captured on the baseline build.

Observed:

| Screen | Observation | Severity |
|---|---|---|
| All app screens | Inter is wider than the system fallback it replaces (Inter was declared before but never loaded). Lines are a few pixels longer. | Expected |
| Stock (fr) | The KPI note "Produits classés en rotation faible (voir Paramètres)." now wraps to two lines. Card heights in the row still match. | Low: the KPI row is rebuilt in Phase 7 |
| Sidebar | "Retour sur investissement" truncates one character earlier ("Retour sur inves…"). | Low |
| Stock filters | `@tailwindcss/forms`, now loaded through `@plugin` instead of the deleted config, gives the filter `<select>`s slightly more padding. Chevrons sit on the physical right, which is wrong in Arabic. | Medium: fixed by the Select primitive (Phase 3) on each page |
| Arabic (all) | Arabic text renders in IBM Plex Sans Arabic, while digits and Latin product names stay in Inter (Western, tabular). Confirmed on Stock: `695 078 د.م.`, `34,69`. | OK |
| Arabic (all) | **Pre-existing bug fixed:** at baseline every Arabic page rendered left-to-right and then flipped, with CLS 0.91 (main area and sidebar swapping sides). The pre-paint script sets `lang`/`dir` before first paint, and CLS is now 0 on Stock and Livraisons in ar. | Fixed |
| All app screens | The first Phase 2 build showed small shifts (0.002–0.023) in the TopBar on every page when Inter swapped in after first paint. Fonts are now preloaded, and these shifts are gone. | Fixed |
| Login, register, forgot/reset | Render in Inter. No wrap or clip at 1440 or 390. The demo block shows (local environment). | OK |
| Landing (out of scope) | Renders in fr/ar, light/dark, with Inter and Plex Arabic. Gradients, grid and motion unchanged. | OK |
| Theme default | With empty storage the app now starts dark (decision §2.4). Users who already chose light keep it (same storage key). | Expected |

Pre-existing layout shifts still present (handled in their page phases):
dashboard 0.024 (deferred KPI and chart blocks), zones-stockage 0.18,
analyses 0.009, agent-demo 0.012.

Needs a person:

- Stock and Livraisons in **ar, light and dark**: overall reading and density with the new fonts.
- Login in **ar**: the eyebrow letter-spacing (`tracking-[0.2em]`) applied to Arabic text.
- Landing in **ar**: the hero heading with Plex Arabic (out of scope, but the font change reaches it).

## Imports Mapping step: not rendered locally

`/imports/6/mapping` returns a server 500 with the demo data: the seeded import's file is missing (known-debt F1). The page was restyled with the same codemods as the other three steps, but a person must upload one real file to see it.

## Error page: not reachable locally

With `APP_DEBUG=true`, Laravel renders its own debug page for 404/500, so `Pages/Error.jsx` never shows on the local app. It was restyled and builds, but a person should view it on an environment with `APP_DEBUG=false`.

## Final state (Phase 13)

Command: `node audit/scripts/shoot.mjs --label final --plan audit/scripts/shoot-plan-final.json` (62 shots) and `--plan audit/scripts/shoot-plan-public.json` (14 shots). 0 shots with a console error, layout shift or horizontal overflow; all checks passed (scroll restoration, sidebar collapse, mobile drawer, all 15 sidebar links, 25/25 focus stops with a visible ring in both themes, route sheet printed from both themes).

Still needs a person, in order of risk:

1. **Arabic, every list page:** reading density with IBM Plex Sans Arabic next to Inter figures; LTR-isolated amounts now read in written order (D62), so check it feels natural to an Arabic-speaking operator.
2. **Stock** at 1440px: truncated product / warehouse / proposal text (full text on hover, D57). Is the cut acceptable for daily use?
3. **CRUD tables:** edit/delete are icon buttons now (D65). Check that operators find them.
4. **Imports Mapping** (needs one real upload; seed data 500s, F1) and **Error page** (needs `APP_DEBUG=false`).
5. **Browsers and devices:** Safari, Firefox, a real phone and tablet; 200% zoom; Windows text scaling; a screen reader pass on Stock and Livraisons.
6. **Landing page** (out of scope) in Arabic: the font change reaches it; layout unchanged.

## Landing page (L2–L5) — screens to review by eye

- **Hero map** (`HeroGraphic.jsx`): now static. No truck animation and no pulsing chips; the vehicle sits on waypoint 4. Check it still reads as a route.
- **Section index** (`SlideNumber`): small muted numbers, bottom-end corner, `aria-hidden`. Check they do not collide with content at 390px.
- **Orbit diagram** sections: circles kept as diagram geometry; overlays and glows removed.
- **Section rhythm:** every section is `py-16` and alternates surface/raised. Light mode has the lowest contrast between bands.
- **Arabic:** heading weight comes from IBM Plex Sans Arabic; journey arrows (`ArrowRight`) do not flip in RTL (unchanged from before, logged as a candidate, not fixed).
