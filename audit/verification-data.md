# Verification data (generated)

- command: `node audit/scripts/verify-report.mjs`
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: da04f7ad18411954022d3050868dc4f72c8caf13

## Diff: keys-used-before.txt -> keys-used-after.txt

```diff
+ components/logistics-dashboard/TopBar.jsx#dict.search | components/logistics-dashboard/TopBar.jsx  [1 -> 2]  # a11y (Phase 13)
+ i18n/dashboardDict.js#dashboardDict.closeMenu | components/layout/AppLayout.jsx  [0 -> 1]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Achats.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/AgentDemo.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/AlertsJournal.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Analyses.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Clients.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Dlc.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/FeuilleDeRoute.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Forecast.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/FournisseurDetail.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Fournisseurs.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Livraisons.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/LogisticsDashboard.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Objectifs.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Parametres.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Produits.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Rapports.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Roi.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Stock.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/Vehicules.jsx  [1 -> 0]  # move (Phase 4)
- i18n/dashboardDict.js#dashboardDict.closeMenu | Pages/ZonesStockage.jsx  [1 -> 0]  # move (Phase 4)
+ i18n/pages/common.js#commonDict.compactView | components/ui/table/DataTable.jsx  [0 -> 2]  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict.dismiss | components/logistics-dashboard/FlashBanner.jsx  [0 -> 1]  # a11y (Phase 3)
+ i18n/pages/common.js#commonDict.rowActions | components/ui/table/DataTable.jsx  [0 -> 1]  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict.visibleColumns | components/ui/table/DataTable.jsx  [0 -> 2]  # a11y (Phase 5)
```

26 line(s); unaccounted: **0**.

## Diff: keys-before.txt -> keys-after.txt

```diff
+ i18n/pages/common.js#commonDict | compactView | ar | "عرض مضغوط"  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict | compactView | en | "Compact view"  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict | compactView | fr | "Affichage compact"  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict | dismiss | ar | "إغلاق"  # a11y (Phase 3)
+ i18n/pages/common.js#commonDict | dismiss | en | "Close"  # a11y (Phase 3)
+ i18n/pages/common.js#commonDict | dismiss | fr | "Fermer"  # a11y (Phase 3)
+ i18n/pages/common.js#commonDict | rowActions | ar | "إجراءات السطر"  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict | rowActions | en | "Row actions"  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict | rowActions | fr | "Actions sur la ligne"  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict | visibleColumns | ar | "الأعمدة المعروضة"  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict | visibleColumns | en | "Visible columns"  # a11y (Phase 5)
+ i18n/pages/common.js#commonDict | visibleColumns | fr | "Colonnes affichées"  # a11y (Phase 5)
```

12 line(s); unaccounted: **0**.

## Diff: literals-before.txt -> literals-after.txt

Empty: no difference.

## Dynamic translation sites (63 at baseline)

Matched on file + kind + expression (line numbers move). Verdict "kept" means the same read of the same dictionary still runs in the same file.

