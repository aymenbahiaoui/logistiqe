// Rewrites legacy Tailwind classes to the redesign tokens in the given files.
//
//   node audit/scripts/codemod-tokens.mjs resources/js/Pages/Achats.jsx [...]
//
// Scope: only class strings — `className="..."`, `className={`...`}` template
// text, and `const xxxClass = "..."` constants. Never text, never other
// attributes, so the string gate (extract-strings) is unaffected by design.
// Each class token is mapped on its own:
//   - every `dark:` colour variant is dropped (tokens switch with the theme)
//   - greys -> neutral tokens, palette hues -> tones, brand -> accent
//   - arbitrary / Tailwind font sizes -> the six type tokens
//   - rounded-2xl/xl -> rounded-md, rounded-lg -> rounded-sm, pills -> rounded-sm
//   - half-step spacing (x.5) -> the next 4px step
//   - decorative shadow, blur, gradient and hover lift removed
// Prints the number of class strings changed per file.

import { readFileSync, writeFileSync } from "node:fs";

const COLOR_PREFIX = /^(text|bg|border(?:-[xytrblse])?|divide|ring|placeholder|fill|stroke|from|via|to|outline|accent|decoration|caret|shadow)-/;

const MAP = {
  // neutrals
  "text-slate-900": "text-fg", "text-slate-800": "text-fg", "text-black": "text-fg",
  "text-slate-700": "text-fg-secondary", "text-slate-600": "text-fg-secondary",
  "text-slate-500": "text-fg-muted", "text-slate-400": "text-fg-muted", "text-slate-300": "text-fg-muted",
  "bg-white": "bg-surface", "bg-slate-50": "bg-raised", "bg-slate-100": "bg-hover", "bg-slate-200": "bg-pressed", "bg-slate-300": "bg-line-strong", "bg-slate-400": "bg-fg-muted",
  "border-slate-100": "border-line-subtle", "border-slate-200": "border-line", "border-slate-300": "border-line-strong",
  "divide-slate-100": "divide-line-subtle", "divide-slate-200": "divide-line",
  "placeholder:text-slate-400": "placeholder:text-fg-muted",
  "hover:bg-slate-50": "hover:bg-hover", "hover:bg-slate-100": "hover:bg-hover",
  "hover:text-slate-900": "hover:text-fg", "hover:text-slate-700": "hover:text-fg",
  "bg-black/50": "bg-scrim",
  // accent
  "bg-brand-600": "bg-accent", "bg-brand-500": "bg-accent", "hover:bg-brand-500": "hover:bg-accent-hover", "hover:bg-brand-700": "hover:bg-accent-hover",
  "text-brand-600": "text-accent-text", "text-brand-700": "text-accent-text", "text-brand-500": "text-accent-text", "text-brand-400": "text-accent-text",
  "hover:text-brand-700": "hover:underline", "hover:text-brand-600": "hover:underline",
  "border-brand-400": "border-accent", "border-brand-200": "border-accent", "focus:border-brand-400": "focus:border-accent",
  "bg-brand-600/15": "bg-accent-subtle", "bg-brand-600/10": "bg-accent-subtle", "bg-brand-50": "bg-accent-subtle", "bg-brand-600/5": "bg-accent-subtle",
  "accent-brand-600": "text-accent",
  "bg-blue-800": "bg-accent", "bg-blue-800/70": "bg-accent/70", "bg-blue-800/50": "bg-accent/50", "bg-blue-800/30": "bg-accent/30", "bg-blue-800/15": "bg-accent-subtle",
  "text-blue-800": "text-accent-text",
  // tones
  "text-emerald-600": "text-success", "text-emerald-700": "text-success", "text-emerald-500": "text-success",
  "bg-emerald-500": "bg-success", "bg-emerald-100": "bg-success-subtle", "bg-emerald-50": "bg-success-subtle", "bg-emerald-500/15": "bg-success-subtle", "bg-emerald-500/10": "bg-success-subtle", "border-emerald-200": "border-success-line", "border-emerald-500/20": "border-success-line",
  "text-amber-600": "text-warning", "text-amber-700": "text-warning", "text-amber-500": "text-warning",
  "bg-amber-500": "bg-warning", "bg-amber-100": "bg-warning-subtle", "bg-amber-50": "bg-warning-subtle", "bg-amber-500/15": "bg-warning-subtle", "bg-amber-500/10": "bg-warning-subtle", "bg-amber-500/[0.06]": "bg-warning-subtle", "border-amber-200": "border-warning-line", "border-amber-500/25": "border-warning-line", "border-amber-500/20": "border-warning-line",
  "text-red-600": "text-danger", "text-red-700": "text-danger", "text-red-500": "text-danger",
  "bg-red-500": "bg-danger", "bg-red-100": "bg-danger-subtle", "bg-red-50": "bg-danger-subtle", "bg-red-500/15": "bg-danger-subtle", "bg-red-500/10": "bg-danger-subtle", "border-red-200": "border-danger-line", "border-red-500/20": "border-danger-line", "border-red-300": "border-danger-line",
  "text-blue-600": "text-info", "text-blue-700": "text-info", "text-blue-500": "text-info",
  "bg-blue-500": "bg-info", "bg-blue-100": "bg-info-subtle", "bg-blue-50": "bg-info-subtle", "bg-blue-500/15": "bg-info-subtle", "border-blue-200": "border-info-line",
  "text-violet-600": "text-info", "text-violet-700": "text-info", "bg-violet-100": "bg-info-subtle", "bg-violet-500/15": "bg-info-subtle",
  // type
  "text-[9px]": "text-label", "text-[10px]": "text-label", "text-[11px]": "text-label", "text-[12px]": "text-meta", "text-[13px]": "text-body",
  "text-[15px]": "text-heading", "text-[22px]": "text-title", "text-[26px]": "text-title",
  "text-xs": "text-meta", "text-sm": "text-body", "text-base": "text-heading", "text-lg": "text-heading", "text-xl": "text-title",
  "text-2xl": "text-display", "text-3xl": "text-display", "text-4xl": "text-display",
  "font-bold": "font-semibold",
  // radius
  "rounded-2xl": "rounded-md", "rounded-xl": "rounded-md", "rounded-lg": "rounded-sm", "rounded": "rounded-sm", "rounded-t": "rounded-t-sm",
  // spacing half steps
  "p-0.5": "p-1", "p-1.5": "p-2", "p-2.5": "p-3", "px-0.5": "px-1", "px-1.5": "px-2", "px-2.5": "px-3", "px-3.5": "px-4",
  "py-0.5": "py-1", "py-1.5": "py-2", "py-2.5": "py-3", "pt-0.5": "pt-1", "pb-0.5": "pb-1",
  "mt-0.5": "mt-1", "mt-1.5": "mt-2", "mb-0.5": "mb-1", "mb-1.5": "mb-2", "ms-0.5": "ms-1", "me-0.5": "me-1",
  "gap-1.5": "gap-2", "gap-2.5": "gap-3", "space-y-0.5": "space-y-1", "space-y-1.5": "space-y-2", "gap-x-1.5": "gap-x-2", "gap-y-1.5": "gap-y-2",
  "sm:p-5": "", "p-5": "p-4",
  "min-w-[140px]": "min-w-36", "min-w-[120px]": "min-w-32", "w-[140px]": "w-36", "w-[120px]": "w-32", "max-w-[200px]": "max-w-52",
  // motion
  "transition-all": "transition-colors", "duration-300": "duration-150", "duration-200": "duration-150", "duration-100": "duration-150",
  "tracking-wider": "", "tracking-wide": "",
};

