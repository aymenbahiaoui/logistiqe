# Design debt — before

- label: before
- command: node audit/scripts/measure-debt.mjs --label before
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: 4d7e35a16ea5310f585bc9d50b39570b95dfdc57
- excluded (landing): Pages/Welcome.jsx, components/About.jsx, components/AI.jsx, components/AIAgents.jsx, components/Ambition.jsx, components/Architecture.jsx, components/Benefits.jsx, components/BusinessModel.jsx, components/Challenge.jsx, components/Customers.jsx, components/Hero.jsx, components/HeroGraphic.jsx, components/Modules.jsx, components/Navbar.jsx, components/Partnership.jsx, components/Reveal.jsx, components/Roadmap.jsx, components/SectionHeading.jsx, components/SlideNumber.jsx, components/Transportation.jsx, components/Vision.jsx
- excluded (dead code): components/dashboard/, components/logistics-dashboard/pages/
- exclusion list defined in: audit/scripts/scope.mjs
- files measured: in scope 58 (categories app + data), excluded 45 (landing + dead code); i18n/** not measured (copy, not presentation)

## Acceptance table

| Metric | Phase 1 (context, all JSX) | In scope | Excluded | Target |
|---|---|---|---|---|
| Font sizes (distinct) | 16 | 12 | 12 | 6 |
| Border radii (distinct) | 9 | 8 | 7 | 3 (4 / 6 / 8 px) |
| `rounded-full` | 184 | 111 | 71 | avatars and status dots only |
| `rounded-2xl` | 101 | 66 | 31 | 0 |
| `rounded-xl` | 61 | 38 | 22 | 0 |
| Grey shades (distinct colour values) | 34 ¹ | 25 | 25 | 11 neutral token steps |
| Hues (distinct families) | — | 6 | 5 | 1 accent + 5 semantic |
| Hues (distinct shade values) | 69 ¹ | 71 | 58 | — |
| Hex colours in JS/JSX | 19 | 18 | 2 | 0 |
| Hex colours in app.blade.php | — | 1 | — | 0 |
| Inline `style={…}` | 23 | 15 | 8 | 0 except runtime-computed (listed) |
| Arbitrary px values (distinct) | 19 | 18 | 4 | 0 |
| Arbitrary px values (occurrences) | — | 218 | 27 | 0 |
| Shadow utilities (occurrences) | 75 ² | 32 | 43 | overlays and sticky headers only |
| Shadow utilities (distinct) | — | 4 | 8 | 2 tokens |
| Blur utilities | 9 ² | 6 | 3 | 0 |
| Gradients | 7 ² | 2 | 5 | 0 (landing excluded) |
| Hover lift (`hover:-translate-*`) | 6 | 6 | 0 | 0 |
| App shell copies (files importing SidebarNav) | 20 | 20 | 0 | 1 shared AppLayout |
| Local colour maps (status / level / tone, any name) | per page | 19 | 16 | 0 outside the shared status module |
| `<table>` elements | 34 ² | 22 | 12 | all via shared table primitives |
| Primary button class strings (accent bg + white text) | ~95 ³ | 35 | 13 | 1 Button primitive |

¹ Phase 1 counted `prefix-colour` pairs (`text-slate-500` and `bg-slate-500` as two); this table counts distinct colour values regardless of utility prefix, which is what the token-step target means.  
² Phase 1 used a regex over raw source text, including comments and docblocks; these counts read string contents only.  
³ Phase 1 counted every `bg-brand-600`; this counts strings that carry an accent background (`bg-brand-600` or the `bg-accent` token) together with white text (`text-white` or `text-accent-fg`).

Additional metrics (no Phase 1 figure):

| Metric | In scope | Excluded | Target |
|---|---|---|---|
| Off-scale spacing utilities (occurrences) | 252 | 147 | 0 (4px scale) |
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

**Font sizes:** `text-sm` 184 · `text-xs` 144 · `text-[11px]` 121 · `text-[22px]` 23 · `text-[13px]` 14 · `text-[10px]` 12 · `text-2xl` 10 · `text-lg` 9 · `text-3xl` 5 · `text-[12px]` 3 · `text-[15px]` 1 · `text-[26px]` 1

**Radii:** `full` 111 · `2xl` 66 · `lg` 62 · `xl` 38 · `DEFAULT` 28 · `3xl` 2 · `md` 1 · `none` 1

**Grey values:** `white` 288 · `slate-400` 281 · `slate-500` 278 · `slate-200` 207 · `white/10` 184 · `slate-900` 145 · `white/5` 97 · `slate-100` 93 · `slate-300` 89 · `slate-600` 75 · `slate-50` 69 · `white/[0.03]` 64 · `slate-700` 47 · `navy-950` 26 · `navy-800` 24 · `black/50` 20 · `white/[0.04]` 16 · `white/20` 9 · `slate-800` 8 · `black` 7 · `navy-900` 2 · `navy-900/80` 2 · `navy-900/60` 1 · `white/15` 1 · `white/40` 1

**Hue families:** `brand` 258 · `red` 165 · `blue` 129 · `emerald` 93 · `amber` 76 · `violet` 8

**Hue values:** `brand-600` 78 · `brand-400` 48 · `red-500` 45 · `blue-800` 40 · `brand-500` 34 · `blue-400` 28 · `red-600` 28 · `red-400` 27 · `brand-300` 20 · `brand-400/60` 20 · `brand-700` 19 · `emerald-500/15` 16 · `emerald-300` 15 · `emerald-700` 15 · `amber-500/15` 14 · `blue-800/15` 14 · `emerald-100` 14 · `red-500/15` 14 · `amber-400` 13 · `amber-600` 13 · `red-300` 13 · `red-700` 13 · `brand-500/40` 12 · `emerald-400` 12 · `emerald-600` 11 · `red-100` 11 · `amber-100` 10 · `amber-300` 10 · `amber-700` 10 · `brand-500/20` 9 · `brand-600/15` 8 · `blue-500/15` 6 · `blue-800/20` 6 · `emerald-500` 6 · `blue-100` 5 · `blue-300` 5 · `blue-700` 5 · `amber-500` 4 · `red-50` 4 · `red-500/10` 4 · `blue-600` 3 · `blue-800/50` 3 · `brand-600/10` 3 · `red-200` 3 · `blue-400/40` 2 · `blue-500` 2 · `blue-800/10` 2 · `blue-800/30` 2 · `blue-800/40` 2 · `blue-800/70` 2 · `red-500/20` 2 · `violet-100` 2 · `violet-300` 2 · `violet-500/15` 2 · `violet-700` 2 · `amber-500/[0.06]` 1 · `amber-500/25` 1 · `blue-400/20` 1 · `blue-900` 1 · `brand-200` 1 · `brand-400/10` 1 · `brand-50` 1 · `brand-500/10` 1 · `brand-500/15` 1 · `brand-500/30` 1 · `brand-600/20` 1 · `emerald-200` 1 · `emerald-50` 1 · `emerald-500/10` 1 · `emerald-500/20` 1 · `red-500/30` 1

**Arbitrary px:** `[11px]` 121 · `[22px]` 23 · `[212px]` 20 · `[13px]` 14 · `[10px]` 12 · `[1440px]` 7 · `[170px]` 4 · `[12px]` 3 · `[3px]` 3 · `[140px]` 2 · `[18px]` 2 · `[15px]` 1 · `[200px]` 1 · `[26px]` 1 · `[280px]` 1 · `[340px]` 1 · `[420px]` 1 · `[500px]` 1

**Off-scale spacing:** `py-2.5` 104 · `py-1.5` 39 · `gap-1.5` 29 · `mb-1.5` 14 · `px-2.5` 12 · `mt-0.5` 10 · `pt-0.5` 10 · `mt-1.5` 9 · `py-0.5` 7 · `space-y-1.5` 4 · `px-3.5` 2 · `end-0.5` 1 · `end-2.5` 1 · `gap-2.5` 1 · `left-24` 1 · `p-1.5` 1 · `pe-16` 1 · `px-0.5` 1 · `px-1.5` 1 · `right-24` 1 · `space-y-0.5` 1 · `top-0.5` 1 · `top-24` 1

**Chart fontSize values:** `11` 4

**Hex sites:**

- `app.jsx:26 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:101 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:102 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:132 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:134 #2563eb`
- `components/logistics-dashboard/DemandChart.jsx:142 #1e40af`
- `components/logistics-dashboard/DemandChart.jsx:145 #1e40af`
- `components/logistics-dashboard/ForecastChart.jsx:72 #2563eb`
- `components/logistics-dashboard/ForecastChart.jsx:73 #1e40af`
- `components/logistics-dashboard/LogisticsFlow.jsx:9 #1e40af`
- `components/logistics-dashboard/LogisticsFlow.jsx:10 #1e40af`
- `components/logistics-dashboard/LogisticsFlow.jsx:11 #1e40af`
- `components/logistics-dashboard/LogisticsFlow.jsx:12 #1e40af`
- `components/logistics-dashboard/LogisticsFlow.jsx:13 #1e40af`
- `components/logistics-dashboard/RevenueSparkline.jsx:18 #1e40af`
- `components/logistics-dashboard/RevenueSparkline.jsx:19 #1e40af`
- `components/logistics-dashboard/RevenueSparkline.jsx:25 #1e40af`
- `data/dashboardData.js:112 #1e40af`

**Inline style sites:**

- `Pages/Analyses.jsx:178`
- `Pages/Imports/Progress.jsx:75`
- `Pages/Parametres.jsx:114`
- `Pages/Roi.jsx:153`
- `components/logistics-dashboard/ChartSkeletons.jsx:26`
- `components/logistics-dashboard/ChartSkeletons.jsx:47`
- `components/logistics-dashboard/DemandChart.jsx:23`
- `components/logistics-dashboard/DemandChart.jsx:96`
- `components/logistics-dashboard/ForecastChart.jsx:19`
- `components/logistics-dashboard/ForecastChart.jsx:49`
- `components/logistics-dashboard/LogisticsFlow.jsx:34`
- `components/logistics-dashboard/LogisticsFlow.jsx:50`
- `components/logistics-dashboard/LogisticsFlow.jsx:62`
- `components/logistics-dashboard/LogisticsFlow.jsx:69`
- `components/logistics-dashboard/StockDonut.jsx:41`

**Local colour maps:**

- `Pages/Achats.jsx:51 statusStyles (5 coloured keys)`
- `Pages/AlertsJournal.jsx:38 niveauColor (3 coloured keys)`
- `Pages/AlertsJournal.jsx:50 statutBadge (2 coloured keys)`
- `Pages/Analyses.jsx:43 insightColorMap (3 coloured keys)`
- `Pages/Dlc.jsx:20 escalationStyles (4 coloured keys)`
- `Pages/FournisseurDetail.jsx:16 statusStyles (5 coloured keys)`
- `Pages/Livraisons.jsx:50 dotClass (5 coloured keys)`
- `Pages/Livraisons.jsx:58 textClass (5 coloured keys)`
- `Pages/Livraisons.jsx:75 ligneStatutStyles (3 coloured keys)`
- `Pages/Stock.jsx:19 statusStyles (6 coloured keys)`
- `Pages/ZonesStockage.jsx:66 typeStyles (3 coloured keys)`
- `components/logistics-dashboard/AiRecommendations.jsx:8 colorMap (3 coloured keys)`
- `components/logistics-dashboard/AlertsPanel.jsx:8 colorMap (5 coloured keys)`
- `components/logistics-dashboard/KpiCard.jsx:35 colorMap (5 coloured keys)`
- `components/logistics-dashboard/LogisticsFlow.jsx:8 colorMap (5 coloured keys)`
- `components/logistics-dashboard/ShipmentsPanel.jsx:6 dotClass (3 coloured keys)`
- `components/logistics-dashboard/ShipmentsPanel.jsx:12 textClass (3 coloured keys)`
- `components/logistics-dashboard/SupplierTable.jsx:5 levelClass (3 coloured keys)`
- `components/logistics-dashboard/SupplierTable.jsx:11 dotClass (3 coloured keys)`

**App shell copies:**

- `Pages/Achats.jsx`
- `Pages/AgentDemo.jsx`
- `Pages/AlertsJournal.jsx`
- `Pages/Analyses.jsx`
- `Pages/Clients.jsx`
- `Pages/Dlc.jsx`
- `Pages/FeuilleDeRoute.jsx`
- `Pages/Forecast.jsx`
- `Pages/FournisseurDetail.jsx`
- `Pages/Fournisseurs.jsx`
- `Pages/Livraisons.jsx`
- `Pages/LogisticsDashboard.jsx`
- `Pages/Objectifs.jsx`
- `Pages/Parametres.jsx`
- `Pages/Produits.jsx`
- `Pages/Rapports.jsx`
- `Pages/Roi.jsx`
- `Pages/Stock.jsx`
- `Pages/Vehicules.jsx`
- `Pages/ZonesStockage.jsx`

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

**framer-motion imports (in scope):**

- `components/AuthLayout.jsx`

## Outside resources/js

- `resources/views/app.blade.php`: hex `#050b16`; font CDN `fonts.bunny.net`, `fonts.bunny.net/css?family=figtree:400,500,600&display=swap`
- `resources/js/index.css`: 17 hex values (token definitions live here by design; not a target)

## Excluded detail (context only)

**Font sizes:** `text-sm` 127 · `text-xs` 63 · `text-2xl` 19 · `text-[11px]` 13 · `text-[22px]` 10 · `text-lg` 5 · `text-4xl` 3 · `text-base` 3 · `text-[13px]` 2 · `text-3xl` 2 · `text-[9px]` 1 · `text-5xl` 1

**Radii:** `full` 71 · `2xl` 31 · `xl` 22 · `lg` 12 · `[2rem]` 1 · `3xl` 1 · `md` 1

**framer-motion imports:** 21
