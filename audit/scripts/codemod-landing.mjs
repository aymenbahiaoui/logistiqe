// Landing-page pass, run after codemod-tokens.mjs on the landing sections.
//
//   node audit/scripts/codemod-landing.mjs resources/js/components/Vision.jsx [...]
//
// 1. framer-motion removed: animation props (initial, animate, transition,
//    whileInView, viewport, exit) are stripped, <motion.x> becomes <x>, and the
//    import is deleted. Nothing else about the element changes.
// 2. Legacy landing classes mapped to tokens (class strings only).
// Text is never touched.

import { readFileSync, writeFileSync } from "node:fs";

const PROP = /\s(?:initial|animate|transition|whileInView|whileHover|viewport|exit)=\{\{(?:[^{}[\]]|\[[^\]]*\]|\{(?:[^{}[\]]|\[[^\]]*\])*\})*\}\}/g;

const CLASS_MAP = [
  [/\btext-ink-900\b/g, "text-fg"],
  [/\bhover:text-ink-900\b/g, "hover:text-fg"],
  [/\bborder-brand-(100|200|300)\b/g, "border-line"],
  [/\bhover:border-brand-200\b/g, "hover:border-line-strong"],
  [/\bborder-brand-400\/40\b/g, "border-line-strong"],
  [/\bring-brand-\d+(\/\d+)?\b/g, "ring-line"],
  [/\bring-slate-200\b/g, "ring-line"],
  [/\bbg-brand-400\b/g, "bg-accent"],
  [/\b(sm:)?divide-slate-200\b/g, "$1divide-line"],
  [/\b(sm:)?border-slate-200\b/g, "$1border-line"],
  [/\bbg-white\/90\b/g, "bg-surface"],
  [/\btext-gradient\b/g, "text-accent-text"],
  [/\s?\bgrid-fade\b/g, ""],
  [/\s?\bsm:text-(?:3xl|4xl|5xl)\b/g, ""],
  [/\s?\btracking-tight\b/g, ""],
  [/\btop-\[13px\]/g, "top-3"],
  [/\bmin-w-\[10rem\]/g, "min-w-40"],
  [/\binset-\[15%\]/g, "inset-12"],
  [/\binset-\[12%\]/g, "inset-10"],
];

for (const file of process.argv.slice(2)) {
  let src = readFileSync(file, "utf8");
  const before = src;
  // 1. motion
  src = src.replace(PROP, "");
  src = src.replace(/<motion\.(\w+)/g, "<$1").replace(/<\/motion\.(\w+)>/g, "</$1>");
  src = src.replace(/import \{ motion(?:, AnimatePresence)? \} from "framer-motion";\n/, "");
  // 2. classes (inside className strings / templates only)
  src = src.replace(/className=(\{`[^`]*`\}|"[^"]*")/g, (m) => {
    let r = m;
    for (const [re, to] of CLASS_MAP) r = r.replace(re, to);
    // remove the "dark:sm:..." leftovers the token codemod cannot parse
    r = r.replace(/\s?dark:(?:sm:)?[a-z-]+(?:\/\d+)?(?=[\s"`])/g, "");
    return r.replace(/ {2,}/g, " ").replace(/" /g, '"').replace(/ "/g, '"');
  });
  if (/motion\.|framer-motion/.test(src)) console.error(`${file}: motion still referenced`);
  if (src !== before) writeFileSync(file, src, "utf8");
  console.log(`${file}: ${src === before ? "unchanged" : "updated"}`);
}
