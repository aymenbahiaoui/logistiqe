# Design debt — after

- label: after
- command: node audit/scripts/measure-debt.mjs --label after
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: ddce18015cc89a765b3b84c22bd57b01030162d5 (working tree has uncommitted changes under resources/)
- excluded (landing): Pages/Welcome.jsx, components/About.jsx, components/AI.jsx, components/AIAgents.jsx, components/Ambition.jsx, components/Architecture.jsx, components/Benefits.jsx, components/BusinessModel.jsx, components/Challenge.jsx, components/Customers.jsx, components/Hero.jsx, components/HeroGraphic.jsx, components/Modules.jsx, components/Navbar.jsx, components/Partnership.jsx, components/Reveal.jsx, components/Roadmap.jsx, components/SectionHeading.jsx, components/SlideNumber.jsx, components/Transportation.jsx, components/Vision.jsx
- excluded (dead code): components/dashboard/, components/logistics-dashboard/pages/
- exclusion list defined in: audit/scripts/scope.mjs
- files measured: in scope 82 (categories app + data), excluded 45 (landing + dead code); i18n/** not measured (copy, not presentation)

## Acceptance table

| Metric | Phase 1 (context, all JSX) | In scope | Excluded | Target |
|---|---|---|---|---|
| Font sizes (distinct) | 16 | 6 | 12 | 6 |
| Border radii (distinct) | 9 | 5 | 7 | 3 (4 / 6 / 8 px) |
| `rounded-full` | 184 | 14 | 71 | avatars and status dots only |
| `rounded-2xl` | 101 | 0 | 31 | 0 |
| `rounded-xl` | 61 | 0 | 22 | 0 |
| Grey shades (distinct colour values) | 34 ¹ | 15 | 25 | 11 neutral token steps |
| Hues (distinct families) | — | 5 | 5 | 1 accent + 5 semantic |
| Hues (distinct shade values) | 69 ¹ | 17 | 58 | — |
| Hex colours in JS/JSX | 19 | 1 | 2 | 0 |
| Hex colours in app.blade.php | — | 0 | — | 0 |
| Inline `style={…}` | 23 | 6 | 8 | 0 except runtime-computed (listed) |
| Arbitrary px values (distinct) | 19 | 0 | 4 | 0 |
| Arbitrary px values (occurrences) | — | 0 | 27 | 0 |
| Shadow utilities (occurrences) | 75 ² | 9 | 43 | overlays and sticky headers only |
| Shadow utilities (distinct) | — | 2 | 8 | 2 tokens |
| Blur utilities | 9 ² | 0 | 3 | 0 |
| Gradients | 7 ² | 0 | 5 | 0 (landing excluded) |
| Hover lift (`hover:-translate-*`) | 6 | 0 | 0 | 0 |
| App shell copies (files importing SidebarNav) | 20 | 1 | 0 | 1 shared AppLayout |
| Local colour maps (status / level / tone, any name) | per page | 0 | 16 | 0 outside the shared status module |
| `<table>` elements | 34 ² | 2 | 12 | all via shared table primitives |
| Primary button class strings (accent bg + white text) | ~95 ³ | 4 | 13 | 1 Button primitive |

¹ Phase 1 counted `prefix-colour` pairs (`text-slate-500` and `bg-slate-500` as two); this table counts distinct colour values regardless of utility prefix, which is what the token-step target means.  
² Phase 1 used a regex over raw source text, including comments and docblocks; these counts read string contents only.  
³ Phase 1 counted every `bg-brand-600`; this counts strings that carry an accent background (`bg-brand-600` or the `bg-accent` token) together with white text (`text-white` or `text-accent-fg`).

Additional metrics (no Phase 1 figure):

| Metric | In scope | Excluded | Target |
|---|---|---|---|
| Off-scale spacing utilities (occurrences) | 4 | 147 | 0 (4px scale) |
| Off-scale spacing utilities (distinct) | 3 | 24 | 0 |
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

**Font sizes:** `text-body` 134 · `text-meta` 111 · `text-label` 71 · `text-heading` 42 · `text-display` 10 · `text-title` 6

**Radii:** `sm` 88 · `md` 70 · `full` 14 · `lg` 3 · `none` 1

**Grey values:** `fg-muted` 237 · `fg` 166 · `line` 92 · `surface` 86 · `fg-secondary` 84 · `hover` 51 · `line-strong` 37 · `line-subtle` 36 · `raised` 18 · `canvas` 10 · `black` 7 · `pressed` 6 · `canvas/10` 1 · `canvas/40` 1 · `white` 1

**Hue families:** `danger` 98 · `accent` 88 · `success` 20 · `warning` 20 · `info` 12

**Hue values:** `danger` 84 · `accent` 40 · `accent-text` 33 · `success` 14 · `warning` 14 · `accent-subtle` 10 · `danger-subtle` 9 · `info` 6 · `danger-line` 5 · `accent-fg` 4 · `info-subtle` 4 · `success-subtle` 4 · `warning-subtle` 4 · `info-line` 2 · `success-line` 2 · `warning-line` 2 · `accent-hover` 1

**Arbitrary px:** none

**Off-scale spacing:** `gap-px` 2 · `mb-px` 1 · `space-y-px` 1

**Chart fontSize values:** `11` 1

**Hex sites:**

- `data/dashboardData.js:112 #1e40af`

**Inline style sites:**

- `Pages/Analyses.jsx:149`
- `Pages/Imports/Progress.jsx:76`
- `Pages/Parametres.jsx:86`
- `Pages/Roi.jsx:137`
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

- none

## Outside resources/js

- `resources/views/app.blade.php`: hex none; font CDN none
- `resources/js/index.css`: 110 hex values (token definitions live here by design; not a target)

## Excluded detail (context only)

**Font sizes:** `text-sm` 127 · `text-xs` 63 · `text-2xl` 19 · `text-[11px]` 13 · `text-[22px]` 10 · `text-lg` 5 · `text-4xl` 3 · `text-base` 3 · `text-[13px]` 2 · `text-3xl` 2 · `text-[9px]` 1 · `text-5xl` 1

**Radii:** `full` 71 · `2xl` 31 · `xl` 22 · `lg` 12 · `[2rem]` 1 · `3xl` 1 · `md` 1

**framer-motion imports:** 21
