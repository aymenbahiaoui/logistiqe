# Debt progress — in-scope numbers after each phase

- produced by: `node audit/scripts/gate.mjs --phase <name>` (one row per phase, replaced when the gate re-runs for the same phase)
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- exclusion list in force: audit/scripts/scope.mjs
- columns follow the acceptance table in debt-before.md, in order:

  1. Font sizes (distinct)
  2. Border radii (distinct)
  3. `rounded-full`
  4. `rounded-2xl`
  5. `rounded-xl`
  6. Grey shades (distinct colour values)
  7. Hues (distinct families)
  8. Hues (distinct shade values)
  9. Hex colours in JS/JSX
  10. Hex colours in app.blade.php
  11. Inline `style={…}`
  12. Arbitrary px values (distinct)
  13. Arbitrary px values (occurrences)
  14. Shadow utilities (occurrences)
  15. Shadow utilities (distinct)
  16. Blur utilities
  17. Gradients
  18. Hover lift (`hover:-translate-*`)
  19. App shell copies (files importing SidebarNav)
  20. Local colour maps (status / level / tone, any name)
  21. `<table>` elements
  22. Primary button class strings (accent bg + white text)

| Phase | HEAD | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 | 9 | 10 | 11 | 12 | 13 | 14 | 15 | 16 | 17 | 18 | 19 | 20 | 21 | 22 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| baseline | 01c484d | 12 | 8 | 111 | 66 | 38 | 25 | 6 | 71 | 18 | 1 | 15 | 18 | 218 | 32 | 4 | 6 | 2 | 6 | 20 | 19 | 22 | 35 |
| Gate bootstrap | 4d7e35a | 12 | 8 | 111 | 66 | 38 | 25 | 6 | 71 | 18 | 1 | 15 | 18 | 218 | 32 | 4 | 6 | 2 | 6 | 20 | 19 | 22 | 35 |
| Phase 5 — Table system | aaf65a4 | 17 | 9 | 102 | 64 | 36 | 33 | 10 | 74 | 12 | 0 | 17 | 12 | 175 | 18 | 6 | 6 | 0 | 6 | 1 | 0 | 23 | 37 |
