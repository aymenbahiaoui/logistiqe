# Dynamic translation accesses (before)

- label: before
- command: node audit/scripts/extract-strings.mjs --label before
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- generated at HEAD: 832b31e8a8717ea9d8e9372d183f434f11bee446 (working tree has uncommitted changes under resources/)
- excluded (landing): Pages/Welcome.jsx, components/About.jsx, components/AI.jsx, components/AIAgents.jsx, components/Ambition.jsx, components/Architecture.jsx, components/Benefits.jsx, components/BusinessModel.jsx, components/Challenge.jsx, components/Customers.jsx, components/Hero.jsx, components/HeroGraphic.jsx, components/Modules.jsx, components/Navbar.jsx, components/Partnership.jsx, components/Reveal.jsx, components/Roadmap.jsx, components/SectionHeading.jsx, components/SlideNumber.jsx, components/Transportation.jsx, components/Vision.jsx
- excluded (dead code): components/dashboard/, components/logistics-dashboard/pages/
- exclusion list defined in: audit/scripts/scope.mjs

These accesses cannot be resolved statically and are **not** in
`keys-used-before.txt`. They are checked by hand at verification: each one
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
| components/logistics-dashboard/AiRecommendations.jsx:37 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, r.title)` |
| components/logistics-dashboard/AiRecommendations.jsx:38 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, r.subtitle)` |
| components/logistics-dashboard/AlertsPanel.jsx:37 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, a.title)` |
| components/logistics-dashboard/DemandChart.jsx:20 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, label)` |
| components/logistics-dashboard/DemandChart.jsx:60 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, part)` |
| components/logistics-dashboard/KpiCard.jsx:97 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, kpi.value)` |
| components/logistics-dashboard/KpiCard.jsx:98 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, kpi.label)` |
| components/logistics-dashboard/KpiCard.jsx:99 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, kpi.note)` |
| components/logistics-dashboard/LogisticsFlow.jsx:42 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, step.label)` |
| components/logistics-dashboard/LogisticsFlow.jsx:43 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, step.metric)` |
| components/logistics-dashboard/RevenueKpiCard.jsx:23 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, revenueKpi.label)` |
| components/logistics-dashboard/ShipmentsPanel.jsx:20 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, part)` |
| components/logistics-dashboard/ShipmentsPanel.jsx:38 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, s.route)` |
| components/logistics-dashboard/ShipmentsPanel.jsx:44 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, s.status)` |
| components/logistics-dashboard/SidebarNav.jsx:263 | `t` | components/logistics-dashboard/SidebarNav.jsx#dict | computed | `t.sections[section.key]` |
| components/logistics-dashboard/SidebarNav.jsx:272 | `t` | components/logistics-dashboard/SidebarNav.jsx#dict | computed | `t.items[item.key]` |
| components/logistics-dashboard/StockDonut.jsx:42 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, entry.label)` |
| components/logistics-dashboard/SupplierTable.jsx:43 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, s.name)` |
| components/logistics-dashboard/TasksPanel.jsx:25 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, task.label)` |
| components/logistics-dashboard/TasksPanel.jsx:54 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, task.label)` |
| components/logistics-dashboard/TopProducts.jsx:40 | `t` | i18n/dashboardDict.js#dashboardDict | tr | `tr(t, p.name)` |
| Pages/Achats.jsx:194 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, po.montantManquantDh)` |
| Pages/Achats.jsx:225 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, po.amount)` |
| Pages/Achats.jsx:233 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, po.montantManquantDh)` |
| Pages/Achats.jsx:241 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, purchaseOrderStatusLabels[po.status])` |
| Pages/AlertsJournal.jsx:139 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, s.label)` |
| Pages/AlertsJournal.jsx:158 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, n.label)` |
| Pages/AlertsJournal.jsx:252 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, alerte.statutLabel)` |
| Pages/Analyses.jsx:139 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, insight.title)` |
| Pages/Analyses.jsx:140 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, insight.subtitle)` |
| Pages/Dlc.jsx:148 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, dlcEscalationLabels[lot.niveauEscalade])` |
| Pages/Dlc.jsx:151 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, lot.actionRecommandee)` |
| Pages/Error.jsx:9 | `t` | i18n/pages/error.js#errorDict | computed | `t.messages[status]` |
| Pages/FeuilleDeRoute.jsx:73 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, tournee.statutLabel)` |
| Pages/FournisseurDetail.jsx:75 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, fiabilite.confidenceLabel)` |
| Pages/FournisseurDetail.jsx:225 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, fiabilite.explication)` |
| Pages/FournisseurDetail.jsx:335 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, purchaseOrderStatusLabels[c.statut])` |
| Pages/Livraisons.jsx:156 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, s.status)` |
| Pages/Livraisons.jsx:429 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, deliveryLineStatusLabels[ligne.statut])` |
| Pages/Objectifs.jsx:149 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, objectif.porteeLabel)` |
| Pages/Objectifs.jsx:157 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, objectif.porteeLabel)` |
| Pages/Objectifs.jsx:160 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, objectif.montantCibleDh)` |
| Pages/Objectifs.jsx:167 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, objectif.montantRealiseDh)` |
| Pages/Objectifs.jsx:301 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, s.label)` |
| Pages/Rapports.jsx:76 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.title)` |
| Pages/Rapports.jsx:77 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.description)` |
| Pages/Rapports.jsx:100 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.name)` |
| Pages/Rapports.jsx:102 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.date)` |
| Pages/Rapports.jsx:102 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.size)` |
| Pages/Rapports.jsx:106 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, r.name)` |
| Pages/Roi.jsx:191 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, transport.coutParLivraisonDh)` |
| Pages/Roi.jsx:192 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, transport.coutTotalDh)` |
| Pages/Roi.jsx:246 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, gain.type)` |
| Pages/Roi.jsx:247 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, gain.confiance)` |
| Pages/Roi.jsx:249 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, gain.methode)` |
| Pages/Roi.jsx:258 | `common` | i18n/dashboardDict.js#dashboardDict | tr | `tr(common, gain.montant)` |
| Pages/Stock.jsx:156 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, s.label)` |
| Pages/Stock.jsx:262 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, stockStatusLabels[item.status])` |
| Pages/ZonesStockage.jsx:98 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, opt.label)` |
| Pages/ZonesStockage.jsx:128 | `t` | i18n/pages/ops.js#zonesDict | whole-dictionary-escapes | `formatDuree(s, locale, t)` |
| Pages/ZonesStockage.jsx:369 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, r.explication)` |
| Pages/ZonesStockage.jsx:440 | `d` | i18n/dashboardDict.js#dashboardDict | tr | `tr(d, zone.typeLabel)` |

## Static keys used but not found in any dictionary

A non-empty list means either a real missing key (renders `undefined`) or a
dictionary shape this script does not model. Reviewed at baseline; see
audit/known-debt.md for any that are real.

None.
