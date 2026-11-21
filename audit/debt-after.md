# Design debt — after

- label: after
- command: node audit/scripts/measure-debt.mjs --label after
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: 5412f1c9e53408ccadf2c096a5db4a44327b3e5d
- excluded (landing): 
- excluded (dead code): components/dashboard/, components/logistics-dashboard/pages/
- exclusion list defined in: audit/scripts/scope.mjs
- files measured: in scope 103 (categories app + data), excluded 24 (landing + dead code); i18n/** not measured (copy, not presentation)

## Acceptance table

| Metric | Phase 1 (context, all JSX) | In scope | Excluded | Target |
|---|---|---|---|---|
| Font sizes (distinct) | 16 | 15 | 6 | 6 |
| Border radii (distinct) | 9 | 9 | 4 | 3 (4 / 6 / 8 px) |
| `rounded-full` | 184 | 41 | 43 | avatars and status dots only |
| `rounded-2xl` | 101 | 7 | 24 | 0 |
| `rounded-xl` | 61 | 8 | 14 | 0 |
| Grey shades (distinct colour values) | 34 ¹ | 36 | 17 | 11 neutral token steps |
| Hues (distinct families) | — | 6 | 5 | 1 accent + 5 semantic |
| Hues (distinct shade values) | 69 ¹ | 35 | 48 | — |
| Hex colours in JS/JSX | 19 | 3 | 0 | 0 |
| Hex colours in app.blade.php | — | 0 | — | 0 |
| Inline `style={…}` | 23 | 9 | 5 | 0 except runtime-computed (listed) |
| Arbitrary px values (distinct) | 19 | 3 | 3 | 0 |
| Arbitrary px values (occurrences) | — | 5 | 22 | 0 |
| Shadow utilities (occurrences) | 75 ² | 27 | 25 | overlays and sticky headers only |
| Shadow utilities (distinct) | — | 10 | 3 | 2 tokens |
| Blur utilities | 9 ² | 3 | 0 | 0 |
| Gradients | 7 ² | 4 | 1 | 0 (landing excluded) |
| Hover lift (`hover:-translate-*`) | 6 | 0 | 0 | 0 |
| App shell copies (files importing SidebarNav) | 20 | 1 | 0 | 1 shared AppLayout |
| Local colour maps (status / level / tone, any name) | per page | 0 | 16 | 0 outside the shared status module |
| `<table>` elements | 34 ² | 2 | 12 | all via shared table primitives |
| Primary button class strings (accent bg + white text) | ~95 ³ | 12 | 5 | 1 Button primitive |

¹ Phase 1 counted `prefix-colour` pairs (`text-slate-500` and `bg-slate-500` as two); this table counts distinct colour values regardless of utility prefix, which is what the token-step target means.  
² Phase 1 used a regex over raw source text, including comments and docblocks; these counts read string contents only.  
³ Phase 1 counted every `bg-brand-600`; this counts strings that carry an accent background (`bg-brand-600` or the `bg-accent` token) together with white text (`text-white` or `text-accent-fg`).

Additional metrics (no Phase 1 figure):

| Metric | In scope | Excluded | Target |
|---|---|---|---|
| Off-scale spacing utilities (occurrences) | 48 | 103 | 0 (4px scale) |
| Off-scale spacing utilities (distinct) | 21 | 10 | 0 |
| Numeric `fontSize` props (charts, distinct) | 2 | 0 | within the 6 type sizes |
| framer-motion imports | 9 | 12 | 0 in scope; landing keeps it |

## Definitions

- **Font sizes**: base class matching `text-(xs|sm|base|lg|xl|2xl…9xl|[Npx|rem|em])` or a redesign type token `text-(label|meta|body|heading|title|display)`.
- **Radii**: `rounded`, `rounded-{side}`, `rounded-{size}`; distinct by size (`DEFAULT` = bare `rounded`).
- **Grey / hue**: colour utilities (`text`, `bg`, `border*`, `ring*`, `divide`, `fill`, `stroke`, `outline`, `placeholder`, `from/via/to`, `decoration`, `accent`, `caret`, `shadow`) by colour value incl. alpha. Greys: slate, gray, zinc, neutral, stone, navy, ink, white, black, plus the redesign neutral tokens (canvas, surface, raised, hover, pressed, line-subtle, line, line-strong, fg-muted, fg-secondary, fg). Hues: the Tailwind hue families plus `brand`, plus the redesign tone tokens (accent, success, warning, danger, info and their -subtle/-line/-hover/-fg/-text variants), each tone counted as one family.
- **Hex**: `#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa` inside string contents.
- **Shadow / blur / gradient / hover lift**: base classes `shadow*` and `drop-shadow*`; `blur*` and `backdrop-blur*`; `bg-gradient|linear|radial|conic-*` plus CSS `*-gradient(` in strings; `-translate-x|y-*` under any `hover` variant.
- **Local colour maps**: any `const x = { … }` object literal (any name, any scope) in which ≥2 values carry a hue colour class (`bg|text|border|ring|fill|stroke|from|to-<hue>-<n>`). Detected by content, not name, so `dotClass` / `levelClass` count like `statusStyles`. Listed below.
- **Off-scale spacing**: padding/margin/gap/space/inset utilities whose step is not one of 0, 1, 2, 3, 4, 5, 6, 8, 10, 12 (×4px) or is `px`.

## In-scope detail

**Font sizes:** `text-body` 134 · `text-meta` 111 · `text-label` 71 · `text-heading` 42 · `text-sm` 27 · `text-xs` 12 · `text-display` 10 · `text-title` 6 · `text-lg` 5 · `text-[11px]` 3 · `text-4xl` 3 · `text-base` 3 · `text-3xl` 2 · `text-[9px]` 1 · `text-5xl` 1

**Radii:** `sm` 88 · `md` 72 · `full` 41 · `xl` 8 · `2xl` 7 · `lg` 4 · `[2rem]` 1 · `3xl` 1 · `none` 1

**Grey values:** `fg-muted` 237 · `fg` 166 · `line` 92 · `surface` 86 · `fg-secondary` 84 · `white` 54 · `hover` 51 · `line-strong` 37 · `line-subtle` 36 · `slate-200` 36 · `white/10` 31 · `ink-900` 22 · `slate-300` 20 · `raised` 18 · `slate-600` 17 · `navy-950` 13 · `slate-500` 13 · `canvas` 10 · `slate-400` 9 · `slate-50` 9 · `black` 7 · `navy-900` 6 · `pressed` 6 · `white/15` 6 · `navy-800` 5 · `white/5` 5 · `slate-700` 4 · `white/90` 4 · `navy-900/90` 3 · `slate-100` 2 · `slate-200/70` 2 · `white/[0.06]` 2 · `canvas/10` 1 · `canvas/40` 1 · `navy-950/90` 1 · `white/[0.03]` 1

**Hue families:** `brand` 102 · `danger` 98 · `accent` 88 · `success` 20 · `warning` 20 · `info` 12

**Hue values:** `danger` 84 · `accent` 40 · `brand-600` 34 · `accent-text` 33 · `brand-400` 22 · `success` 14 · `warning` 14 · `accent-subtle` 10 · `danger-subtle` 9 · `brand-300` 7 · `brand-50` 7 · `brand-500` 6 · `info` 6 · `danger-line` 5 · `accent-fg` 4 · `brand-100` 4 · `brand-600/15` 4 · `info-subtle` 4 · `success-subtle` 4 · `warning-subtle` 4 · `brand-400/40` 3 · `brand-600/20` 3 · `brand-200` 2 · `brand-400/30` 2 · `brand-500/10` 2 · `info-line` 2 · `success-line` 2 · `warning-line` 2 · `accent-hover` 1 · `brand-100/50` 1 · `brand-500/20` 1 · `brand-500/30` 1 · `brand-500/40` 1 · `brand-600/40` 1 · `brand-700` 1

**Arbitrary px:** `[11px]` 3 · `[13px]` 1 · `[9px]` 1

**Off-scale spacing:** `py-24` 13 · `mt-14` 8 · `gap-16` 4 · `mt-16` 4 · `gap-1.5` 2 · `gap-px` 2 · `bottom-7` 1 · `left-24` 1 · `mb-px` 1 · `mt-0.5` 1 · `mt-20` 1 · `pb-16` 1 · `pb-20` 1 · `pt-24` 1 · `pt-40` 1 · `py-1.5` 1 · `py-2.5` 1 · `py-3.5` 1 · `right-7` 1 · `space-y-px` 1 · `top-24` 1

**Chart fontSize values:** `11` 1 · `3.2` 1

**Hex sites:**

- `components/HeroGraphic.jsx:89 #3b7dfa`
- `components/HeroGraphic.jsx:96 #3b7dfa`
- `data/dashboardData.js:112 #1e40af`

**Inline style sites:**

- `Pages/Analyses.jsx:149`
- `Pages/Imports/Progress.jsx:76`
- `Pages/Parametres.jsx:86`
- `Pages/Roi.jsx:137`
- `components/AIAgents.jsx:78`
- `components/HeroGraphic.jsx:104`
- `components/Vision.jsx:78`
- `components/ui/table/DataTable.jsx:356`
- `components/ui/table/DataTable.jsx:404`

**Local colour maps:**

- none

**App shell copies:**

- `components/layout/AppLayout.jsx`

**`<table>` per file:**

- `components/ui/table/DataTable.jsx ×1`
- `components/ui/table/Table.jsx ×1`

**framer-motion imports (in scope):**

- `components/AI.jsx`
- `components/AIAgents.jsx`
- `components/Ambition.jsx`
- `components/Hero.jsx`
- `components/HeroGraphic.jsx`
- `components/Navbar.jsx`
- `components/Reveal.jsx`
- `components/Transportation.jsx`
- `components/Vision.jsx`

## Outside resources/js

- `resources/views/app.blade.php`: hex none; font CDN none
- `resources/js/index.css`: 110 hex values (token definitions live here by design; not a target)

## Excluded detail (context only)

**Font sizes:** `text-sm` 100 · `text-xs` 51 · `text-2xl` 19 · `text-[11px]` 10 · `text-[22px]` 10 · `text-[13px]` 2

**Radii:** `full` 43 · `2xl` 24 · `xl` 14 · `lg` 11

**framer-motion imports:** 12
