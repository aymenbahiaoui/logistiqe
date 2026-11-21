# Accessibility additions — the only permitted new strings

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b (7a879d6 + the C6 gate commit)
- exclusion list in force: audit/scripts/scope.mjs
- verified with: `node audit/scripts/extract-strings.mjs --label after`, then diffing `keys-*`, `keys-used-*` and `literals-*` against the `-before` files, ignoring `#` header lines

Rule (Phase 2 §2.1): new `aria-label` values are the only strings the redesign
may add. Each one is appended here **in the commit that adds it**, so that every
added line in the after/before diff maps to exactly one row below.

New copy goes into the existing i18n dictionaries in fr / en / ar. It is never
hardcoded in JSX, so each addition shows up as new `keys-after.txt` lines (three
languages) plus a new `keys-used-after.txt` line.

| Phase | Diff file | Line | Why |
|---|---|---|---|
| Phase 3 | keys | `i18n/pages/common.js#commonDict \| dismiss \| fr \| "Fermer"` | aria-label of the toast close button (icon-only); no existing key meant 'close' |
| Phase 3 | keys | `i18n/pages/common.js#commonDict \| dismiss \| en \| "Close"` | aria-label of the toast close button (icon-only) |
| Phase 3 | keys | `i18n/pages/common.js#commonDict \| dismiss \| ar \| "إغلاق"` | aria-label of the toast close button (icon-only) |
| Phase 3 | keys-used | `i18n/pages/common.js#commonDict.dismiss \| components/logistics-dashboard/FlashBanner.jsx` | FlashBanner passes c.dismiss as the toasts' close-button aria-label |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| compactView \| fr \| "Affichage compact"` | aria-label + title of the table density toggle (icon-only) |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| compactView \| en \| "Compact view"` | aria-label + title of the table density toggle (icon-only) |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| compactView \| ar \| "عرض مضغوط"` | aria-label + title of the table density toggle (icon-only) |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| visibleColumns \| fr \| "Colonnes affichées"` | aria-label + title of the column-visibility menu button (icon-only) |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| visibleColumns \| en \| "Visible columns"` | aria-label + title of the column-visibility menu button (icon-only) |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| visibleColumns \| ar \| "الأعمدة المعروضة"` | aria-label + title of the column-visibility menu button (icon-only) |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| rowActions \| fr \| "Actions sur la ligne"` | aria-label of the per-row overflow menu button (icon-only) |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| rowActions \| en \| "Row actions"` | aria-label of the per-row overflow menu button (icon-only) |
| Phase 5 | keys | `i18n/pages/common.js#commonDict \| rowActions \| ar \| "إجراءات السطر"` | aria-label of the per-row overflow menu button (icon-only) |
| Phase 5 | keys-used | `i18n/pages/common.js#commonDict.compactView \| components/ui/table/DataTable.jsx` | density toggle aria-label and title |
| Phase 5 | keys-used | `i18n/pages/common.js#commonDict.visibleColumns \| components/ui/table/DataTable.jsx` | column menu button aria-label and title |
| Phase 5 | keys-used | `i18n/pages/common.js#commonDict.rowActions \| components/ui/table/DataTable.jsx` | row overflow menu button aria-label |
| Phase 13 | keys-used | `components/logistics-dashboard/TopBar.jsx#dict.search \| components/logistics-dashboard/TopBar.jsx` | aria-label of the global search input (placeholder alone is not an accessible name), reusing the existing search string |