// Tokens removed outright (decoration).
const DROP = /^(?:rtl:)?(?:hover:|group-hover:)(?:rtl:)?(?:-?translate-[xy]-\S+)$|^(?:hover:)?shadow(?:-\S+)?$|^blur(?:-\S+)?$|^backdrop-blur(?:-\S+)?$|^bg-gradient-\S+$|^(?:from|via|to)-\S+$|^ease-out$|^outline-none$/;

function mapToken(tok, whole) {
  if (tok.startsWith("dark:")) {
    const rest = tok.slice(5).replace(/^(?:hover:|focus:|group-hover:|placeholder:)+/, "");
    if (COLOR_PREFIX.test(rest) || /^(?:text|bg|border|divide)-/.test(rest)) return "";
  }
  if (DROP.test(tok)) return "";
  if (tok === "rounded-full" && /\bpx-/.test(whole) && !/\bh-\d\.?\d?\b.*\bw-/.test(whole)) return "rounded-sm";
  if (tok === "text-white") return /\bbg-(brand-600|accent|red-500|emerald-500)\b/.test(whole) ? "text-accent-fg" : "text-fg";
  if (tok === "uppercase" && /text-\[11px\]|text-\[10px\]/.test(whole)) return "label-caps";
  if (tok === "focus:border-brand-400/60" || tok === "focus:ring-brand-500/20" || tok === "focus-visible:ring-brand-500/40") return "";
  if (tok in MAP) return MAP[tok];
  return tok;
}

