# Accessibility additions — the only permitted new strings

- baseline SHA: 7a879d675ed61cdb234113b9042bf5a28ab2a4e0
- exclusion list in force: audit/scripts/scope.mjs
- verified with: `node audit/scripts/extract-strings.mjs --label after`, then diffing `keys-*`, `keys-used-*` and `literals-*` against the `-before` files, ignoring `#` header lines

Rule (Phase 2 §2.1): new `aria-label` values are the only strings the redesign
may add. Each one is appended here **in the commit that adds it**, so that every
added line in the after/before diff maps to exactly one row below.

New copy goes into the existing i18n dictionaries in fr / en / ar. It is never
hardcoded in JSX, so each addition shows up as new `keys-after.txt` lines (three
languages) plus a new `keys-used-after.txt` line.

| Commit | Dictionary key (or literal) | fr | en | ar | Used in | Why |
|---|---|---|---|---|---|---|
