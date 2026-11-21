# Contrast audit — design tokens

- command: `node audit/scripts/contrast.mjs`
- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- source: token values parsed from resources/js/index.css (`:root` = light, `.dark` = dark)
- thresholds: text 4.5:1 (WCAG 1.4.3), UI boundaries and graphical objects 3:1 (WCAG 1.4.11)

## light

| Foreground | Background | Ratio | Min | Result | Use |
|---|---|---|---|---|---|
| fg `#111827` | canvas `#f4f6f8` | 16.37 | 4.5 | pass | primary text on page |
| fg `#111827` | surface `#ffffff` | 17.74 | 4.5 | pass | primary text on panels |
| fg-secondary `#424e5e` | surface `#ffffff` | 8.46 | 4.5 | pass | secondary text |
| fg-secondary `#424e5e` | hover `#eff2f5` | 7.53 | 4.5 | pass | secondary text on hovered row |
| fg-muted `#576271` | surface `#ffffff` | 6.19 | 4.5 | pass | meta text, column headers on panels |
| fg-muted `#576271` | canvas `#f4f6f8` | 5.72 | 4.5 | pass | meta text on page |
| fg-muted `#576271` | raised `#f8f9fb` | 5.88 | 4.5 | pass | column headers on sticky header |
| fg-muted `#576271` | hover `#eff2f5` | 5.51 | 4.5 | pass | meta text on hovered row |
| fg-muted `#576271` | pressed `#e4e8ee` | 5.04 | 4.5 | pass | meta text on selected row |
| accent-text `#1d4ed8` | surface `#ffffff` | 6.70 | 4.5 | pass | links, active nav text |
| accent-text `#1d4ed8` | canvas `#f4f6f8` | 6.19 | 4.5 | pass | links on page |
| accent-text `#1d4ed8` | accent-subtle `#eaf1fe` | 5.91 | 4.5 | pass | active nav item |
| accent-fg `#ffffff` | accent `#2563eb` | 5.17 | 4.5 | pass | primary button label |
| accent-fg `#ffffff` | accent-hover `#1d4ed8` | 6.70 | 4.5 | pass | primary button label, hover |
| success `#067647` | success-subtle `#edfcf2` | 5.37 | 4.5 | pass | success chip |
| success `#067647` | surface `#ffffff` | 5.69 | 4.5 | pass | success text |
| warning `#a14200` | warning-subtle `#fff8e8` | 6.02 | 4.5 | pass | warning chip |
| warning `#a14200` | surface `#ffffff` | 6.37 | 4.5 | pass | warning text |
| danger `#b42318` | danger-subtle `#fef2f1` | 6.01 | 4.5 | pass | danger chip |
| danger `#b42318` | surface `#ffffff` | 6.57 | 4.5 | pass | danger text, field errors |
| info `#0b5fa5` | info-subtle `#eef7ff` | 6.07 | 4.5 | pass | info chip |
| info `#0b5fa5` | surface `#ffffff` | 6.57 | 4.5 | pass | info text |
| line-strong `#7e8897` | surface `#ffffff` | 3.59 | 3 | pass | input, checkbox and select borders |
| line-strong `#7e8897` | canvas `#f4f6f8` | 3.31 | 3 | pass | input borders on page |
| focus `#2563eb` | surface `#ffffff` | 5.17 | 3 | pass | focus ring |
| focus `#2563eb` | canvas `#f4f6f8` | 4.77 | 3 | pass | focus ring on page |
| accent `#2563eb` | surface `#ffffff` | 5.17 | 3 | pass | accent fills (selected checkbox, primary series) |
| success `#067647` | surface `#ffffff` | 5.69 | 3 | pass | status dot |
| warning `#a14200` | surface `#ffffff` | 6.37 | 3 | pass | status dot |
| danger `#b42318` | surface `#ffffff` | 6.57 | 3 | pass | status dot |
| info `#0b5fa5` | surface `#ffffff` | 6.57 | 3 | pass | status dot |
| chart-1 `#2563eb` | surface `#ffffff` | 5.17 | 3 | pass | chart series 1 |
| chart-2 `#b45f06` | surface `#ffffff` | 4.58 | 3 | pass | chart series 2 |
| chart-3 `#0d7d62` | surface `#ffffff` | 5.09 | 3 | pass | chart series 3 |
| chart-4 `#b4457f` | surface `#ffffff` | 5.12 | 3 | pass | chart series 4 |
| chart-5 `#5b6b7f` | surface `#ffffff` | 5.45 | 3 | pass | chart series 5 |
| chart-6 `#0b8bc4` | surface `#ffffff` | 3.82 | 3 | pass | chart series 6 |

