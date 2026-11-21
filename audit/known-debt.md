# Known debt — hardcoded data in the authenticated app

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b (7a879d6 + the C6 gate commit)
- exclusion list in force: audit/scripts/scope.mjs (landing pages and `components/dashboard/`, `components/logistics-dashboard/pages/` are not listed here)
- produced by hand from these commands, run against the baseline SHA so they stay reproducible after the redesign:
  - `git grep -n "data/dashboardData" 01c484d -- resources/js/Pages resources/js/components/logistics-dashboard ":!resources/js/components/logistics-dashboard/pages"`
  - `git grep -n -E "IC$|°C|v1\.0\.0|DEMO_ACCOUNT = |Bahiaoui Aymen|lastSync|status:" 01c484d -- resources/js/Pages resources/js/components/logistics-dashboard`
  - `git grep -n "€" 01c484d -- resources/js/Pages`
  - `node audit/scripts/extract-strings.mjs --label before` (the `text` and `code` rows of `audit/literals-before.txt`)

## Rule for this redesign

Decision of 2026-11-21 (Phase 2 §2.1): everything below is **restyled as found**.
Nothing is deleted, nothing is wired to real data, and no new mock data,
placeholder or invented figure may be added. This file is what covers the brief's
no-mock-data rule for this phase. Line numbers refer to the baseline SHA.

The "Real source" column names the existing prop or service that should feed
each item later. "None exists" means there is no backend source yet: wiring it
would be a feature, not a redesign task.

## A. Dashboard panels fed entirely by mock data

All render on `/dashboard` (`Pages/LogisticsDashboard.jsx`) and import from
`resources/js/data/dashboardData.js`.

| # | File | What is hardcoded | Mock export (dashboardData.js line) | Real source |
|---|---|---|---|---|
| A1 | `components/logistics-dashboard/StockDonut.jsx:2` | Stock breakdown by status and total units | `stockBreakdown` (111), `stockTotalUnits` (119); the donut colour `#1e40af` also sits in the data (112) | Status counts from `App\Services\Inventory\StockClassifier`, the same figures as the `stockStats` prop of `/stock` (`StockClassificationController`) |
| A2 | `components/logistics-dashboard/TopProducts.jsx:2` | Top products ranking | `topProducts` (121) | None exists: no service ranks products by sales. Would need a new query in `app/Services` |
| A3 | `components/logistics-dashboard/SupplierTable.jsx:1` | Supplier list with reliability levels | `suppliers` (129) | `App\Services\Logistics\SupplierReliabilityScorer` (already feeds `/fournisseurs`) |
| A4 | `components/logistics-dashboard/LogisticsFlow.jsx:2` | Flow stages and pending deliveries | `logisticsFlow` (137), `pendingDeliveries` (145) | Delivery counts by status from the `Delivery` model / `App\Services\Transport\DeliveryLineTracker` |
| A5 | `components/logistics-dashboard/ForecastChart.jsx:2` | 4-week demand forecast vs estimated sales | `forecastData` (148) | The `Forecast` model, which `ForecastController` already reads for `/forecast` (alongside `App\Services\Forecasting\DemandChartSeriesBuilder`) |
| A6 | `components/logistics-dashboard/AiRecommendations.jsx:2` | Recommendation cards | `aiRecommendations` (160) | `App\Services\Alerts\AlertEngine`, `Commercial\CommercialActionRecommender`, `Entrepot\ReimplantationRecommender` |
| A7 | `components/logistics-dashboard/TasksPanel.jsx:3` | Daily task list | `dailyTasks` (219) | None exists: there is no task model |
| A8 | `components/logistics-dashboard/ShipmentsPanel.jsx:2` | Delivery tracking list | `shipmentsTracking` (227) | Today's deliveries from the `Delivery` model (`DeliveryController` already loads them for `/livraisons`) |
| A9 | `components/logistics-dashboard/TopBar.jsx:17` | User block: name `{currentUser.name}` (190), initials `IC` written directly in JSX (186), role `t.role` = "Administrateur" (193, from the local dict), temperature `{currentUser.temperatureC}°C` (225), city `t.city` = "Casablanca" (227, from the local dict) | `currentUser` (33): `name: "Aymen Bahiaoui"`, `temperatureC: 22` | Name and role: the shared Inertia prop `auth.user.name` / `auth.user.role` (`HandleInertiaRequests`). Initials: derived from `auth.user.name`. Temperature and city: none exists |

## B. Mock fallbacks behind real props

Each of these components receives a real prop from `DashboardController`, but
falls back to mock data when the prop is `undefined`. The controller always
sends the prop, so the fallback should be unreachable. It stays as found.

| # | File | Fallback | Real prop that already feeds it |
|---|---|---|---|
| B1 | `Pages/LogisticsDashboard.jsx:22, 135` | `kpis = kpisMock` (dashboardData 40) | `kpis` (deferred) |
| B2 | `components/logistics-dashboard/RevenueKpiCard.jsx:3, 13` | `revenueKpi = revenueKpiMock` (88) | `revenueKpi` |
| B3 | `components/logistics-dashboard/DemandChart.jsx:10, 55` | `data = demandChartData`, `activeIndex = defaultActiveChartIndex` (98, 109) | `demandChartData` (deferred), `defaultActiveChartIndex` |
| B4 | `components/logistics-dashboard/AlertsPanel.jsx:2, 16` | `alertsFeed = alertsFeedMock` (181) | `alertsFeed` (deferred) |

