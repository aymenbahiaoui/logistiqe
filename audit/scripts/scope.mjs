// Single source of truth for what the redesign audit measures.
//
// Imported by extract-strings.mjs and measure-debt.mjs so both scripts always
// run against the same file set. Change the exclusion list here, nowhere else,
// and re-run both scripts if you do.

import { execSync } from "node:child_process";
import { readFileSync, readdirSync, statSync } from "node:fs";
import { join, posix, relative, sep } from "node:path";
import { fileURLToPath } from "node:url";

// Baseline for the redesign: 7a879d6 (pending work snapshot) + 01c484d (C6,
// demo-account gate). redesign/enterprise-ui is rebased onto this commit.
export const BASELINE_SHA = "01c484d0943425b031f2024d0a48c63979a1b78b";

export const REPO_ROOT = fileURLToPath(new URL("../../", import.meta.url));
export const SRC_ROOT = "resources/js";

// Out of scope for the redesign (decision of 2026-11-21, Phase 2 §2.3 and §3).
// Paths are relative to SRC_ROOT. Entries ending in "/" are directory prefixes.
export const EXCLUDED = {
  // Public marketing site: keeps its current design, gradients and framer-motion.
  landing: [
    "Pages/Welcome.jsx",
    "components/About.jsx",
    "components/AI.jsx",
    "components/AIAgents.jsx",
    "components/Ambition.jsx",
    "components/Architecture.jsx",
    "components/Benefits.jsx",
    "components/BusinessModel.jsx",
    "components/Challenge.jsx",
    "components/Customers.jsx",
    "components/Hero.jsx",
    "components/HeroGraphic.jsx",
    // components/LanguageSwitcher.jsx is NOT excluded: TopBar imports it.
    "components/Modules.jsx",
    "components/Navbar.jsx",
    "components/Partnership.jsx",
    "components/Reveal.jsx",
    "components/Roadmap.jsx",
    "components/SectionHeading.jsx",
    "components/SlideNumber.jsx",
    "components/Transportation.jsx",
    "components/Vision.jsx",
  ],
  // Unreferenced code kept on purpose: not restyled, not deleted, not imported.
  deadCode: ["components/dashboard/", "components/logistics-dashboard/pages/"],
};

// Not excluded, but not presentation either: measured or extracted separately.
//  - i18n: dictionaries (copy). Source of keys-*.txt; not counted as design debt.
//  - data: mock datasets (pre-existing debt, see audit/known-debt.md).
const CATEGORY_PREFIXES = { i18n: "i18n/", data: "data/" };

const toPosix = (p) => p.split(sep).join("/");

function matches(rel, entries) {
  return entries.some((e) => (e.endsWith("/") ? rel.startsWith(e) : rel === e));
}

/** "landing" | "deadCode" | "i18n" | "data" | "app" for a path relative to SRC_ROOT. */
export function categorize(rel) {
  if (matches(rel, EXCLUDED.landing)) return "landing";
  if (matches(rel, EXCLUDED.deadCode)) return "deadCode";
  for (const [cat, prefix] of Object.entries(CATEGORY_PREFIXES)) {
    if (rel.startsWith(prefix)) return cat;
  }
  return "app";
}

export const isExcluded = (category) => category === "landing" || category === "deadCode";

/**
 * Every .js/.jsx file under SRC_ROOT, sorted, with its category.
 * Throws if an excluded file is imported by in-scope code: such a file is part
 * of the authenticated app and must not be excluded (e.g. LanguageSwitcher,
 * which the app TopBar imports).
 */
export function listSourceFiles() {
  const base = join(REPO_ROOT, SRC_ROOT);
  const out = [];
  const walk = (dir) => {
    for (const name of readdirSync(dir).sort()) {
      const abs = join(dir, name);
      if (statSync(abs).isDirectory()) walk(abs);
      else if (/\.(jsx?|mjs)$/.test(name)) {
        const rel = toPosix(relative(base, abs));
        out.push({ rel, abs, category: categorize(rel) });
      }
    }
  };
  walk(base);
  assertNoExcludedImports(out);
  return out;
}

function assertNoExcludedImports(files) {
  const byRel = new Map(files.map((f) => [f.rel, f]));
  const resolve = (from, spec) => {
    if (!spec.startsWith(".")) return null;
    const b = posix.normalize(posix.join(posix.dirname(from), spec));
    return [b, `${b}.js`, `${b}.jsx`, `${b}/index.js`].map((c) => byRel.get(c)).find(Boolean) ?? null;
  };
  const leaks = [];
  for (const f of files) {
    if (isExcluded(f.category)) continue;
    const code = readFileSync(f.abs, "utf8");
    for (const m of code.matchAll(/(?:\bfrom|\bimport)\s*\(?\s*["']([^"']+)["']/g)) {
      const target = resolve(f.rel, m[1]);
      if (target && isExcluded(target.category)) leaks.push(`${f.rel} imports ${target.rel}`);
    }
  }
  if (leaks.length) {
    throw new Error(`Exclusion list is wrong — in-scope code imports excluded files:\n  ${leaks.join("\n  ")}`);
  }
}

export function gitInfo() {
  const run = (cmd) => execSync(cmd, { cwd: REPO_ROOT, encoding: "utf8" }).trim();
  const head = run("git rev-parse HEAD");
  const dirty = run("git status --porcelain -- resources/js resources/views resources/css") !== "";
  return { head, dirty };
}

/** Header lines shared by every generated audit file. */
export function headerLines(label, command, comment = "#") {
  const { head, dirty } = gitInfo();
  return [
    `${comment} label: ${label}`,
    `${comment} command: ${command}`,
    `${comment} baseline SHA: ${BASELINE_SHA}`,
    `${comment} generated at HEAD: ${head}${dirty ? " (working tree has uncommitted changes under resources/)" : ""}`,
    `${comment} excluded (landing): ${EXCLUDED.landing.join(", ")}`,
    `${comment} excluded (dead code): ${EXCLUDED.deadCode.join(", ")}`,
    `${comment} exclusion list defined in: audit/scripts/scope.mjs`,
  ];
}
