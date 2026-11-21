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
| baseline | 01c484d | 16 | 9 | 139 | 73 | 46 | 31 | 6 | 76 | 20 | 1 | 18 | 19 | 223 | 50 | 10 | 9 | 6 | 6 | 20 | 19 | 22 | 43 |
| Gate bootstrap | 4d7e35a | 12 | 8 | 111 | 66 | 38 | 25 | 6 | 71 | 18 | 1 | 15 | 18 | 218 | 32 | 4 | 6 | 2 | 6 | 20 | 19 | 22 | 35 |
| L1 — Landing in scope | 5412f1c | 15 | 9 | 41 | 7 | 8 | 36 | 6 | 35 | 3 | 0 | 9 | 3 | 5 | 27 | 10 | 3 | 4 | 0 | 1 | 0 | 2 | 12 |
| L2 — Landing shell | c42bd37 | 15 | 9 | 39 | 7 | 8 | 35 | 6 | 35 | 3 | 0 | 9 | 3 | 5 | 27 | 10 | 2 | 4 | 0 | 1 | 0 | 2 | 9 |
| L3 — Landing hero | bd5ffd8 | 14 | 8 | 34 | 7 | 6 | 32 | 6 | 34 | 1 | 0 | 9 | 3 | 5 | 23 | 9 | 0 | 4 | 0 | 1 | 0 | 2 | 8 |
| L4 — Landing sections (pass) | 8781d4f | 7 | 6 | 30 | 0 | 0 | 15 | 5 | 17 | 1 | 0 | 9 | 0 | 0 | 9 | 2 | 0 | 0 | 0 | 1 | 0 | 2 | 8 |
| L4 — Landing sections | 8781d4f | 7 | 6 | 21 | 0 | 0 | 15 | 5 | 17 | 1 | 0 | 9 | 0 | 0 | 9 | 2 | 0 | 0 | 0 | 1 | 0 | 2 | 8 |
| L5 — Landing sweep | da04f7a | 6 | 5 | 21 | 0 | 0 | 15 | 5 | 17 | 1 | 0 | 9 | 0 | 0 | 9 | 2 | 0 | 0 | 0 | 1 | 0 | 2 | 6 |
| (unnamed) | 7343478 | 6 | 5 | 21 | 0 | 0 | 15 | 5 | 17 | 1 | 0 | 9 | 0 | 0 | 9 | 2 | 0 | 0 | 0 | 1 | 0 | 2 | 6 |