## C. Hardcoded copy and values in the shell and pages

| # | File | What is hardcoded | Real source |
|---|---|---|---|
| C1 | `Pages/LogisticsDashboard.jsx:195` | Greeting name: `{t.greeting} Bahiaoui Aymen` | `auth.user.name` (shared prop) |
| C2 | `components/logistics-dashboard/SidebarNav.jsx:72–73, 102–103, 132–133` | `status: "Système opérationnel"` and `lastSync: "Dernière synchronisation : 14:28"` (fr / en / ar dict entries, fixed time) | lastSync: none exposed today. The latest completed `DataImport` timestamp would be a candidate shared prop. Status: none exists |
| C3 | `components/logistics-dashboard/SidebarNav.jsx:25` | Navigation items read from the mock file (`sidebarNav`, dashboardData 4) | Not mock data in substance (it is nav config), but it lives in the mock file. Can move to a nav config module later |
| C4 | `Pages/Rapports.jsx:6` | Report categories and the recent-reports list | `reportCategories` (709), `recentReports` (718). Categories: the report types `ReportController@generer` already supports. Recent reports: none exists (generated reports are not stored) |
| C5 | `components/logistics-dashboard/Footer.jsx:26` | Version `v1.0.0` | None exposed today. Could become `config('app.version')` as a shared prop |
| C6 | `Pages/Auth/Login.jsx:8–11` | Demo account shown on the login screen: `admin@atlas-distribution.ma` / `Demo@2026`, plus a button that fills the form with them | **Gated in `01c484d`**: the block now renders only when the shared `appEnv` prop is set and is not `production`. The literals remain in the bundle; full hit list and residual risk in audit/SECURITY.md, exception in audit/content-exceptions.md |

## D. Inconsistencies preserved by rule

These are not mock data. They are recorded because the redesign is forbidden to
"fix" them: numeric formatting, units, currencies and copy are untouchable.

| # | File | Observation |
|---|---|---|
| D1 | `Pages/Stock.jsx:272`, `Pages/Produits.jsx:326, 329`, `Pages/FournisseurDetail.jsx:248`, `Pages/Dlc.jsx:142` | Amounts are suffixed with a hardcoded `€`. Elsewhere, server-formatted amounts use `DH`, which `dashboardDict.js` turns into `MAD` / `د.م.` in en / ar. Same product, two currencies |
| D2 | `Pages/Auth/ForgotPassword.jsx:22, 25, 62`, `Pages/Auth/ResetPassword.jsx:29, 73, 99` | Both screens read part of their copy through `useSiteT()`, but six strings are French written directly in JSX ("Mot de passe oublié", "Indiquez votre adresse email, …", "Envoyer le lien de réinitialisation", "Réinitialiser le mot de passe" ×2, "Confirmer le mot de passe"). They stay French in en / ar |
| D3 | `components/logistics-dashboard/TopBar.jsx:121–124`, `Footer.jsx`, `components/AuthLayout.jsx`, `Pages/Error.jsx` | Brand wordmark "INTELLIGENCE" / "LOGISTIQUE" written directly in JSX (brand name, intentionally not translated) |
| D4 | `Pages/Livraisons.jsx` (planning table, « Quantité totale ») | Pending quantities per zone are printed raw from the server, showing floating-point noise (`6380.5600000000025`, `994.5769999999999`). Formatting the figure would change numeric presentation, which is untouchable in this redesign; fix server-side (round in the presenter) or format with the locale like the other quantities |

## E. Inert links found during the redesign (restyled as found)

| # | File | What | Real target |
|---|---|---|---|
| E1 | `components/logistics-dashboard/TopProducts.jsx`, `SupplierTable.jsx`, `AlertsPanel.jsx`, `ShipmentsPanel.jsx`, `AiRecommendations.jsx` | "Voir tout →" links with `href="#"`: they go nowhere | Alerts → `/alertes`; suppliers → `/fournisseurs`; deliveries → `/livraisons`; top products and recommendations: no page exists. Wiring them is a behaviour change, so it is left for a follow-up |

## F. Found during verification

| # | Where | What | Note |
|---|---|---|---|
| F1 | `/imports/{id}/mapping` (`App\Services\Import\SpreadsheetReader::openCsv`) | Server 500 for the seeded import 6: its file `storage/app/private/dolorum.csv` does not exist (seed data points to a file that was never stored). The Mapping step therefore cannot be rendered with the local demo data | Backend / seed data, untouched. Restyled by the codemods like the other steps; needs one real upload to be seen (audit/visual-risk.md) |
| F2 | `/verify-email`, `/confirm-password` (`routes/auth.php`) | Both routes render Inertia pages (`Auth/VerifyEmail`, `Auth/ConfirmPassword`) that do not exist in `resources/js/Pages/Auth`; commit `9d7ac04` removed unrouted Breeze scaffolding before the redesign | Not created by the redesign (a page with new copy would be a feature). Either restore the two pages or remove the routes |