| # | Baseline site | Kind | Expression | Verdict |
|---|---|---|---|---|
| 1 | components/logistics-dashboard/AiRecommendations.jsx:37 | tr | `tr(t, r.title)` | kept (line 37 -> 35) |
| 2 | components/logistics-dashboard/AiRecommendations.jsx:38 | tr | `tr(t, r.subtitle)` | kept (line 38 -> 36) |
| 3 | components/logistics-dashboard/AlertsPanel.jsx:37 | tr | `tr(t, a.title)` | kept (line 37 -> 33) |
| 4 | components/logistics-dashboard/DemandChart.jsx:20 | tr | `tr(t, label)` | kept (line 20 -> 18) |
| 5 | components/logistics-dashboard/DemandChart.jsx:60 | tr | `tr(t, part)` | kept (line 60 -> 59) |
| 6 | components/logistics-dashboard/KpiCard.jsx:97 | tr | `tr(t, kpi.value)` | kept (line 97 -> 22) |
| 7 | components/logistics-dashboard/KpiCard.jsx:98 | tr | `tr(t, kpi.label)` | kept (line 98 -> 20) |
| 8 | components/logistics-dashboard/KpiCard.jsx:99 | tr | `tr(t, kpi.note)` | kept (line 99 -> 15) |
| 9 | components/logistics-dashboard/LogisticsFlow.jsx:42 | tr | `tr(t, step.label)` | kept (line 42 -> 29) |
| 10 | components/logistics-dashboard/LogisticsFlow.jsx:43 | tr | `tr(t, step.metric)` | kept (line 43 -> 30) |
| 11 | components/logistics-dashboard/RevenueKpiCard.jsx:23 | tr | `tr(t, revenueKpi.label)` | kept (line 23 -> 20) |
| 12 | components/logistics-dashboard/ShipmentsPanel.jsx:20 | tr | `tr(t, part)` | kept (line 20 -> 12) |
| 13 | components/logistics-dashboard/ShipmentsPanel.jsx:38 | tr | `tr(t, s.route)` | kept (line 38 -> 30) |
| 14 | components/logistics-dashboard/ShipmentsPanel.jsx:44 | tr | `tr(t, s.status)` | kept (line 44 -> 36) |
| 15 | components/logistics-dashboard/SidebarNav.jsx:263 | computed | `t.sections[section.key]` | kept (line 263 -> 276) |
| 16 | components/logistics-dashboard/SidebarNav.jsx:272 | computed | `t.items[item.key]` | kept (line 272 -> 284) |
| 17 | components/logistics-dashboard/StockDonut.jsx:42 | tr | `tr(t, entry.label)` | kept (line 42 -> 44) |
| 18 | components/logistics-dashboard/SupplierTable.jsx:43 | tr | `tr(t, s.name)` | kept (line 43 -> 44) |
| 19 | components/logistics-dashboard/TasksPanel.jsx:25 | tr | `tr(t, task.label)` | kept (line 25 -> 27) |
| 20 | components/logistics-dashboard/TasksPanel.jsx:54 | tr | `tr(t, task.label)` | kept (line 54 -> 49) |
| 21 | components/logistics-dashboard/TopProducts.jsx:40 | tr | `tr(t, p.name)` | kept (line 40 -> 40) |
| 22 | components/Navbar.jsx:24 | computed | `t.nav.links[i]` | kept (line 24 -> 19) |
| 23 | Pages/Achats.jsx:194 | tr | `tr(d, po.montantManquantDh)` | kept (line 194 -> 156) |
| 24 | Pages/Achats.jsx:225 | tr | `tr(d, po.amount)` | kept (line 225 -> 187) |
| 25 | Pages/Achats.jsx:233 | tr | `tr(d, po.montantManquantDh)` | kept (line 233 -> 195) |
| 26 | Pages/Achats.jsx:241 | tr | `tr(d, purchaseOrderStatusLabels[po.status])` | kept (line 241 -> 203) |
| 27 | Pages/AlertsJournal.jsx:139 | tr | `tr(d, s.label)` | kept (line 139 -> 112) |
| 28 | Pages/AlertsJournal.jsx:158 | tr | `tr(d, n.label)` | kept (line 158 -> 131) |
| 29 | Pages/AlertsJournal.jsx:252 | tr | `tr(d, alerte.statutLabel)` | kept (line 252 -> 219) |
| 30 | Pages/Analyses.jsx:139 | tr | `tr(common, insight.title)` | kept (line 139 -> 110) |
| 31 | Pages/Analyses.jsx:140 | tr | `tr(common, insight.subtitle)` | kept (line 140 -> 111) |
| 32 | Pages/Dlc.jsx:148 | tr | `tr(d, dlcEscalationLabels[lot.niveauEscalade])` | kept (line 148 -> 112) |
| 33 | Pages/Dlc.jsx:151 | tr | `tr(d, lot.actionRecommandee)` | kept (line 151 -> 115) |
| 34 | Pages/Error.jsx:9 | computed | `t.messages[status]` | kept (line 9 -> 10) |
| 35 | Pages/FeuilleDeRoute.jsx:73 | tr | `tr(common, tournee.statutLabel)` | kept (line 73 -> 44) |
| 36 | Pages/FournisseurDetail.jsx:75 | tr | `tr(d, fiabilite.confidenceLabel)` | kept (line 75 -> 69) |
| 37 | Pages/FournisseurDetail.jsx:225 | tr | `tr(d, fiabilite.explication)` | kept (line 225 -> 182) |
| 38 | Pages/FournisseurDetail.jsx:335 | tr | `tr(d, purchaseOrderStatusLabels[c.statut])` | kept (line 335 -> 297) |
| 39 | Pages/Livraisons.jsx:156 | tr | `tr(d, s.status)` | kept (line 156 -> 74) |
| 40 | Pages/Livraisons.jsx:429 | tr | `tr(d, deliveryLineStatusLabels[ligne.statut])` | kept (line 429 -> 332) |
| 41 | Pages/Objectifs.jsx:149 | tr | `tr(d, objectif.porteeLabel)` | kept (line 149 -> 119) |
| 42 | Pages/Objectifs.jsx:157 | tr | `tr(d, objectif.porteeLabel)` | kept (line 157 -> 127) |
| 43 | Pages/Objectifs.jsx:160 | tr | `tr(d, objectif.montantCibleDh)` | kept (line 160 -> 130) |
| 44 | Pages/Objectifs.jsx:167 | tr | `tr(d, objectif.montantRealiseDh)` | kept (line 167 -> 137) |
| 45 | Pages/Objectifs.jsx:301 | tr | `tr(d, s.label)` | kept (line 301 -> 271) |
| 46 | Pages/Rapports.jsx:76 | tr | `tr(common, r.title)` | kept (line 76 -> 49) |
| 47 | Pages/Rapports.jsx:77 | tr | `tr(common, r.description)` | kept (line 77 -> 50) |
| 48 | Pages/Rapports.jsx:100 | tr | `tr(common, r.name)` | kept (line 100 -> 73) |
| 49 | Pages/Rapports.jsx:102 | tr | `tr(common, r.date)` | kept (line 102 -> 75) |
| 50 | Pages/Rapports.jsx:102 | tr | `tr(common, r.size)` | kept (line 102 -> 75) |
| 51 | Pages/Rapports.jsx:106 | tr | `tr(common, r.name)` | kept (line 106 -> 79) |
| 52 | Pages/Roi.jsx:191 | tr | `tr(common, transport.coutParLivraisonDh)` | kept (line 191 -> 175) |
| 53 | Pages/Roi.jsx:192 | tr | `tr(common, transport.coutTotalDh)` | kept (line 192 -> 176) |
| 54 | Pages/Roi.jsx:246 | tr | `tr(common, gain.type)` | kept (line 246 -> 230) |
| 55 | Pages/Roi.jsx:247 | tr | `tr(common, gain.confiance)` | kept (line 247 -> 231) |
| 56 | Pages/Roi.jsx:249 | tr | `tr(common, gain.methode)` | kept (line 249 -> 233) |
| 57 | Pages/Roi.jsx:258 | tr | `tr(common, gain.montant)` | kept (line 258 -> 242) |
| 58 | Pages/Stock.jsx:156 | tr | `tr(d, s.label)` | kept (line 156 -> 141) |
| 59 | Pages/Stock.jsx:262 | tr | `tr(d, stockStatusLabels[item.status])` | kept (line 262 -> 78) |
| 60 | Pages/ZonesStockage.jsx:98 | tr | `tr(d, opt.label)` | kept (line 98 -> 93) |
| 61 | Pages/ZonesStockage.jsx:128 | whole-dictionary-escapes | `formatDuree(s, locale, t)` | kept (line 128 -> 123) |
| 62 | Pages/ZonesStockage.jsx:369 | tr | `tr(d, r.explication)` | kept (line 369 -> 338) |
| 63 | Pages/ZonesStockage.jsx:440 | tr | `tr(d, zone.typeLabel)` | kept (line 440 -> 409) |

Missing: **0**. Dynamic sites present after but not at baseline: **0**.
