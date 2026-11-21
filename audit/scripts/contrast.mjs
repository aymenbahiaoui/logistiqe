// WCAG 2.2 contrast audit of the design tokens, both themes.
//
//   node audit/scripts/contrast.mjs        (writes audit/contrast.md, exit 1 on any failure)
//
// Reads the token values from resources/js/index.css (:root = light,
// .dark = dark), so the audit always matches what ships. Pairs are the ones
// the components actually use; text needs 4.5:1, UI boundaries and graphical
// objects (input borders, focus ring, status dots, chart series) need 3:1.

import { readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { BASELINE_SHA, REPO_ROOT } from "./scope.mjs";

const css = readFileSync(join(REPO_ROOT, "resources/js/index.css"), "utf8");
const block = (selector) => {
  const start = css.indexOf(`\n${selector} {`);
  const body = css.slice(start, css.indexOf("\n}", start));
  return Object.fromEntries([...body.matchAll(/--([\w-]+):\s*(#[0-9a-fA-F]{6})\s*;/g)].map((m) => [m[1], m[2]]));
};
const themes = { light: block(":root"), dark: { ...block(":root"), ...block(".dark") } };

const lum = (hex) => {
  const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255);
  const f = (c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
  return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b);
};
const ratio = (a, b) => {
  const [x, y] = [lum(a), lum(b)].sort((m, n) => n - m);
  return (x + 0.05) / (y + 0.05);
};

const TEXT = 4.5;
const UI = 3;
const pairs = [
  // [foreground token, background token, minimum, where it is used]
  ["fg", "canvas", TEXT, "primary text on page"],
  ["fg", "surface", TEXT, "primary text on panels"],
  ["fg-secondary", "surface", TEXT, "secondary text"],
  ["fg-secondary", "hover", TEXT, "secondary text on hovered row"],
  ["fg-muted", "surface", TEXT, "meta text, column headers on panels"],
  ["fg-muted", "canvas", TEXT, "meta text on page"],
  ["fg-muted", "raised", TEXT, "column headers on sticky header"],
  ["fg-muted", "hover", TEXT, "meta text on hovered row"],
  ["fg-muted", "pressed", TEXT, "meta text on selected row"],
  ["accent-text", "surface", TEXT, "links, active nav text"],
  ["accent-text", "canvas", TEXT, "links on page"],
  ["accent-text", "accent-subtle", TEXT, "active nav item"],
  ["accent-fg", "accent", TEXT, "primary button label"],
  ["accent-fg", "accent-hover", TEXT, "primary button label, hover"],
  ["success", "success-subtle", TEXT, "success chip"],
  ["success", "surface", TEXT, "success text"],
  ["warning", "warning-subtle", TEXT, "warning chip"],
  ["warning", "surface", TEXT, "warning text"],
  ["danger", "danger-subtle", TEXT, "danger chip"],
  ["danger", "surface", TEXT, "danger text, field errors"],
  ["info", "info-subtle", TEXT, "info chip"],
  ["info", "surface", TEXT, "info text"],
  ["line-strong", "surface", UI, "input, checkbox and select borders"],
  ["line-strong", "canvas", UI, "input borders on page"],
  ["focus", "surface", UI, "focus ring"],
  ["focus", "canvas", UI, "focus ring on page"],
  ["accent", "surface", UI, "accent fills (selected checkbox, primary series)"],
  ["success", "surface", UI, "status dot"],
  ["warning", "surface", UI, "status dot"],
  ["danger", "surface", UI, "status dot"],
  ["info", "surface", UI, "status dot"],
  ["chart-1", "surface", UI, "chart series 1"],
  ["chart-2", "surface", UI, "chart series 2"],
  ["chart-3", "surface", UI, "chart series 3"],
  ["chart-4", "surface", UI, "chart series 4"],
  ["chart-5", "surface", UI, "chart series 5"],
  ["chart-6", "surface", UI, "chart series 6"],
];

const lines = [
  "# Contrast audit — design tokens",
  "",
  "- command: `node audit/scripts/contrast.mjs`",
  `- baseline SHA: ${BASELINE_SHA}`,
  "- source: token values parsed from resources/js/index.css (`:root` = light, `.dark` = dark)",
  "- thresholds: text 4.5:1 (WCAG 1.4.3), UI boundaries and graphical objects 3:1 (WCAG 1.4.11)",
  "",
];
let failures = 0;
for (const [name, t] of Object.entries(themes)) {
  lines.push(`## ${name}`, "", "| Foreground | Background | Ratio | Min | Result | Use |", "|---|---|---|---|---|---|");
  for (const [fg, bg, min, use] of pairs) {
    if (!t[fg] || !t[bg]) {
      lines.push(`| ${fg} | ${bg} | — | ${min} | MISSING TOKEN | ${use} |`);
      failures++;
      continue;
    }
    const r = ratio(t[fg], t[bg]);
    const ok = r >= min;
    if (!ok) failures++;
    lines.push(`| ${fg} \`${t[fg]}\` | ${bg} \`${t[bg]}\` | ${r.toFixed(2)} | ${min} | ${ok ? "pass" : "**FAIL**"} | ${use} |`);
  }
  lines.push("");
}
lines.push(`**Result: ${failures === 0 ? "all pairs pass in both themes" : `${failures} failure(s)`}.**`, "");
writeFileSync(join(REPO_ROOT, "audit", "contrast.md"), lines.join("\n"), "utf8");
console.log(failures ? `contrast: ${failures} failure(s)` : "contrast: all pairs pass");
for (const l of lines.filter((x) => x.includes("FAIL") || x.includes("MISSING"))) console.log(l);
process.exit(failures ? 1 : 0);
