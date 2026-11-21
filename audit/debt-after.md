# Design debt — after

- label: after
- command: node audit/scripts/measure-debt.mjs --label after
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: e62814908f9bb8ab09af5b9a608f26fe42349fe7 (working tree has uncommitted changes under resources/)
- excluded (landing): Pages/Welcome.jsx, components/About.jsx, components/AI.jsx, components/AIAgents.jsx, components/Ambition.jsx, components/Architecture.jsx, components/Benefits.jsx, components/BusinessModel.jsx, components/Challenge.jsx, components/Customers.jsx, components/Hero.jsx, components/HeroGraphic.jsx, components/Modules.jsx, components/Navbar.jsx, components/Partnership.jsx, components/Reveal.jsx, components/Roadmap.jsx, components/SectionHeading.jsx, components/SlideNumber.jsx, components/Transportation.jsx, components/Vision.jsx
- excluded (dead code): components/dashboard/, components/logistics-dashboard/pages/
- exclusion list defined in: audit/scripts/scope.mjs
- files measured: in scope 82 (categories app + data), excluded 45 (landing + dead code); i18n/** not measured (copy, not presentation)

## Acceptance table

| Metric | Phase 1 (context, all JSX) | In scope | Excluded | Target |
|---|---|---|---|---|
| Font sizes (distinct) | 16 | 13 | 12 | 6 |
| Border radii (distinct) | 9 | 6 | 7 | 3 (4 / 6 / 8 px) |
| `rounded-full` | 184 | 18 | 71 | avatars and status dots only |
| `rounded-2xl` | 101 | 3 | 31 | 0 |
| `rounded-xl` | 61 | 0 | 22 | 0 |
| Grey shades (distinct colour values) | 34 ¹ | 26 | 25 | 11 neutral token steps |
| Hues (distinct families) | — | 9 | 5 | 1 accent + 5 semantic |
| Hues (distinct shade values) | 69 ¹ | 28 | 58 | — |
| Hex colours in JS/JSX | 19 | 1 | 2 | 0 |
| Hex colours in app.blade.php | — | 0 | — | 0 |
| Inline `style={…}` | 23 | 6 | 8 | 0 except runtime-computed (listed) |
| Arbitrary px values (distinct) | 19 | 6 | 4 | 0 |
| Arbitrary px values (occurrences) | — | 10 | 27 | 0 |
| Shadow utilities (occurrences) | 75 ² | 9 | 43 | overlays and sticky headers only |
| Shadow utilities (distinct) | — | 2 | 8 | 2 tokens |
| Blur utilities | 9 ² | 0 | 3 | 0 |
| Gradients | 7 ² | 0 | 5 | 0 (landing excluded) |
| Hover lift (`hover:-translate-*`) | 6 | 0 | 0 | 0 |
| App shell copies (files importing SidebarNav) | 20 | 1 | 0 | 1 shared AppLayout |
| Local colour maps (status / level / tone, any name) | per page | 0 | 16 | 0 outside the shared status module |
| `<table>` elements | 34 ² | 4 | 12 | all via shared table primitives |
| Primary button class strings (accent bg + white text) | ~95 ³ | 28 | 13 | 1 Button primitive |

¹ Phase 1 counted `prefix-colour` pairs (`text-slate-500` and `bg-slate-500` as two); this table counts distinct colour values regardless of utility prefix, which is what the token-step target means.  
² Phase 1 used a regex over raw source text, including comments and docblocks; these counts read string contents only.  
³ Phase 1 counted every `bg-brand-600`; this counts strings that carry an accent background (`bg-brand-600` or the `bg-accent` token) together with white text (`text-white` or `text-accent-fg`).

Additional metrics (no Phase 1 figure):

| Metric | In scope | Excluded | Target |
|---|---|---|---|
| Off-scale spacing utilities (occurrences) | 62 | 147 | 0 (4px scale) |
| Off-scale spacing utilities (distinct) | 17 | 24 | 0 |
| Numeric `fontSize` props (charts, distinct) | 1 | 1 | within the 6 type sizes |
| framer-motion imports | 0 | 21 | 0 in scope; landing keeps it |

## Definitions

- **Font sizes**: base class matching `text-(xs|sm|base|lg|xl|2xl…9xl|[Npx|rem|em])` or a redesign type token `text-(label|meta|body|heading|title|display)`.
- **Radii**: `rounded`, `rounded-{side}`, `rounded-{size}`; distinct by size (`DEFAULT` = bare `rounded`).
- **Grey / hue**: colour utilities (`text`, `bg`, `border*`, `ring*`, `divide`, `fill`, `stroke`, `outline`, `placeholder`, `from/via/to`, `decoration`, `accent`, `caret`, `shadow`) by colour value incl. alpha. Greys: slate, gray, zinc, neutral, stone, navy, ink, white, black, plus the redesign neutral tokens (canvas, surface, raised, hover, pressed, line-subtle, line, line-strong, fg-muted, fg-secondary, fg). Hues: the Tailwind hue families plus `brand`, plus the redesign tone tokens (accent, success, warning, danger, info and their -subtle/-line/-hover/-fg/-text variants), each tone counted as one family.
- **Hex**: `#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa` inside string contents.
- **Shadow / blur / gradient / hover lift**: base classes `shadow*` and `drop-shadow*`; `blur*` and `backdrop-blur*`; `bg-gradient|linear|radial|conic-*` plus CSS `*-gradient(` in strings; `-translate-x|y-*` under any `hover` variant.
- **Local colour maps**: any `const x = { … }` object literal (any name, any scope) in which ≥2 values carry a hue colour class (`bg|text|border|ring|fill|stroke|from|to-<hue>-<n>`). Detected by content, not name, so `dotClass` / `levelClass` count like `statusStyles`. Listed below.
- **Off-scale spacing**: padding/margin/gap/space/inset utilities whose step is not one of 0, 1, 2, 3, 4, 5, 6, 8, 10, 12 (×4px) or is `px`.

## In-scope detail

**Font sizes:** `text-body` 163 · `text-meta` 111 · `text-label` 69 · `text-heading` 41 · `text-display` 10 · `text-title` 8 · `text-sm` 5 · `text-[12px]` 3 · `text-[10px]` 2 · `text-[11px]` 2 · `text-xs` 2 · `text-[13px]` 1 · `text-[22px]` 1

**Radii:** `sm` 115 · `md` 67 · `full` 18 · `lg` 6 · `2xl` 3 · `none` 1

**Grey values:** `fg-muted` 231 · `fg` 173 · `surface` 92 · `line` 88 · `fg-secondary` 81 · `hover` 57 · `line-strong` 45 · `line-subtle` 36 · `raised` 16 · `slate-400` 11 · `slate-500` 11 · `white` 11 · `canvas` 8 · `black` 7 · `white/10` 7 · `pressed` 6 · `slate-200` 6 · `white/5` 5 · `slate-100` 4 · `slate-900` 4 · `slate-50` 2 · `slate-700` 2 · `slate-300` 1 · `slate-600` 1 · `white/[0.03]` 1 · `white/40` 1

**Hue families:** `accent` 155 · `danger` 97 · `warning` 20 · `success` 19 · `info` 12 · `blue` 7 · `brand` 7 · `emerald` 2 · `red` 1

**Hue values:** `danger` 83 · `accent` 63 · `accent-text` 31 · `accent-fg` 28 · `accent-hover` 25 · `warning` 14 · `success` 13 · `danger-subtle` 9 · `accent-subtle` 8 · `info` 6 · `danger-line` 5 · `brand-500/40` 4 · `info-subtle` 4 · `success-subtle` 4 · `warning-subtle` 4 · `blue-800` 3 · `blue-400` 2 · `info-line` 2 · `success-line` 2 · `warning-line` 2 · `blue-800/15` 1 · `blue-900` 1 · `brand-600/10` 1 · `brand-600/15` 1 · `brand-700` 1 · `emerald-400` 1 · `emerald-500` 1 · `red-600` 1

**Arbitrary px:** `[12px]` 3 · `[10px]` 2 · `[11px]` 2 · `[13px]` 1 · `[22px]` 1 · `[420px]` 1

**Off-scale spacing:** `gap-1.5` 28 · `mt-0.5` 8 · `ms-7` 4 · `px-1.5` 3 · `py-1.5` 3 · `gap-0.5` 2 · `gap-px` 2 · `px-3.5` 2 · `py-2.5` 2 · `end-2.5` 1 · `mb-px` 1 · `mt-1.5` 1 · `pe-16` 1 · `px-0.5` 1 · `py-0.5` 1 · `space-y-1.5` 1 · `space-y-px` 1

**Chart fontSize values:** `11` 1

**Hex sites:**

- `data/dashboardData.js:112 #1e40af`

**Inline style sites:**

- `Pages/Analyses.jsx:149`
- `Pages/Imports/Progress.jsx:75`
- `Pages/Parametres.jsx:85`
- `Pages/Roi.jsx:137`
- `components/ui/table/DataTable.jsx:356`
- `components/ui/table/DataTable.jsx:404`

**Local colour maps:**

- none

**App shell copies:**

- `components/layout/AppLayout.jsx`

**`<table>` per file:**

- `Pages/Imports/Mapping.jsx ×1`
- `Pages/Imports/Review.jsx ×1`
- `components/ui/table/DataTable.jsx ×1`
- `components/ui/table/Table.jsx ×1`

**framer-motion imports (in scope):**

- none

## Outside resources/js

- `resources/views/app.blade.php`: hex none; font CDN none
- `resources/js/index.css`: 112 hex values (token definitions live here by design; not a target)

## Excluded detail (context only)

**Font sizes:** `text-sm` 127 · `text-xs` 63 · `text-2xl` 19 · `text-[11px]` 13 · `text-[22px]` 10 · `text-lg` 5 · `text-4xl` 3 · `text-base` 3 · `text-[13px]` 2 · `text-3xl` 2 · `text-[9px]` 1 · `text-5xl` 1

**Radii:** `full` 71 · `2xl` 31 · `xl` 22 · `lg` 12 · `[2rem]` 1 · `3xl` 1 · `md` 1

**framer-motion imports:** 21
