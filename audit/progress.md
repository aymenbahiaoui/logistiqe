# Progress — redesign/enterprise-ui

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- exclusion list in force: audit/scripts/scope.mjs
- gate: `node audit/scripts/gate.mjs --phase "<name>"`, run before every commit
- how to resume: read the last entry below, then audit/decisions.md and audit/BLOCKED.md (if present)

| # | Phase | Commit | Files touched | Decisions logged | Gate |
|---|---|---|---|---|---|
| C6 | Demo-account gate (on `main`) | `01c484d` | `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/Pages/Auth/Login.jsx`, `tests/Feature/AppEnvSharedPropTest.php` | D3 | (before the gate existed) `php artisan test` filtered: 41 passed, incl. 2 new |
| G | Gate + rebaseline + SECURITY | `44a427b` | audit/scripts (gate, selftest, measure-debt), SECURITY.md, content-exceptions.md, backlog.md | D1, D2, D4, D5 | GREEN |
| 2 | Tokens | `832b31e` | index.css, app.blade.php, ThemeContext.jsx, LanguageContext.jsx, ui-prefs.json, app.jsx; deleted tailwind.config.js, resources/css/app.css; package.json (2 font devDeps) | D6–D15 | GREEN |
| 3 | Primitives + status module | `208eb8d` | components/ui/* (17 files), FlashBanner, 14 files de-mapped (see commit), common.js (+dismiss), extract-strings.mjs | D16–D20 | GREEN; smoke: 0 console errors / 23 routes |
| 4 | AppLayout | `aaf65a4` | components/layout/AppLayout.jsx (new), SidebarNav, TopBar, Footer, LanguageSwitcher, index.css, 20 pages (shell removed), audit/scripts/rebaseline.mjs, shoot.mjs | D21–D33 | GREEN; scroll restore ok, sidebar collapse ok, drawer ok, print ok |
| 5 | Table system | `553aa6a` | components/ui/table/DataTable.jsx, useTableSettings.js, status.js, index.css, common.js (+3 a11y keys), audit/scripts/ledger-add.mjs | D34–D42 | GREEN |
| 6 | Chart system | `adff04a` | components/charts/chartTheme.js, ChartFrame.jsx (new); DemandChart, ForecastChart, StockDonut, RevenueSparkline, ChartSkeletons | D43–D50 | GREEN; recharts lazy; analyses CLS 0 |
| 7 | Dashboard | `f47fbba` | LogisticsDashboard.jsx, KpiCard (+KpiRow), KpiCardSkeleton, RevenueKpiCard, 7 panels, ui/table/Table.jsx, ui/TextLink.jsx, known-debt E1 | D51–D56 | GREEN; dashboard CLS 0 |
| 8.1 | Stock | `0cda539` | Pages/Stock.jsx, ui/Input.jsx (py-0), ui/Button.jsx (xs) | D57 | GREEN |
| 8.2 | Livraisons | `1267329` | Pages/Livraisons.jsx, shoot.mjs, known-debt D4 | D58 | GREEN |
| 8.3 | AlertsJournal | `5408477` | Pages/AlertsJournal.jsx, audit/scripts/codemod-tokens.mjs | D59, D60 | GREEN |
| 8.4 | Achats | `d1f93f7` | Pages/Achats.jsx, codemod-structure.mjs, Table.jsx (inset, num span), DataTable, KpiCard, RevenueKpiCard, index.css (select, bidi) | D61–D63 | GREEN |
| 8.5 | Dlc | `20e6e32` | Pages/Dlc.jsx, Table.jsx, DataTable.jsx (tabular figures) | D64 | GREEN |
| 8.6 | Produits | `4ec8257` | Pages/Produits.jsx, ui/Button.jsx (labelProps), codemod-structure.mjs | D65 | GREEN |
| 8.7 | Vehicules | `d9dda65` | Pages/Vehicules.jsx | D59, D61, D65 | GREEN |
| 8.8 | ZonesStockage | `166e333` | Pages/ZonesStockage.jsx | D66 | GREEN; CLS 0 |
| 8.9 | Clients | `49a2689` | Pages/Clients.jsx | D59, D61, D65 | GREEN |
| 8.10 | Fournisseurs (list) | `bcf6dc8` | Pages/Fournisseurs.jsx | D59, D61, D65 | GREEN |
| 8.11 | Forecast | `813ebc9` | Pages/Forecast.jsx | D67 | GREEN |
| 8.12 | Analyses | `0cda610` | Pages/Analyses.jsx | D67 | GREEN |
| 8.13 | Objectifs | `e8bc3b5` | Pages/Objectifs.jsx | D67 | GREEN |
| 8.14 | Rapports | `47d5cca` | Pages/Rapports.jsx | D67 | GREEN |
| 8.15 | Roi | `20e7afe` | Pages/Roi.jsx | D67 | GREEN |
| 9 | FournisseurDetail | `1ea4ba1` | Pages/FournisseurDetail.jsx | D69 | GREEN |
| 10 | Imports + Parametres | `e628149` | Pages/Imports/{Create,Mapping,Progress,Review}.jsx, Pages/Parametres.jsx, codemod-tokens.mjs (class constants) | D70, D71 | GREEN; Mapping not renderable on seed data (F1) |
| 11 | Auth, Error, print | `ddce180` | components/AuthLayout.jsx, ThemeToggle.jsx, Pages/Auth/*.jsx, Pages/Error.jsx, Pages/FeuilleDeRoute.jsx, index.css (print), codemod-tokens.mjs | D72–D75 | GREEN; print verified |
| 12 | Sweep | `50a3134` | 30 files (spacing), index.css (legacy tokens), ui/Button.jsx (buttonClass), Imports/Mapping+Review, AgentDemo, SupportSessionBanner, known-debt | D76–D80 | GREEN (attempt 2) |
| 13 | Verification | (this commit) | audit/VERIFICATION.md, verification-data.md, verify-report.mjs, shoot.mjs (navAll, focusRing), shoot-plan-final.json, TopBar search aria-label, Forecast tile, known-debt F2, visual-risk final | — | GREEN; 76 shots 0 problems; 489 tests pass |
| L1 | Landing in scope | `c42bd37` | audit/scripts/scope.mjs, extract-strings.mjs, rebaseline.mjs, regenerated -before files | D81 | GREEN |
| L2 | Landing shell | `bd5ffd8` | Welcome, Navbar, SectionHeading, SlideNumber, Reveal | D81 | GREEN |
| L3 | Landing hero | `8781d4f` | Hero.jsx, HeroGraphic.jsx | D81 | GREEN |
| L4 | Landing sections | `da04f7a` | 14 landing sections, audit/scripts/codemod-landing.mjs, extract-strings.mjs | D82 | GREEN (attempt 2 each) |
| L5 | Landing sweep | `d5b8752` | index.css, package.json/lock (framer-motion removed), Ambition/Partnership/Transportation, VERIFICATION addendum | D83 | GREEN |
