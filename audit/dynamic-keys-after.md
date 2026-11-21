# Dynamic translation accesses (after)

- label: after
- command: node audit/scripts/extract-strings.mjs --label after
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: 50a3134c9d82036d7fc942204575a5fc8471e6dd (working tree has uncommitted changes under resources/)
- excluded (landing): Pages/Welcome.jsx, components/About.jsx, components/AI.jsx, components/AIAgents.jsx, components/Ambition.jsx, components/Architecture.jsx, components/Benefits.jsx, components/BusinessModel.jsx, components/Challenge.jsx, components/Customers.jsx, components/Hero.jsx, components/HeroGraphic.jsx, components/Modules.jsx, components/Navbar.jsx, components/Partnership.jsx, components/Reveal.jsx, components/Roadmap.jsx, components/SectionHeading.jsx, components/SlideNumber.jsx, components/Transportation.jsx, components/Vision.jsx
- excluded (dead code): components/dashboard/, components/logistics-dashboard/pages/
- exclusion list defined in: audit/scripts/scope.mjs

These accesses cannot be resolved statically and are **not** in
`keys-used-after.txt`. They are checked by hand at verification: each one
must still exist after the redesign, reading the same dictionary with the
same expression (line numbers will move; match on file + expression).

Kinds:

- `tr` — `tr(dict, value)`: server or mock-data string translated through `dict.data`, falling back to the string itself.
- `computed` — `dict[expr]` or `dict.a[expr]`.
- `whole-dictionary-escapes` — the dictionary object is passed on as a value, so reads happen elsewhere.
- `rest-destructure` / `computed-destructure` / `unresolved-dictionary` — as named.

## Summary

| Kind | Count |
|---|---|
| computed | 3 |
| tr | 58 |
| whole-dictionary-escapes | 1 |
| **total** | **62** |

## Sites

| File:line | Binding | Dictionary | Kind | Expression |
|---|---|---|---|---|
| components/logistics-dashboard/AiRecommendations.jsx:35 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, r.title)` |
| components/logistics-dashboard/AiRecommendations.jsx:36 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, r.subtitle)` |
| components/logistics-dashboard/AlertsPanel.jsx:33 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, a.title)` |
| components/logistics-dashboard/DemandChart.jsx:18 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, label)` |
| components/logistics-dashboard/DemandChart.jsx:59 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, part)` |
| components/logistics-dashboard/KpiCard.jsx:15 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, kpi.note)` |
| components/logistics-dashboard/KpiCard.jsx:20 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, kpi.label)` |
| components/logistics-dashboard/KpiCard.jsx:22 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, kpi.value)` |
| components/logistics-dashboard/LogisticsFlow.jsx:29 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, step.label)` |
| components/logistics-dashboard/LogisticsFlow.jsx:30 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, step.metric)` |
| components/logistics-dashboard/RevenueKpiCard.jsx:20 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, revenueKpi.label)` |
| components/logistics-dashboard/ShipmentsPanel.jsx:12 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, part)` |
| components/logistics-dashboard/ShipmentsPanel.jsx:30 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, s.route)` |
| components/logistics-dashboard/ShipmentsPanel.jsx:36 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, s.status)` |
| components/logistics-dashboard/SidebarNav.jsx:276 | `t` | components/logistics-dashboard/SidebarNav.jsx#dict | computed | `t.sections[section.key]` |
| components/logistics-dashboard/SidebarNav.jsx:284 | `t` | components/logistics-dashboard/SidebarNav.jsx#dict | computed | `t.items[item.key]` |
| components/logistics-dashboard/StockDonut.jsx:44 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, entry.label)` |
| components/logistics-dashboard/SupplierTable.jsx:44 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, s.name)` |
| components/logistics-dashboard/TasksPanel.jsx:27 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, task.label)` |
| components/logistics-dashboard/TasksPanel.jsx:49 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, task.label)` |
| components/logistics-dashboard/TopProducts.jsx:40 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, p.name)` |
| Pages/Achats.jsx:156 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, po.montantManquantDh)` |
| Pages/Achats.jsx:187 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, po.amount)` |
| Pages/Achats.jsx:195 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, po.montantManquantDh)` |
| Pages/Achats.jsx:203 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, purchaseOrderStatusLabels[po.status])` |
| Pages/AlertsJournal.jsx:112 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, s.label)` |
| Pages/AlertsJournal.jsx:131 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, n.label)` |
| Pages/AlertsJournal.jsx:219 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, alerte.statutLabel)` |
| Pages/Analyses.jsx:110 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, insight.title)` |
| Pages/Analyses.jsx:111 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, insight.subtitle)` |
| Pages/Dlc.jsx:112 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, dlcEscalationLabels[lot.niveauEscalade])` |
| Pages/Dlc.jsx:115 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, lot.actionRecommandee)` |
| Pages/Error.jsx:10 | `t` | i18n/pages/error.js#errorDict | computed | `t.messages[status]` |
| Pages/FeuilleDeRoute.jsx:44 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, tournee.statutLabel)` |
| Pages/FournisseurDetail.jsx:69 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, fiabilite.confidenceLabel)` |
| Pages/FournisseurDetail.jsx:182 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, fiabilite.explication)` |
| Pages/FournisseurDetail.jsx:297 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, purchaseOrderStatusLabels[c.statut])` |
| Pages/Livraisons.jsx:74 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, s.status)` |
| Pages/Livraisons.jsx:332 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, deliveryLineStatusLabels[ligne.statut])` |
| Pages/Objectifs.jsx:119 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, objectif.porteeLabel)` |
| Pages/Objectifs.jsx:127 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, objectif.porteeLabel)` |
| Pages/Objectifs.jsx:130 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, objectif.montantCibleDh)` |
| Pages/Objectifs.jsx:137 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, objectif.montantRealiseDh)` |
| Pages/Objectifs.jsx:271 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, s.label)` |
| Pages/Rapports.jsx:49 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.title)` |
| Pages/Rapports.jsx:50 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.description)` |
| Pages/Rapports.jsx:73 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.name)` |
| Pages/Rapports.jsx:75 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.date)` |
| Pages/Rapports.jsx:75 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.size)` |
| Pages/Rapports.jsx:79 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.name)` |
| Pages/Roi.jsx:175 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, transport.coutParLivraisonDh)` |
| Pages/Roi.jsx:176 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, transport.coutTotalDh)` |
| Pages/Roi.jsx:230 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, gain.type)` |
| Pages/Roi.jsx:231 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, gain.confiance)` |
| Pages/Roi.jsx:233 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, gain.methode)` |
| Pages/Roi.jsx:242 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, gain.montant)` |
| Pages/Stock.jsx:78 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, stockStatusLabels[item.status])` |
| Pages/Stock.jsx:141 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, s.label)` |
| Pages/ZonesStockage.jsx:93 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, opt.label)` |
| Pages/ZonesStockage.jsx:123 | `t` | i18n/pages/ops.js#zonesDict | whole-dictionary-escapes | `formatDuree(s, locale, t)` |
| Pages/ZonesStockage.jsx:338 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, r.explication)` |
| Pages/ZonesStockage.jsx:409 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, zone.typeLabel)` |

## Static keys used but not found in any dictionary

A non-empty list means either a real missing key (renders `undefined`) or a
dictionary shape this script does not model. Reviewed at baseline; see
audit/known-debt.md for any that are real.

None.
