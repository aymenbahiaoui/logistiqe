# Design debt — after

- label: after
- command: node audit/scripts/measure-debt.mjs --label after
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: 20e6e325b009f0458361fd8985257713570fd35f (working tree has uncommitted changes under resources/)
- excluded (landing): Pages/Welcome.jsx, components/About.jsx, components/AI.jsx, components/AIAgents.jsx, components/Ambition.jsx, components/Architecture.jsx, components/Benefits.jsx, components/BusinessModel.jsx, components/Challenge.jsx, components/Customers.jsx, components/Hero.jsx, components/HeroGraphic.jsx, components/Modules.jsx, components/Navbar.jsx, components/Partnership.jsx, components/Reveal.jsx, components/Roadmap.jsx, components/SectionHeading.jsx, components/SlideNumber.jsx, components/Transportation.jsx, components/Vision.jsx
- excluded (dead code): components/dashboard/, components/logistics-dashboard/pages/
- exclusion list defined in: audit/scripts/scope.mjs
- files measured: in scope 82 (categories app + data), excluded 45 (landing + dead code); i18n/** not measured (copy, not presentation)

## Acceptance table

| Metric | Phase 1 (context, all JSX) | In scope | Excluded | Target |
|---|---|---|---|---|
| Font sizes (distinct) | 16 | 16 | 12 | 6 |
| Border radii (distinct) | 9 | 9 | 7 | 3 (4 / 6 / 8 px) |
| `rounded-full` | 184 | 65 | 71 | avatars and status dots only |
| `rounded-2xl` | 101 | 38 | 31 | 0 |
| `rounded-xl` | 61 | 29 | 22 | 0 |
| Grey shades (distinct colour values) | 34 ¹ | 31 | 25 | 11 neutral token steps |
| Hues (distinct families) | — | 10 | 5 | 1 accent + 5 semantic |
| Hues (distinct shade values) | 69 ¹ | 66 | 58 | — |
| Hex colours in JS/JSX | 19 | 1 | 2 | 0 |
| Hex colours in app.blade.php | — | 0 | — | 0 |
| Inline `style={…}` | 23 | 6 | 8 | 0 except runtime-computed (listed) |
| Arbitrary px values (distinct) | 19 | 6 | 4 | 0 |
| Arbitrary px values (occurrences) | — | 98 | 27 | 0 |
| Shadow utilities (occurrences) | 75 ² | 13 | 43 | overlays and sticky headers only |
| Shadow utilities (distinct) | — | 4 | 8 | 2 tokens |
| Blur utilities | 9 ² | 4 | 3 | 0 |
| Gradients | 7 ² | 0 | 5 | 0 (landing excluded) |
| Hover lift (`hover:-translate-*`) | 6 | 3 | 0 | 0 |
| App shell copies (files importing SidebarNav) | 20 | 1 | 0 | 1 shared AppLayout |
| Local colour maps (status / level / tone, any name) | per page | 0 | 16 | 0 outside the shared status module |
| `<table>` elements | 34 ² | 15 | 12 | all via shared table primitives |
| Primary button class strings (accent bg + white text) | ~95 ³ | 29 | 13 | 1 Button primitive |

¹ Phase 1 counted `prefix-colour` pairs (`text-slate-500` and `bg-slate-500` as two); this table counts distinct colour values regardless of utility prefix, which is what the token-step target means.  
² Phase 1 used a regex over raw source text, including comments and docblocks; these counts read string contents only.  
³ Phase 1 counted every `bg-brand-600`; this counts strings that carry an accent background (`bg-brand-600` or the `bg-accent` token) together with white text (`text-white` or `text-accent-fg`).

Additional metrics (no Phase 1 figure):

| Metric | In scope | Excluded | Target |
|---|---|---|---|
| Off-scale spacing utilities (occurrences) | 170 | 147 | 0 (4px scale) |
| Off-scale spacing utilities (distinct) | 23 | 24 | 0 |
| Numeric `fontSize` props (charts, distinct) | 1 | 1 | within the 6 type sizes |
| framer-motion imports | 1 | 21 | 0 in scope; landing keeps it |

## Definitions

- **Font sizes**: base class matching `text-(xs|sm|base|lg|xl|2xl…9xl|[Npx|rem|em])` or a redesign type token `text-(label|meta|body|heading|title|display)`.
- **Radii**: `rounded`, `rounded-{side}`, `rounded-{size}`; distinct by size (`DEFAULT` = bare `rounded`).
- **Grey / hue**: colour utilities (`text`, `bg`, `border*`, `ring*`, `divide`, `fill`, `stroke`, `outline`, `placeholder`, `from/via/to`, `decoration`, `accent`, `caret`, `shadow`) by colour value incl. alpha. Greys: slate, gray, zinc, neutral, stone, navy, ink, white, black, plus the redesign neutral tokens (canvas, surface, raised, hover, pressed, line-subtle, line, line-strong, fg-muted, fg-secondary, fg). Hues: the Tailwind hue families plus `brand`, plus the redesign tone tokens (accent, success, warning, danger, info and their -subtle/-line/-hover/-fg/-text variants), each tone counted as one family.
- **Hex**: `#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa` inside string contents.
- **Shadow / blur / gradient / hover lift**: base classes `shadow*` and `drop-shadow*`; `blur*` and `backdrop-blur*`; `bg-gradient|linear|radial|conic-*` plus CSS `*-gradient(` in strings; `-translate-x|y-*` under any `hover` variant.
- **Local colour maps**: any `const x = { … }` object literal (any name, any scope) in which ≥2 values carry a hue colour class (`bg|text|border|ring|fill|stroke|from|to-<hue>-<n>`). Detected by content, not name, so `dotClass` / `levelClass` count like `statusStyles`. Listed below.
- **Off-scale spacing**: padding/margin/gap/space/inset utilities whose step is not one of 0, 1, 2, 3, 4, 5, 6, 8, 10, 12 (×4px) or is `px`.

## In-scope detail

**Font sizes:** `text-sm` 131 · `text-xs` 82 · `text-[11px]` 68 · `text-body` 57 · `text-meta` 50 · `text-label` 30 · `text-[22px]` 17 · `text-heading` 9 · `text-2xl` 8 · `text-lg` 8 · `text-[13px]` 7 · `text-3xl` 5 · `text-[12px]` 3 · `text-[10px]` 2 · `text-display` 2 · `text-title` 2

**Radii:** `full` 65 · `sm` 49 · `2xl` 38 · `xl` 29 · `md` 21 · `lg` 15 · `DEFAULT` 9 · `3xl` 2 · `none` 1

**Grey values:** `slate-400` 169 · `slate-500` 166 · `white` 164 · `slate-200` 104 · `slate-900` 96 · `white/10` 95 · `fg-muted` 94 · `fg` 73 · `white/5` 53 · `line` 49 · `slate-100` 48 · `fg-secondary` 42 · `white/[0.03]` 38 · `surface` 35 · `slate-300` 34 · `hover` 33 · `slate-50` 33 · `line-subtle` 30 · `slate-600` 26 · `slate-700` 25 · `line-strong` 19 · `raised` 14 · `white/[0.04]` 9 · `black` 8 · `navy-950` 6 · `slate-800` 4 · `white/20` 4 · `canvas` 3 · `pressed` 1 · `white/15` 1 · `white/40` 1

**Hue families:** `brand` 165 · `red` 101 · `accent` 49 · `danger` 29 · `emerald` 28 · `blue` 21 · `amber` 18 · `warning` 12 · `success` 11 · `info` 8

**Hue values:** `brand-600` 47 · `brand-400` 30 · `red-500` 30 · `brand-500` 24 · `danger` 23 · `red-600` 22 · `accent` 21 · `red-400` 21 · `brand-300` 15 · `brand-400/60` 15 · `brand-700` 10 · `accent-text` 9 · `brand-500/20` 9 · `accent-fg` 8 · `warning` 8 · `blue-800` 7 · `success` 7 · `accent-subtle` 6 · `accent-hover` 5 · `brand-500/40` 5 · `emerald-100` 5 · `emerald-300` 5 · `emerald-500/15` 5 · `emerald-700` 5 · `red-300` 5 · `red-700` 5 · `amber-400` 4 · `amber-600` 4 · `blue-400` 4 · `emerald-400` 4 · `info` 4 · `red-100` 4 · `red-500/15` 4 · `amber-500/15` 3 · `blue-800/15` 3 · `danger-line` 3 · `danger-subtle` 3 · `emerald-600` 3 · `red-50` 3 · `red-500/10` 3 · `amber-100` 2 · `amber-300` 2 · `amber-700` 2 · `blue-800/30` 2 · `blue-800/50` 2 · `blue-800/70` 2 · `brand-600/10` 2 · `brand-600/15` 2 · `info-line` 2 · `info-subtle` 2 · `red-200` 2 · `success-line` 2 · `success-subtle` 2 · `warning-line` 2 · `warning-subtle` 2 · `amber-500` 1 · `blue-900` 1 · `brand-200` 1 · `brand-400/10` 1 · `brand-50` 1 · `brand-500/10` 1 · `brand-500/15` 1 · `brand-600/20` 1 · `emerald-500` 1 · `red-500/20` 1 · `red-500/30` 1

**Arbitrary px:** `[11px]` 68 · `[22px]` 17 · `[13px]` 7 · `[12px]` 3 · `[10px]` 2 · `[420px]` 1

**Off-scale spacing:** `py-2.5` 59 · `gap-1.5` 26 · `py-1.5` 20 · `mb-1.5` 11 · `mt-0.5` 10 · `mt-1.5` 8 · `pt-0.5` 8 · `px-2.5` 5 · `ms-7` 4 · `px-1.5` 3 · `gap-0.5` 2 · `px-3.5` 2 · `space-y-1.5` 2 · `end-2.5` 1 · `gap-px` 1 · `left-24` 1 · `mb-px` 1 · `pe-16` 1 · `px-0.5` 1 · `py-0.5` 1 · `right-24` 1 · `space-y-px` 1 · `top-24` 1

**Chart fontSize values:** `11` 1

**Hex sites:**

- `data/dashboardData.js:112 #1e40af`

**Inline style sites:**

- `Pages/Analyses.jsx:149`
- `Pages/Imports/Progress.jsx:75`
- `Pages/Parametres.jsx:87`
- `Pages/Roi.jsx:124`
- `components/ui/table/DataTable.jsx:356`
- `components/ui/table/DataTable.jsx:404`

**Local colour maps:**

- none

**App shell copies:**

- `components/layout/AppLayout.jsx`

**`<table>` per file:**

- `Pages/Clients.jsx ×1`
- `Pages/FeuilleDeRoute.jsx ×1`
- `Pages/FournisseurDetail.jsx ×3`
- `Pages/Fournisseurs.jsx ×1`
- `Pages/Imports/Mapping.jsx ×1`
- `Pages/Imports/Review.jsx ×1`
- `Pages/Objectifs.jsx ×1`
- `Pages/Vehicules.jsx ×1`
- `Pages/ZonesStockage.jsx ×3`
- `components/ui/table/DataTable.jsx ×1`
- `components/ui/table/Table.jsx ×1`

**framer-motion imports (in scope):**

- `components/AuthLayout.jsx`

## Outside resources/js

- `resources/views/app.blade.php`: hex none; font CDN none
- `resources/js/index.css`: 96 hex values (token definitions live here by design; not a target)

## Excluded detail (context only)

**Font sizes:** `text-sm` 127 · `text-xs` 63 · `text-2xl` 19 · `text-[11px]` 13 · `text-[22px]` 10 · `text-lg` 5 · `text-4xl` 3 · `text-base` 3 · `text-[13px]` 2 · `text-3xl` 2 · `text-[9px]` 1 · `text-5xl` 1

**Radii:** `full` 71 · `2xl` 31 · `xl` 22 · `lg` 12 · `[2rem]` 1 · `3xl` 1 · `md` 1

**framer-motion imports:** 21
