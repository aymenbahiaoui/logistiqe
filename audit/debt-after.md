# Design debt — after

- label: after
- command: node audit/scripts/measure-debt.mjs --label after
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: aaf65a4d6235fd6470f915dfac50a58bfdb196a7 (working tree has uncommitted changes under resources/)
- excluded (landing): Pages/Welcome.jsx, components/About.jsx, components/AI.jsx, components/AIAgents.jsx, components/Ambition.jsx, components/Architecture.jsx, components/Benefits.jsx, components/BusinessModel.jsx, components/Challenge.jsx, components/Customers.jsx, components/Hero.jsx, components/HeroGraphic.jsx, components/Modules.jsx, components/Navbar.jsx, components/Partnership.jsx, components/Reveal.jsx, components/Roadmap.jsx, components/SectionHeading.jsx, components/SlideNumber.jsx, components/Transportation.jsx, components/Vision.jsx
- excluded (dead code): components/dashboard/, components/logistics-dashboard/pages/
- exclusion list defined in: audit/scripts/scope.mjs
- files measured: in scope 78 (categories app + data), excluded 45 (landing + dead code); i18n/** not measured (copy, not presentation)

## Acceptance table

| Metric | Phase 1 (context, all JSX) | In scope | Excluded | Target |
|---|---|---|---|---|
| Font sizes (distinct) | 16 | 17 | 12 | 6 |
| Border radii (distinct) | 9 | 9 | 7 | 3 (4 / 6 / 8 px) |
| `rounded-full` | 184 | 102 | 71 | avatars and status dots only |
| `rounded-2xl` | 101 | 64 | 31 | 0 |
| `rounded-xl` | 61 | 36 | 22 | 0 |
| Grey shades (distinct colour values) | 34 ¹ | 33 | 25 | 11 neutral token steps |
| Hues (distinct families) | — | 10 | 5 | 1 accent + 5 semantic |
| Hues (distinct shade values) | 69 ¹ | 74 | 58 | — |
| Hex colours in JS/JSX | 19 | 12 | 2 | 0 |
| Hex colours in app.blade.php | — | 0 | — | 0 |
| Inline `style={…}` | 23 | 17 | 8 | 0 except runtime-computed (listed) |
| Arbitrary px values (distinct) | 19 | 12 | 4 | 0 |
| Arbitrary px values (occurrences) | — | 175 | 27 | 0 |
| Shadow utilities (occurrences) | 75 ² | 18 | 43 | overlays and sticky headers only |
| Shadow utilities (distinct) | — | 6 | 8 | 2 tokens |
| Blur utilities | 9 ² | 6 | 3 | 0 |
| Gradients | 7 ² | 0 | 5 | 0 (landing excluded) |
| Hover lift (`hover:-translate-*`) | 6 | 6 | 0 | 0 |
| App shell copies (files importing SidebarNav) | 20 | 1 | 0 | 1 shared AppLayout |
| Local colour maps (status / level / tone, any name) | per page | 0 | 16 | 0 outside the shared status module |
| `<table>` elements | 34 ² | 23 | 12 | all via shared table primitives |
| Primary button class strings (accent bg + white text) | ~95 ³ | 37 | 13 | 1 Button primitive |

¹ Phase 1 counted `prefix-colour` pairs (`text-slate-500` and `bg-slate-500` as two); this table counts distinct colour values regardless of utility prefix, which is what the token-step target means.  
² Phase 1 used a regex over raw source text, including comments and docblocks; these counts read string contents only.  
³ Phase 1 counted every `bg-brand-600`; this counts strings that carry an accent background (`bg-brand-600` or the `bg-accent` token) together with white text (`text-white` or `text-accent-fg`).

Additional metrics (no Phase 1 figure):

| Metric | In scope | Excluded | Target |
|---|---|---|---|
| Off-scale spacing utilities (occurrences) | 239 | 147 | 0 (4px scale) |
| Off-scale spacing utilities (distinct) | 20 | 24 | 0 |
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

**Font sizes:** `text-sm` 178 · `text-xs` 129 · `text-[11px]` 117 · `text-body` 24 · `text-[22px]` 23 · `text-meta` 13 · `text-[13px]` 12 · `text-label` 12 · `text-2xl` 10 · `text-lg` 9 · `text-[10px]` 8 · `text-3xl` 5 · `text-[12px]` 3 · `text-heading` 2 · `text-[15px]` 1 · `text-[26px]` 1 · `text-title` 1

**Radii:** `full` 102 · `2xl` 64 · `xl` 36 · `lg` 34 · `sm` 30 · `DEFAULT` 27 · `md` 5 · `3xl` 2 · `none` 1

**Grey values:** `slate-400` 265 · `slate-500` 262 · `white` 252 · `slate-200` 190 · `white/10` 163 · `slate-900` 139 · `white/5` 86 · `slate-100` 79 · `white/[0.03]` 64 · `slate-300` 56 · `slate-50` 47 · `slate-700` 44 · `slate-600` 43 · `fg` 36 · `fg-muted` 35 · `line` 26 · `hover` 20 · `fg-secondary` 16 · `white/[0.04]` 16 · `surface` 14 · `line-subtle` 13 · `raised` 10 · `white/20` 9 · `black` 8 · `slate-800` 8 · `line-strong` 6 · `navy-950` 6 · `canvas` 3 · `navy-800` 2 · `navy-900` 2 · `pressed` 1 · `white/15` 1 · `white/40` 1

**Hue families:** `brand` 240 · `red` 118 · `emerald` 42 · `blue` 37 · `amber` 30 · `accent` 27 · `danger` 17 · `info` 8 · `success` 8 · `warning` 8

**Hue values:** `brand-600` 74 · `brand-400` 45 · `red-500` 42 · `brand-500` 34 · `red-600` 24 · `red-400` 23 · `brand-300` 20 · `brand-400/60` 20 · `brand-700` 17 · `accent` 11 · `blue-800` 11 · `danger` 11 · `brand-500/20` 9 · `amber-400` 7 · `amber-600` 7 · `blue-400` 7 · `brand-600/15` 7 · `emerald-100` 7 · `emerald-300` 7 · `emerald-500/15` 7 · `emerald-700` 7 · `accent-text` 6 · `brand-500/40` 6 · `emerald-400` 6 · `emerald-600` 6 · `accent-subtle` 5 · `red-300` 5 · `red-500/15` 5 · `red-700` 5 · `amber-500/15` 4 · `info` 4 · `red-100` 4 · `success` 4 · `warning` 4 · `accent-fg` 3 · `amber-100` 3 · `amber-300` 3 · `amber-700` 3 · `blue-800/15` 3 · `blue-800/50` 3 · `danger-line` 3 · `danger-subtle` 3 · `red-50` 3 · `red-500/10` 3 · `blue-400/40` 2 · `blue-800/10` 2 · `blue-800/30` 2 · `blue-800/40` 2 · `blue-800/70` 2 · `brand-600/10` 2 · `emerald-500` 2 · `info-line` 2 · `info-subtle` 2 · `red-200` 2 · `success-line` 2 · `success-subtle` 2 · `warning-line` 2 · `warning-subtle` 2 · `accent-hover` 1 · `accent/20` 1 · `amber-500` 1 · `amber-500/[0.06]` 1 · `amber-500/25` 1 · `blue-400/20` 1 · `blue-800/20` 1 · `blue-900` 1 · `brand-200` 1 · `brand-400/10` 1 · `brand-50` 1 · `brand-500/10` 1 · `brand-500/15` 1 · `brand-600/20` 1 · `red-500/20` 1 · `red-500/30` 1

**Arbitrary px:** `[11px]` 117 · `[22px]` 23 · `[13px]` 12 · `[10px]` 8 · `[170px]` 4 · `[12px]` 3 · `[140px]` 2 · `[3px]` 2 · `[15px]` 1 · `[26px]` 1 · `[280px]` 1 · `[420px]` 1

**Off-scale spacing:** `py-2.5` 103 · `py-1.5` 38 · `gap-1.5` 27 · `mb-1.5` 13 · `mt-0.5` 10 · `pt-0.5` 10 · `mt-1.5` 9 · `px-2.5` 7 · `py-0.5` 5 · `space-y-1.5` 4 · `px-1.5` 3 · `px-3.5` 2 · `end-2.5` 1 · `left-24` 1 · `mb-px` 1 · `pe-16` 1 · `px-0.5` 1 · `right-24` 1 · `space-y-px` 1 · `top-24` 1

**Chart fontSize values:** `11` 4

**Hex sites:**

- `components/logistics-dashboard/DemandChart.jsx:101 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:102 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:132 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:134 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:142 #1e40af`
- `components/logistics-dashboard/DemandChart.jsx:145 #1e40af`
- `components/logistics-dashboard/ForecastChart.jsx:72 #2563eb`
- `components/logistics-dashboard/ForecastChart.jsx:73 #1e40af`
- `components/logistics-dashboard/RevenueSparkline.jsx:18 #1e40af`
- `components/logistics-dashboard/RevenueSparkline.jsx:19 #1e40af`
- `components/logistics-dashboard/RevenueSparkline.jsx:25 #1e40af`
- `data/dashboardData.js:112 #1e40af`

**Inline style sites:**

- `Pages/Analyses.jsx:149`
- `Pages/Imports/Progress.jsx:75`
- `Pages/Parametres.jsx:87`
- `Pages/Roi.jsx:124`
- `components/logistics-dashboard/ChartSkeletons.jsx:26`
- `components/logistics-dashboard/ChartSkeletons.jsx:47`
- `components/logistics-dashboard/DemandChart.jsx:23`
- `components/logistics-dashboard/DemandChart.jsx:96`
- `components/logistics-dashboard/ForecastChart.jsx:19`
- `components/logistics-dashboard/ForecastChart.jsx:49`
- `components/logistics-dashboard/LogisticsFlow.jsx:26`
- `components/logistics-dashboard/LogisticsFlow.jsx:42`
- `components/logistics-dashboard/LogisticsFlow.jsx:54`
- `components/logistics-dashboard/LogisticsFlow.jsx:61`
- `components/logistics-dashboard/StockDonut.jsx:41`
- `components/ui/table/DataTable.jsx:356`
- `components/ui/table/DataTable.jsx:404`

**Local colour maps:**

- none

**App shell copies:**

- `components/layout/AppLayout.jsx`

**`<table>` per file:**

- `Pages/Achats.jsx ×1`
- `Pages/Clients.jsx ×1`
- `Pages/Dlc.jsx ×1`
- `Pages/FeuilleDeRoute.jsx ×1`
- `Pages/FournisseurDetail.jsx ×3`
- `Pages/Fournisseurs.jsx ×1`
- `Pages/Imports/Mapping.jsx ×1`
- `Pages/Imports/Review.jsx ×1`
- `Pages/Livraisons.jsx ×3`
- `Pages/Objectifs.jsx ×1`
- `Pages/Produits.jsx ×1`
- `Pages/Stock.jsx ×1`
- `Pages/Vehicules.jsx ×1`
- `Pages/ZonesStockage.jsx ×3`
- `components/logistics-dashboard/SupplierTable.jsx ×1`
- `components/logistics-dashboard/TopProducts.jsx ×1`
- `components/ui/table/DataTable.jsx ×1`

**framer-motion imports (in scope):**

- `components/AuthLayout.jsx`

## Outside resources/js

- `resources/views/app.blade.php`: hex none; font CDN none
- `resources/js/index.css`: 96 hex values (token definitions live here by design; not a target)

## Excluded detail (context only)

**Font sizes:** `text-sm` 127 · `text-xs` 63 · `text-2xl` 19 · `text-[11px]` 13 · `text-[22px]` 10 · `text-lg` 5 · `text-4xl` 3 · `text-base` 3 · `text-[13px]` 2 · `text-3xl` 2 · `text-[9px]` 1 · `text-5xl` 1

**Radii:** `full` 71 · `2xl` 31 · `xl` 22 · `lg` 12 · `[2rem]` 1 · `3xl` 1 · `md` 1

**framer-motion imports:** 21
