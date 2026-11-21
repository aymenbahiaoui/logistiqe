// Builds the mechanical part of VERIFICATION.md.
//
//   node audit/scripts/verify-report.mjs      (writes audit/verification-data.md)
//
// 1. Raw content diffs before -> after for keys-used, keys and literals,
//    each line annotated with the ledger entry that accounts for it.
// 2. One verdict per dynamic translation site of the baseline: the same
//    (file, kind, expression) must still exist after the redesign.

import { readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { BASELINE_SHA, REPO_ROOT, gitInfo } from "./scope.mjs";

const AUDIT = join(REPO_ROOT, "audit");
const body = (f) => readFileSync(join(AUDIT, f), "utf8").split("\n").filter((l) => l && !l.startsWith("#"));
const ledger = JSON.parse(readFileSync(join(AUDIT, "expected-diffs.json"), "utf8")).entries;

function counted(lines) {
  const m = new Map();
  for (const l of lines) {
    const i = l.lastIndexOf(" | ");
    m.set(l.slice(0, i), Number(l.slice(i + 3)));
  }
  return m;
}

const out = [
  "# Verification data (generated)",
  "",
  `- command: \`node audit/scripts/verify-report.mjs\``,
  `- baseline SHA: ${BASELINE_SHA}`,
  `- generated at HEAD: ${gitInfo().head}`,
  "",
];

// ------------------------------------------------------------------ diffs
for (const name of ["keys-used", "keys", "literals"]) {
  out.push(`## Diff: ${name}-before.txt -> ${name}-after.txt`, "");
  const lines = [];
  if (name === "keys") {
    const a = new Set(body(`${name}-before.txt`));
    const b = new Set(body(`${name}-after.txt`));
    for (const l of a) if (!b.has(l)) lines.push({ sign: "-", key: l, n: "" });
    for (const l of b) if (!a.has(l)) lines.push({ sign: "+", key: l, n: "" });
  } else {
    const a = counted(body(`${name}-before.txt`));
    const b = counted(body(`${name}-after.txt`));
    for (const k of new Set([...a.keys(), ...b.keys()])) {
      const x = a.get(k) ?? 0;
      const y = b.get(k) ?? 0;
      if (x !== y) lines.push({ sign: y > x ? "+" : "-", key: k, n: `${x} -> ${y}` });
    }
  }
  lines.sort((p, q) => p.key.localeCompare(q.key));
  if (!lines.length) out.push("Empty: no difference.", "");
  else {
    out.push("```diff");
    for (const l of lines) {
      const e = ledger.find((x) => x.file === name && x.line === l.key && (l.sign === "+" ? x.op === "add" : x.op === "remove"));
      const why = e ? `${e.a11y ? "a11y" : "move"} (${e.phase})` : "UNACCOUNTED";
      out.push(`${l.sign} ${l.key}${l.n ? `  [${l.n}]` : ""}  # ${why}`);
    }
    out.push("```", "");
    const unaccounted = lines.filter((l) => !ledger.some((x) => x.file === name && x.line === l.key));
    out.push(`${lines.length} line(s); unaccounted: **${unaccounted.length}**.`, "");
  }
}

// --------------------------------------------------------- dynamic sites
function sites(file) {
  return readFileSync(join(AUDIT, file), "utf8")
    .split("\n")
    .filter((l) => /^\| [^|]+:\d+ \|/.test(l))
    .map((l) => {
      const cells = l.split(/(?<!\\)\|/).map((c) => c.trim());
      const [fileLine, binding, dict, kind, expr] = cells.slice(1, 6);
      const [rel, line] = [fileLine.slice(0, fileLine.lastIndexOf(":")), fileLine.slice(fileLine.lastIndexOf(":") + 1)];
      return { rel, line, binding, dict, kind, expr };
    });
}
const before = sites("dynamic-keys-before.md");
const after = sites("dynamic-keys-after.md");
const used = new Set();
out.push(`## Dynamic translation sites (${before.length} at baseline)`, "");
out.push("Matched on file + kind + expression (line numbers move). Verdict \"kept\" means the same read of the same dictionary still runs in the same file.", "");
out.push("| # | Baseline site | Kind | Expression | Verdict |", "|---|---|---|---|---|");
before.forEach((s, i) => {
  const idx = after.findIndex((a, j) => !used.has(j) && a.rel === s.rel && a.kind === s.kind && a.expr === s.expr);
  let verdict;
  if (idx > -1) {
    used.add(idx);
    verdict = `kept (line ${s.line} -> ${after[idx].line})`;
  } else verdict = "**MISSING**";
  out.push(`| ${i + 1} | ${s.rel}:${s.line} | ${s.kind} | ${s.expr} | ${verdict} |`);
});
const extra = after.filter((_, j) => !used.has(j));
out.push("", `Missing: **${before.length - used.size}**. Dynamic sites present after but not at baseline: **${extra.length}**.`, "");
if (extra.length) {
  out.push("| New site | Kind | Expression |", "|---|---|---|");
  for (const s of extra) out.push(`| ${s.rel}:${s.line} | ${s.kind} | ${s.expr} |`);
  out.push("");
}

writeFileSync(join(AUDIT, "verification-data.md"), out.join("\n"), "utf8");
console.log(out.filter((l) => /unaccounted|Missing:|Empty/.test(l)).join("\n"));