function mapClassString(s) {
  const tokens = s.split(/(\s+)/);
  const out = [];
  const seen = new Set();
  for (const part of tokens) {
    if (/^\s+$/.test(part) || part === "") continue;
    // keep ${...} interpolations untouched
    if (part.includes("${")) {
      out.push(part);
      continue;
    }
    let m = mapToken(part, s);
    if (m === "label-caps") {
      if (seen.has("label-caps")) continue;
    }
    if (!m) continue;
    for (const piece of m.split(" ")) {
      if (seen.has(piece)) continue;
      seen.add(piece);
      out.push(piece);
    }
  }
  // label-caps already sets the size: drop the label size token next to it
  let res = out;
  if (seen.has("label-caps")) res = res.filter((x) => x !== "text-label");
  // focus ring for controls that had outline-none + focus:border
  if (res.includes("focus:border-accent") && !res.includes("focus:ring-2")) res.push("focus:outline-none", "focus:ring-2", "focus:ring-focus/30");
  return res.join(" ");
}

let total = 0;
for (const file of process.argv.slice(2)) {
  const src = readFileSync(file, "utf8");
  let n = 0;
  let out = src.replace(/className="([^"]*)"/g, (m, s) => {
    const r = mapClassString(s);
    if (r !== s) n++;
    return `className="${r}"`;
  });
  out = out.replace(/className=\{`([^`]*)`\}/g, (m, s) => {
    // map only the static text between interpolations
    const r = s.replace(/(^|\})([^$`]*)(\$\{|$)/g, (mm, a, text, b) => {
      const lead = text.match(/^\s*/)[0];
      const trail = text.match(/\s*$/)[0];
      const mapped = mapClassString(text.trim());
      return `${a}${mapped ? lead + mapped + trail : lead && trail ? " " : lead || trail}${b}`;
    });
    if (r !== s) n++;
    return `className={\`${r}\`}`;
  });
  out = out.replace(/(const \w+ =\s*\n?\s*)"([^"]*)"/g, (m, head, s) => {
    // any string constant that is a class list (card, label, input, xxxClass...)
    if (!/\b(rounded|text-|bg-|border|px-|py-|flex|grid)\b/.test(s)) return m;
    const r = mapClassString(s);
    if (r !== s) n++;
    return `${head}"${r}"`;
  });
  // Ternary class strings inside className expressions: "bg-brand-600 text-white" : "..."
  out = out.replace(/(\?\s*|:\s*)"((?:[a-z0-9:\/\[\]\.\-!%#]+\s?)+)"/g, (m, lead, s) => {
    if (!/slate|brand|emerald|amber|red-|blue-|violet|white|text-\[|rounded/.test(s)) return m;
    const r = mapClassString(s);
    if (r !== s) n++;
    return `${lead}"${r}"`;
  });
  if (out !== src) writeFileSync(file, out, "utf8");
  console.log(`${file}: ${n} class string(s) changed`);
  total += n;
}
console.log(`total: ${total}`);
