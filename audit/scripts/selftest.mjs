// Proves the string gate can see the failures it exists to catch.
//
//   node audit/scripts/selftest.mjs
//
// Temporarily edits resources/js/Pages/Stock.jsx (restored in `finally`):
//   probe 1 — replace the first `t.subtitle` read with `null`
//             expect: keys-used loses stockDict.subtitle for Stock.jsx,
//                     keys is unchanged (the dictionary still has the key)
//   probe 2 — change the JSX text "SKU" to "SKX"
//             expect: literals loses "SKU" and gains "SKX" for Stock.jsx
// Compares against a fresh extraction of the unmodified tree, so it works at
// any phase regardless of what the redesign has changed.

import { execSync } from "node:child_process";
import { readFileSync, rmSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { REPO_ROOT } from "./scope.mjs";

const FILE = join(REPO_ROOT, "resources/js/Pages/Stock.jsx");
const KEY = "i18n/pages/stock.js#stockDict.subtitle | Pages/Stock.jsx";
const AUDIT = join(REPO_ROOT, "audit");
const extract = (label) =>
  execSync(`node audit/scripts/extract-strings.mjs --label ${label}`, { cwd: REPO_ROOT, stdio: "pipe" });
const read = (f) =>
  readFileSync(join(AUDIT, f), "utf8")
    .split("\n")
    .filter((l) => l && !l.startsWith("#"));
const cleanup = () => {
  for (const label of ["selftest-ref", "selftest-probe"]) {
    for (const f of [`keys-${label}.txt`, `keys-used-${label}.txt`, `literals-${label}.txt`, `dynamic-keys-${label}.md`]) {
      rmSync(join(AUDIT, f), { force: true });
    }
  }
};

const original = readFileSync(FILE, "utf8");
const failures = [];
try {
  if (!/\bt\.subtitle\b/.test(original)) throw new Error("probe 1 target `t.subtitle` not found in Stock.jsx");
  if (!/>\s*SKU\s*</.test(original)) throw new Error('probe 2 target JSX text "SKU" not found in Stock.jsx');

  extract("selftest-ref");
  const probed = original.replace(/\bt\.subtitle\b/, "null").replace(/(>\s*)SKU(\s*<)/, "$1SKX$2");
  writeFileSync(FILE, probed, "utf8");
  extract("selftest-probe");
  writeFileSync(FILE, original, "utf8");

  const refUsed = read("keys-used-selftest-ref.txt");
  const probeUsed = read("keys-used-selftest-probe.txt");
  const count = (lines) => Number((lines.find((l) => l.startsWith(`${KEY} | `)) ?? `${KEY} | 0`).split(" | ").pop());
  if (count(probeUsed) !== count(refUsed) - 1) failures.push(`keys-used did not catch the dropped call site (${count(refUsed)} -> ${count(probeUsed)})`);

  const refKeys = read("keys-selftest-ref.txt").join("\n");
  const probeKeys = read("keys-selftest-probe.txt").join("\n");
  if (refKeys !== probeKeys) failures.push("keys changed although no dictionary was edited");

  const refLit = read("literals-selftest-ref.txt");
  const probeLit = read("literals-selftest-probe.txt");
  const lit = (lines, v) =>
    Number((lines.find((l) => l.startsWith(`text | Pages/Stock.jsx | "${v}" | `)) ?? "x | 0").split(" | ").pop());
  if (lit(probeLit, "SKX") !== 1 || lit(probeLit, "SKU") !== lit(refLit, "SKU") - 1) {
    failures.push(`literals did not catch the edited text (SKU ${lit(refLit, "SKU")} -> ${lit(probeLit, "SKU")}, SKX ${lit(probeLit, "SKX")})`);
  }
} finally {
  if (readFileSync(FILE, "utf8") !== original) writeFileSync(FILE, original, "utf8");
  cleanup();
}

if (failures.length) {
  console.error(`selftest FAILED:\n  ${failures.join("\n  ")}`);
  process.exit(1);
}
console.log("selftest passed: dropped call site caught by keys-used (keys unchanged); edited literal caught by literals");