## dark

| Foreground | Background | Ratio | Min | Result | Use |
|---|---|---|---|---|---|
| fg `#e7ecf2` | canvas `#0a0f16` | 16.18 | 4.5 | pass | primary text on page |
| fg `#e7ecf2` | surface `#10161f` | 15.28 | 4.5 | pass | primary text on panels |
| fg-secondary `#b3becb` | surface `#10161f` | 9.64 | 4.5 | pass | secondary text |
| fg-secondary `#b3becb` | hover `#1a2230` | 8.47 | 4.5 | pass | secondary text on hovered row |
| fg-muted `#8b97a7` | surface `#10161f` | 6.12 | 4.5 | pass | meta text, column headers on panels |
| fg-muted `#8b97a7` | canvas `#0a0f16` | 6.48 | 4.5 | pass | meta text on page |
| fg-muted `#8b97a7` | raised `#151c27` | 5.77 | 4.5 | pass | column headers on sticky header |
| fg-muted `#8b97a7` | hover `#1a2230` | 5.38 | 4.5 | pass | meta text on hovered row |
| fg-muted `#8b97a7` | pressed `#222c3b` | 4.75 | 4.5 | pass | meta text on selected row |
| accent-text `#7aa6ff` | surface `#10161f` | 7.54 | 4.5 | pass | links, active nav text |
| accent-text `#7aa6ff` | canvas `#0a0f16` | 7.98 | 4.5 | pass | links on page |
| accent-text `#7aa6ff` | accent-subtle `#13213a` | 6.68 | 4.5 | pass | active nav item |
| accent-fg `#ffffff` | accent `#2563eb` | 5.17 | 4.5 | pass | primary button label |
| accent-fg `#ffffff` | accent-hover `#1f56d6` | 6.25 | 4.5 | pass | primary button label, hover |
| success `#4ccf8f` | success-subtle `#0d241a` | 8.28 | 4.5 | pass | success chip |
| success `#4ccf8f` | surface `#10161f` | 9.19 | 4.5 | pass | success text |
| warning `#f5b33d` | warning-subtle `#2a1d08` | 8.92 | 4.5 | pass | warning chip |
| warning `#f5b33d` | surface `#10161f` | 9.85 | 4.5 | pass | warning text |
| danger `#f8796f` | danger-subtle `#2a1213` | 6.66 | 4.5 | pass | danger chip |
| danger `#f8796f` | surface `#10161f` | 6.88 | 4.5 | pass | danger text, field errors |
| info `#5db3f5` | info-subtle `#0c1f33` | 7.33 | 4.5 | pass | info chip |
| info `#5db3f5` | surface `#10161f` | 7.98 | 4.5 | pass | info text |
| line-strong `#5e6b7c` | surface `#10161f` | 3.35 | 3 | pass | input, checkbox and select borders |
| line-strong `#5e6b7c` | canvas `#0a0f16` | 3.54 | 3 | pass | input borders on page |
| focus `#5b8ff5` | surface `#10161f` | 5.79 | 3 | pass | focus ring |
| focus `#5b8ff5` | canvas `#0a0f16` | 6.12 | 3 | pass | focus ring on page |
| accent `#2563eb` | surface `#10161f` | 3.51 | 3 | pass | accent fills (selected checkbox, primary series) |
| success `#4ccf8f` | surface `#10161f` | 9.19 | 3 | pass | status dot |
| warning `#f5b33d` | surface `#10161f` | 9.85 | 3 | pass | status dot |
| danger `#f8796f` | surface `#10161f` | 6.88 | 3 | pass | status dot |
| info `#5db3f5` | surface `#10161f` | 7.98 | 3 | pass | status dot |
| chart-1 `#5b8ff5` | surface `#10161f` | 5.79 | 3 | pass | chart series 1 |
| chart-2 `#e1a03c` | surface `#10161f` | 8.04 | 3 | pass | chart series 2 |
| chart-3 `#3fbf98` | surface `#10161f` | 7.88 | 3 | pass | chart series 3 |
| chart-4 `#e07bb0` | surface `#10161f` | 6.60 | 3 | pass | chart series 4 |
| chart-5 `#95a3b6` | surface `#10161f` | 7.08 | 3 | pass | chart series 5 |
| chart-6 `#4fc3f0` | surface `#10161f` | 8.99 | 3 | pass | chart series 6 |

**Result: all pairs pass in both themes.**
