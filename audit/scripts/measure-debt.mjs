// Measures design debt in two columns — in scope (authenticated app) and
// excluded (landing + dead code) — using the exclusion list in scope.mjs.
//
//   node audit/scripts/measure-debt.mjs --label before   (writes audit/debt-before.md)
//   node audit/scripts/measure-debt.mjs --label after    (writes audit/debt-after.md)
//
// Class-based metrics are computed on string contents only (string literals,
// template-literal text, JSX attribute strings), parsed with Babel, so class
// names quoted in comments and docblocks are not counted. Each class token is
// split into variants and base ("dark:hover:bg-white/5" -> base "bg-white/5").

import { readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { parse } from "@babel/parser";
import _traverse from "@babel/traverse";
import { REPO_ROOT, headerLines, isExcluded, listSourceFiles } from "./scope.mjs";

const traverse = _traverse.default ?? _traverse;

const labelIdx = process.argv.indexOf("--label");
const label = labelIdx > -1 ? process.argv[labelIdx + 1] : "before";
const COMMAND = `node audit/scripts/measure-debt.mjs --label ${label}`;
const OUT_FILE = join(REPO_ROOT, "audit", `debt-${label}.md`);

// ------------------------------------------------------------- patterns ---

const COLOR_PREFIX =
  "(?:text|bg|border(?:-[xytrblse])?|ring(?:-offset)?|divide|fill|stroke|outline|placeholder|from|via|to|decoration|accent|caret|shadow)";
const ALPHA = "(?:\\/(\\[[^\\]]+\\]|[\\d.]+))?";
// Redesign token names (resources/js/index.css) are counted alongside the
// Tailwind palette so a migrated class still registers: a type-scale token is
// a font size, a neutral token is a grey, an accent/semantic token is a hue.
const TYPE_TOKENS = "label|meta|body|heading|title|display";
const NEUTRAL_TOKENS = "canvas|surface|raised|hover|pressed|line-subtle|line-strong|line|fg-secondary|fg-muted|fg";
const TONE_TOKENS = "accent|success|warning|danger|info";
const RE = {
  fontSize: new RegExp(`^text-(xs|sm|base|lg|xl|[2-9]xl|\\[[\\d.]+(?:px|rem|em)\\]|${TYPE_TOKENS})$`),
  radius: /^rounded(?:-(?:t|r|b|l|s|e|tl|tr|br|bl|ss|se|es|ee))?(?:-(none|xs|sm|md|lg|xl|2xl|3xl|4xl|full|\[[^\]]+\]))?$/,
  grey: new RegExp(`^${COLOR_PREFIX}-(slate|gray|zinc|neutral|stone|navy|ink|white|black)(?:-(\\d+))?${ALPHA}$`),
  greyToken: new RegExp(`^${COLOR_PREFIX}-(${NEUTRAL_TOKENS})${ALPHA}$`),
  hue: new RegExp(
    `^${COLOR_PREFIX}-(red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|brand)-(\\d+)${ALPHA}$`
  ),
  hueToken: new RegExp(`^${COLOR_PREFIX}-(${TONE_TOKENS})(?:-(subtle|line|hover|fg|text))?${ALPHA}$`),
  arbitraryPx: /\[-?\d+(?:\.\d+)?px\]/g,
  shadow: /^(?:drop-)?shadow(?:-.+)?$/,
  blur: /^(?:backdrop-)?blur(?:-.+)?$/,
  gradientClass: /^bg-(?:gradient|linear|radial|conic)-/,
  gradientCss: /(?:linear|radial|conic)-gradient\(/g,
  translate: /^-translate-[xy]-/,
  hex: /#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})\b/g,
  spacing:
    /^-?(?:p|px|py|pt|pr|pb|pl|ps|pe|m|mx|my|mt|mr|mb|ml|ms|me|gap|gap-x|gap-y|space-x|space-y|inset|inset-x|inset-y|top|right|bottom|left|start|end)-(\d+(?:\.\d+)?|px)$/,
};
const ON_SCALE = new Set(["0", "1", "2", "3", "4", "5", "6", "8", "10", "12"]); // x4px: 0..48

function splitToken(token) {
  // Split on ":" outside brackets: "min-[1440px]:hover:bg-x" -> ["min-[1440px]", "hover", "bg-x"]
  const parts = [];
  let depth = 0;
  let cur = "";
  for (const ch of token) {
    if (ch === "[") depth++;
    if (ch === "]") depth--;
    if (ch === ":" && depth === 0) {
      parts.push(cur);
      cur = "";
    } else cur += ch;
  }
  parts.push(cur);
  const base = parts.pop().replace(/^!/, "");
  return { variants: parts, base };
}

// ---------------------------------------------------------- accumulators ---

const newBucket = () => ({
  files: 0,
  fontSize: new Map(),
  radius: new Map(),
  grey: new Map(),
  hue: new Map(),
  hueFamily: new Map(),
  hex: [],
  style: [],
  arbitraryPx: new Map(),
  shadow: 0,
  shadowKinds: new Map(),
  blur: 0,
  gradient: 0,
  hoverLift: 0,
  shellCopies: [],
  classMaps: [],
  tables: new Map(),
  primaryButtons: 0,
  framerMotion: [],
  offScaleSpacing: new Map(),
  chartFontSize: new Map(),
});
const buckets = { inScope: newBucket(), excluded: newBucket() };
const bump = (map, k, n = 1) => map.set(k, (map.get(k) ?? 0) + n);
const total = (map) => [...map.values()].reduce((a, b) => a + b, 0);

function scanString(b, value, rel, line) {
  for (const m of value.match(RE.hex) ?? []) b.hex.push(`${rel}:${line} ${m}`);
  b.gradient += (value.match(RE.gradientCss) ?? []).length;

  const tokens = value.split(/\s+/).filter(Boolean);
  const bases = new Set();
  for (const token of tokens) {
    for (const m of token.match(RE.arbitraryPx) ?? []) bump(b.arbitraryPx, m);
    const { variants, base } = splitToken(token);
    bases.add(base);
    let m;
    if ((m = base.match(RE.fontSize))) bump(b.fontSize, `text-${m[1]}`);
    if ((m = base.match(RE.radius))) bump(b.radius, m[1] ?? "DEFAULT");
    if ((m = base.match(RE.grey))) bump(b.grey, `${m[1]}${m[2] ? `-${m[2]}` : ""}${m[3] ? `/${m[3]}` : ""}`);
    if ((m = base.match(RE.greyToken))) bump(b.grey, `${m[1]}${m[2] ? `/${m[2]}` : ""}`);
    if ((m = base.match(RE.hue))) {
      bump(b.hue, `${m[1]}-${m[2]}${m[3] ? `/${m[3]}` : ""}`);
      bump(b.hueFamily, m[1]);
    } else if ((m = base.match(RE.hueToken))) {
      bump(b.hue, `${m[1]}${m[2] ? `-${m[2]}` : ""}${m[3] ? `/${m[3]}` : ""}`);
      bump(b.hueFamily, m[1]);
    }
    if (RE.shadow.test(base)) {
      b.shadow++;
      bump(b.shadowKinds, base);
    }
    if (RE.blur.test(base)) b.blur++;
    if (RE.gradientClass.test(base)) b.gradient++;
    if (RE.translate.test(base) && variants.some((v) => /hover/.test(v))) b.hoverLift++;
    if ((m = base.match(RE.spacing)) && !ON_SCALE.has(m[1])) bump(b.offScaleSpacing, base.replace(/^-/, ""));
  }
  const accentBg = bases.has("bg-brand-600") || bases.has("bg-accent");
  if (accentBg && (bases.has("text-white") || bases.has("text-accent-fg"))) b.primaryButtons++;
}

// --------------------------------------------------------------- scanning ---

// A local colour map: any object literal with >= 2 values carrying a hue class.
const HUE_CLASS =
  /\b(?:bg|text|border|ring|fill|stroke|from|to)-(?:red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|brand)-\d/;

for (const { rel, abs, category } of listSourceFiles()) {
  if (category === "i18n") continue; // copy, not presentation
  const b = isExcluded(category) ? buckets.excluded : buckets.inScope;
  b.files++;
  const code = readFileSync(abs, "utf8");
  const ast = parse(code, { sourceType: "module", plugins: ["jsx"] });

  traverse(ast, {
    ImportDeclaration(p) {
      const src = p.node.source.value;
      if (/\/SidebarNav$/.test(src)) b.shellCopies.push(rel);
      if (src === "framer-motion") b.framerMotion.push(rel);
      p.skip();
    },
    StringLiteral(p) {
      const parent = p.parentPath;
      if ((parent.isObjectProperty() && parent.node.key === p.node && !parent.node.computed)) return;
      scanString(b, p.node.value, rel, p.node.loc.start.line);
    },
    TemplateLiteral(p) {
      for (const q of p.node.quasis) scanString(b, q.value.cooked ?? q.value.raw, rel, q.loc.start.line);
    },
    JSXAttribute(p) {
      const name = p.node.name.name;
      if (name === "style" && p.node.value?.type === "JSXExpressionContainer") {
        const literal = p.node.value.expression.type === "ObjectExpression";
        b.style.push(`${rel}:${p.node.loc.start.line}${literal ? "" : " (non-literal)"}`);
      }
      if (name === "fontSize" && p.node.value) {
        const v = p.node.value.type === "StringLiteral" ? p.node.value.value : code.slice(p.node.value.start, p.node.value.end);
        bump(b.chartFontSize, String(v).replace(/[{}]/g, ""));
      }
    },
    ObjectProperty(p) {
      const k = p.node.key.name ?? p.node.key.value;
      if (k === "fontSize" && ["NumericLiteral", "StringLiteral"].includes(p.node.value.type)) {
        bump(b.chartFontSize, String(p.node.value.value));
      }
    },
    JSXOpeningElement(p) {
      if (p.node.name.name === "table") bump(b.tables, rel);
    },
    VariableDeclarator(p) {
      const { id, init } = p.node;
      if (id.type !== "Identifier" || init?.type !== "ObjectExpression") return;
      const coloured = init.properties.filter(
        (prop) => prop.type === "ObjectProperty" && HUE_CLASS.test(code.slice(prop.value.start, prop.value.end))
      ).length;
      if (coloured >= 2) b.classMaps.push(`${rel}:${init.loc.start.line} ${id.name} (${coloured} coloured keys)`);
    },
  });
  if (rel.endsWith("SidebarNav.jsx")) b.shellCopies = b.shellCopies.filter((f) => f !== rel);
}

// Files outside resources/js that the targets also cover.
const blade = readFileSync(join(REPO_ROOT, "resources/views/app.blade.php"), "utf8");
const css = readFileSync(join(REPO_ROOT, "resources/js/index.css"), "utf8");
const bladeHex = blade.match(RE.hex) ?? [];
const bladeFonts = [...blade.matchAll(/fonts\.(?:bunny\.net|googleapis\.com)[^"']*/g)].map((m) => m[0]);
const cssHex = css.match(RE.hex) ?? [];

// ----------------------------------------------------------------- report ---

const I = buckets.inScope;
const X = buckets.excluded;
const distinct = (m) => m.size;
const radiusCount = (bk, k) => bk.radius.get(k) ?? 0;

const rows = [
  // [metric, phase1, inScope, excluded, target]
  ["Font sizes (distinct)", "16", distinct(I.fontSize), distinct(X.fontSize), "6"],
  ["Border radii (distinct)", "9", distinct(I.radius), distinct(X.radius), "3 (4 / 6 / 8 px)"],
  ["`rounded-full`", "184", radiusCount(I, "full"), radiusCount(X, "full"), "avatars and status dots only"],
  ["`rounded-2xl`", "101", radiusCount(I, "2xl"), radiusCount(X, "2xl"), "0"],
  ["`rounded-xl`", "61", radiusCount(I, "xl"), radiusCount(X, "xl"), "0"],
  ["Grey shades (distinct colour values)", "34 ¹", distinct(I.grey), distinct(X.grey), "11 neutral token steps"],
  ["Hues (distinct families)", "—", distinct(I.hueFamily), distinct(X.hueFamily), "1 accent + 5 semantic"],
  ["Hues (distinct shade values)", "69 ¹", distinct(I.hue), distinct(X.hue), "—"],
  ["Hex colours in JS/JSX", "19", I.hex.length, X.hex.length, "0"],
  ["Hex colours in app.blade.php", "—", bladeHex.length, "—", "0"],
  ["Inline `style={…}`", "23", I.style.length, X.style.length, "0 except runtime-computed (listed)"],
  ["Arbitrary px values (distinct)", "19", distinct(I.arbitraryPx), distinct(X.arbitraryPx), "0"],
  ["Arbitrary px values (occurrences)", "—", total(I.arbitraryPx), total(X.arbitraryPx), "0"],
  ["Shadow utilities (occurrences)", "75 ²", I.shadow, X.shadow, "overlays and sticky headers only"],
  ["Shadow utilities (distinct)", "—", distinct(I.shadowKinds), distinct(X.shadowKinds), "2 tokens"],
  ["Blur utilities", "9 ²", I.blur, X.blur, "0"],
  ["Gradients", "7 ²", I.gradient, X.gradient, "0 (landing excluded)"],
  ["Hover lift (`hover:-translate-*`)", "6", I.hoverLift, X.hoverLift, "0"],
  ["App shell copies (files importing SidebarNav)", "20", I.shellCopies.length, X.shellCopies.length, "1 shared AppLayout"],
  ["Local colour maps (status / level / tone, any name)", "per page", I.classMaps.length, X.classMaps.length, "0 outside the shared status module"],
  ["`<table>` elements", "34 ²", total(I.tables), total(X.tables), "all via shared table primitives"],
  ["Primary button class strings (accent bg + white text)", "~95 ³", I.primaryButtons, X.primaryButtons, "1 Button primitive"],
];
const extra = [
  ["Off-scale spacing utilities (occurrences)", total(I.offScaleSpacing), total(X.offScaleSpacing), "0 (4px scale)"],
  ["Off-scale spacing utilities (distinct)", distinct(I.offScaleSpacing), distinct(X.offScaleSpacing), "0"],
  ["Numeric `fontSize` props (charts, distinct)", distinct(I.chartFontSize), distinct(X.chartFontSize), "within the 6 type sizes"],
  ["framer-motion imports", I.framerMotion.length, X.framerMotion.length, "0 in scope; landing keeps it"],
];

const dist = (m) =>
  [...m]
    .sort((a, b) => b[1] - a[1] || String(a[0]).localeCompare(String(b[0])))
    .map(([k, n]) => `\`${k}\` ${n}`)
    .join(" · ") || "none";
const list = (arr) => (arr.length ? arr.map((s) => `- \`${s}\``).join("\n") : "- none");

const out = [
  `# Design debt — ${label}`,
  "",
  ...headerLines(label, COMMAND, "-"),
  `- files measured: in scope ${I.files} (categories app + data), excluded ${X.files} (landing + dead code); i18n/** not measured (copy, not presentation)`,
  "",
  "## Acceptance table",
  "",
  "| Metric | Phase 1 (context, all JSX) | In scope | Excluded | Target |",
  "|---|---|---|---|---|",
  ...rows.map((r) => `| ${r.join(" | ")} |`),
  "",
  "¹ Phase 1 counted `prefix-colour` pairs (`text-slate-500` and `bg-slate-500` as two); this table counts distinct colour values regardless of utility prefix, which is what the token-step target means.  ",
  "² Phase 1 used a regex over raw source text, including comments and docblocks; these counts read string contents only.  ",
  "³ Phase 1 counted every `bg-brand-600`; this counts strings that carry an accent background (`bg-brand-600` or the `bg-accent` token) together with white text (`text-white` or `text-accent-fg`).",
  "",
  "Additional metrics (no Phase 1 figure):",
  "",
  "| Metric | In scope | Excluded | Target |",
  "|---|---|---|---|",
  ...extra.map((r) => `| ${r.join(" | ")} |`),
  "",
  "## Definitions",
  "",
  "- **Font sizes**: base class matching `text-(xs|sm|base|lg|xl|2xl…9xl|[Npx|rem|em])` or a redesign type token `text-(label|meta|body|heading|title|display)`.",
  "- **Radii**: `rounded`, `rounded-{side}`, `rounded-{size}`; distinct by size (`DEFAULT` = bare `rounded`).",
  "- **Grey / hue**: colour utilities (`text`, `bg`, `border*`, `ring*`, `divide`, `fill`, `stroke`, `outline`, `placeholder`, `from/via/to`, `decoration`, `accent`, `caret`, `shadow`) by colour value incl. alpha. Greys: slate, gray, zinc, neutral, stone, navy, ink, white, black, plus the redesign neutral tokens (canvas, surface, raised, hover, pressed, line-subtle, line, line-strong, fg-muted, fg-secondary, fg). Hues: the Tailwind hue families plus `brand`, plus the redesign tone tokens (accent, success, warning, danger, info and their -subtle/-line/-hover/-fg/-text variants), each tone counted as one family.",
  "- **Hex**: `#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa` inside string contents.",
  "- **Shadow / blur / gradient / hover lift**: base classes `shadow*` and `drop-shadow*`; `blur*` and `backdrop-blur*`; `bg-gradient|linear|radial|conic-*` plus CSS `*-gradient(` in strings; `-translate-x|y-*` under any `hover` variant.",
  "- **Local colour maps**: any `const x = { … }` object literal (any name, any scope) in which ≥2 values carry a hue colour class (`bg|text|border|ring|fill|stroke|from|to-<hue>-<n>`). Detected by content, not name, so `dotClass` / `levelClass` count like `statusStyles`. Listed below.",
  "- **Off-scale spacing**: padding/margin/gap/space/inset utilities whose step is not one of 0, 1, 2, 3, 4, 5, 6, 8, 10, 12 (×4px) or is `px`.",
  "",
  "## In-scope detail",
  "",
  `**Font sizes:** ${dist(I.fontSize)}`,
  "",
  `**Radii:** ${dist(I.radius)}`,
  "",
  `**Grey values:** ${dist(I.grey)}`,
  "",
  `**Hue families:** ${dist(I.hueFamily)}`,
  "",
  `**Hue values:** ${dist(I.hue)}`,
  "",
  `**Arbitrary px:** ${dist(I.arbitraryPx)}`,
  "",
  `**Off-scale spacing:** ${dist(I.offScaleSpacing)}`,
  "",
  `**Chart fontSize values:** ${dist(I.chartFontSize)}`,
  "",
  "**Hex sites:**",
  "",
  list(I.hex),
  "",
  "**Inline style sites:**",
  "",
  list(I.style),
  "",
  "**Local colour maps:**",
  "",
  list(I.classMaps),
  "",
  "**App shell copies:**",
  "",
  list(I.shellCopies),
  "",
  "**`<table>` per file:**",
  "",
  list([...I.tables].map(([f, n]) => `${f} ×${n}`)),
  "",
  "**framer-motion imports (in scope):**",
  "",
  list(I.framerMotion),
  "",
  "## Outside resources/js",
  "",
  `- \`resources/views/app.blade.php\`: hex ${bladeHex.length ? bladeHex.map((h) => `\`${h}\``).join(", ") : "none"}; font CDN ${bladeFonts.length ? bladeFonts.map((f) => `\`${f}\``).join(", ") : "none"}`,
  `- \`resources/js/index.css\`: ${cssHex.length} hex values (token definitions live here by design; not a target)`,
  "",
  "## Excluded detail (context only)",
  "",
  `**Font sizes:** ${dist(X.fontSize)}`,
  "",
  `**Radii:** ${dist(X.radius)}`,
  "",
  `**framer-motion imports:** ${X.framerMotion.length}`,
  "",
];

writeFileSync(OUT_FILE, out.join("\n"), "utf8");
// Machine-readable copy of the acceptance table, read by gate.mjs.
writeFileSync(
  OUT_FILE.replace(/\.md$/, ".json"),
  JSON.stringify(
    {
      label,
      rows: rows.map(([metric, phase1, inScope, excluded, target]) => ({ metric, phase1, inScope, excluded, target })),
      extra: extra.map(([metric, inScope, excluded, target]) => ({ metric, inScope, excluded, target })),
    },
    null,
    2
  ) + "\n",
  "utf8"
);
console.log(`wrote ${OUT_FILE}`);
