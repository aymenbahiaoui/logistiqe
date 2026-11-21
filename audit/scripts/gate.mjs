// Redesign gate — run before every commit, unchanged, at every phase.
//
//   node audit/scripts/gate.mjs --phase "Phase 2 — Tokens"
//
// Steps (any failure = red gate, exit 1):
//   1. npm run build
//   2. bundle checks: no Recharts code in the entry chunk or in any page's
//      static import graph (charts must stay lazy-loaded)
//   3. extract-strings --label after, then three diffs against the -before
//      files: keys-used (hard gate), keys, literals. Every difference must be
//      matched by an entry in audit/expected-diffs.json (see LEDGER below).
//   4. measure-debt --label after; the acceptance numbers are written to
//      audit/debt-progress.md (one row per phase, replaced on re-run)
//   5. selftest.mjs: removes a known call site and a known literal, asserts
//      the diffs catch them, restores the file
//
// LEDGER — audit/expected-diffs.json: { "entries": [ { file, op, line, count, phase, reason, a11y? } ] }
//   file: "keys-used" | "keys" | "literals"; op: "add" | "remove"
//   line: the diff line without its trailing " | count" (counted files) or
//         the full line (keys)
//   count: occurrences added/removed (counted files only; default 1)
// Rules enforced on the ledger itself:
//   - keys: only additions, and only with a11y: true (new aria-label copy)
//   - keys-used / literals additions: either a11y: true, or a move — the same
//     key/value is removed elsewhere by another ledger entry
// audit/a11y-additions.md is regenerated from the a11y entries.

import { execSync } from "node:child_process";
import { existsSync, readFileSync, readdirSync, statSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { BASELINE_SHA, REPO_ROOT, gitInfo } from "./scope.mjs";

const phaseIdx = process.argv.indexOf("--phase");
const phase = phaseIdx > -1 ? process.argv[phaseIdx + 1] : "(unnamed)";
const AUDIT = join(REPO_ROOT, "audit");
const results = [];
const pass = (step, detail = "") => results.push({ step, ok: true, detail });
const fail = (step, detail) => results.push({ step, ok: false, detail });
const run = (cmd) => execSync(cmd, { cwd: REPO_ROOT, encoding: "utf8", stdio: ["ignore", "pipe", "pipe"] });

// ------------------------------------------------------------------ 1. build
let buildOk = false;
try {
  run("npm run build");
  buildOk = true;
  pass("build", "npm run build");
} catch (e) {
  fail("build", (e.stdout ?? "") + (e.stderr ?? ""));
}

// ---------------------------------------------------------- 2. bundle checks
const bundle = {};
if (buildOk) {
  const manifest = JSON.parse(readFileSync(join(REPO_ROOT, "public/build/manifest.json"), "utf8"));
  const RECHARTS_MARK = "recharts-wrapper"; // class name Recharts renders on every chart
  const fileHas = (f, mark) => readFileSync(join(REPO_ROOT, "public/build", f), "utf8").includes(mark);
  const closure = (key, seen = new Set()) => {
    if (seen.has(key)) return seen;
    seen.add(key);
    for (const imp of manifest[key]?.imports ?? []) closure(imp, seen);
    return seen;
  };
  const offenders = [];
  for (const [key, entry] of Object.entries(manifest)) {
    const isPage = (entry.src ?? "").startsWith("resources/js/Pages/");
    if (!entry.isEntry && !isPage) continue;
    for (const k of closure(key)) if (fileHas(manifest[k].file, RECHARTS_MARK)) offenders.push(`${key} -> ${manifest[k].file}`);
  }
  if (offenders.length) fail("recharts-lazy", `Recharts reachable statically from:\n  ${[...new Set(offenders)].join("\n  ")}`);
  else pass("recharts-lazy", "no entry or page statically imports Recharts");

  const assets = join(REPO_ROOT, "public/build/assets");
  const sizes = { js: 0, css: 0, fonts: 0 };
  for (const f of readdirSync(assets)) {
    const s = statSync(join(assets, f)).size;
    if (f.endsWith(".js")) sizes.js += s;
    else if (f.endsWith(".css")) sizes.css += s;
    else if (/\.(woff2?|ttf)$/.test(f)) sizes.fonts += s;
  }
  const entry = Object.values(manifest).find((e) => e.isEntry && e.src === "resources/js/app.jsx");
  bundle.entryKb = (statSync(join(REPO_ROOT, "public/build", entry.file)).size / 1024).toFixed(1);
  bundle.jsKb = (sizes.js / 1024).toFixed(1);
  bundle.cssKb = (sizes.css / 1024).toFixed(1);
  bundle.fontsKb = (sizes.fonts / 1024).toFixed(1);
}

// ----------------------------------------------------------- 3. string diffs
const ledgerPath = join(AUDIT, "expected-diffs.json");
const ledger = existsSync(ledgerPath) ? JSON.parse(readFileSync(ledgerPath, "utf8")).entries : [];

const ledgerErrors = [];
for (const e of ledger) {
  if (!["keys-used", "keys", "literals"].includes(e.file) || !["add", "remove"].includes(e.op) || !e.reason) {
    ledgerErrors.push(`malformed entry: ${JSON.stringify(e)}`);
  }
  if (e.file === "keys" && (e.op !== "add" || !e.a11y)) ledgerErrors.push(`keys may only gain a11y entries: ${e.line}`);
  if (e.file !== "keys" && e.op === "add" && !e.a11y) {
    const value = (l) => (e.file === "keys-used" ? l.split(" | ")[0] : l.split(" | ").filter((_, i) => i !== 1).join(" | "));
    const moved = ledger.some((r) => r.file === e.file && r.op === "remove" && value(r.line) === value(e.line));
    if (!moved) ledgerErrors.push(`${e.file} addition is neither a11y nor a move: ${e.line}`);
  }
}
if (ledgerErrors.length) fail("ledger", ledgerErrors.join("\n  "));
else pass("ledger", `${ledger.length} entries`);

let stringsOk = false;
try {
  run("node audit/scripts/extract-strings.mjs --label after");
  stringsOk = true;
} catch (e) {
  fail("extract-strings", (e.stdout ?? "") + (e.stderr ?? ""));
}

const body = (f) =>
  readFileSync(join(AUDIT, f), "utf8")
    .split("\n")
    .filter((l) => l && !l.startsWith("#"));

function counted(lines) {
  const m = new Map();
  for (const l of lines) {
    const i = l.lastIndexOf(" | ");
    m.set(l.slice(0, i), (m.get(l.slice(0, i)) ?? 0) + Number(l.slice(i + 3)));
  }
  return m;
}

function diffCounted(name) {
  const before = counted(body(`${name}-before.txt`));
  const after = counted(body(`${name}-after.txt`));
  const expected = new Map(before);
  for (const e of ledger.filter((x) => x.file === name)) {
    const n = (e.count ?? 1) * (e.op === "add" ? 1 : -1);
    expected.set(e.line, (expected.get(e.line) ?? 0) + n);
  }
  const problems = [];
  for (const k of new Set([...expected.keys(), ...after.keys()])) {
    const want = expected.get(k) ?? 0;
    const got = after.get(k) ?? 0;
    if (want !== got) problems.push(`${got > want ? "+" : "-"} ${k}  (expected ${want}, found ${got})`);
  }
  return problems.sort();
}

function diffSet(name) {
  const before = new Set(body(`${name}-before.txt`));
  const after = new Set(body(`${name}-after.txt`));
  const expected = new Set(before);
  for (const e of ledger.filter((x) => x.file === name)) e.op === "add" ? expected.add(e.line) : expected.delete(e.line);
  const problems = [];
  for (const l of expected) if (!after.has(l)) problems.push(`- ${l}`);
  for (const l of after) if (!expected.has(l)) problems.push(`+ ${l}`);
  return problems.sort();
}

const diffs = {};
if (stringsOk) {
  diffs["keys-used"] = diffCounted("keys-used");
  diffs.keys = diffSet("keys");
  diffs.literals = diffCounted("literals");
  for (const [name, problems] of Object.entries(diffs)) {
    if (problems.length) fail(`diff:${name}`, `${problems.length} unexpected difference(s):\n  ${problems.join("\n  ")}`);
    else pass(`diff:${name}`, "empty after ledger");
  }
}

// a11y-additions.md is regenerated from the ledger so it can never drift.
{
  const a11y = ledger.filter((e) => e.a11y);
  const lines = readFileSync(join(AUDIT, "a11y-additions.md"), "utf8").split("\n");
  const headerEnd = lines.findIndex((l) => l.startsWith("|---"));
  const rows = a11y.map((e) => `| ${e.phase} | ${e.file} | \`${e.line.replace(/\|/g, "\\|")}\` | ${e.reason} |`);
  const head = lines.slice(0, headerEnd - 1);
  writeFileSync(
    join(AUDIT, "a11y-additions.md"),
    [...head, "| Phase | Diff file | Line | Why |", "|---|---|---|---|", ...rows, ""].join("\n"),
    "utf8"
  );
}

// ------------------------------------------------------------- 4. debt numbers
try {
  run("node audit/scripts/measure-debt.mjs --label after");
  const debt = JSON.parse(readFileSync(join(AUDIT, "debt-after.json"), "utf8"));
  const before = JSON.parse(readFileSync(join(AUDIT, "debt-before.json"), "utf8"));
  const progressPath = join(AUDIT, "debt-progress.md");
  const metrics = before.rows.map((r) => r.metric);
  const header = [
    "# Debt progress — in-scope numbers after each phase",
    "",
    "- produced by: `node audit/scripts/gate.mjs --phase <name>` (one row per phase, replaced when the gate re-runs for the same phase)",
    `- baseline SHA: ${BASELINE_SHA}`,
    "- exclusion list in force: audit/scripts/scope.mjs",
    "- columns follow the acceptance table in debt-before.md, in order:",
    "",
    ...metrics.map((m, i) => `  ${i + 1}. ${m}`),
    "",
    `| Phase | HEAD | ${metrics.map((_, i) => i + 1).join(" | ")} |`,
    `|---|---|${metrics.map(() => "---").join("|")}|`,
    `| baseline | ${BASELINE_SHA.slice(0, 7)} | ${before.rows.map((r) => r.inScope).join(" | ")} |`,
  ];
  const old = existsSync(progressPath) ? readFileSync(progressPath, "utf8").split("\n") : [];
  const kept = old.filter((l) => l.startsWith("| ") && !l.startsWith("| Phase") && !l.startsWith("| baseline") && !l.startsWith(`| ${phase} |`));
  const row = `| ${phase} | ${gitInfo().head.slice(0, 7)} | ${debt.rows.map((r) => r.inScope).join(" | ")} |`;
  writeFileSync(progressPath, [...header, ...kept, row, ""].join("\n"), "utf8");
  pass("measure-debt", "debt-after.md and debt-progress.md written");
} catch (e) {
  fail("measure-debt", (e.stdout ?? "") + (e.stderr ?? e.message));
}

// ----------------------------------------------------------------- 5. selftest
try {
  const out = run("node audit/scripts/selftest.mjs");
  pass("selftest", out.trim());
} catch (e) {
  fail("selftest", (e.stdout ?? "") + (e.stderr ?? ""));
}

// ------------------------------------------------------------------- report
const ok = results.every((r) => r.ok);
console.log(`GATE ${ok ? "GREEN" : "RED"} — ${phase}`);
for (const r of results) console.log(`  [${r.ok ? "ok" : "FAIL"}] ${r.step}${r.detail ? ` — ${r.detail}` : ""}`);
if (bundle.entryKb) {
  console.log(`  bundle: entry ${bundle.entryKb} kB, all JS ${bundle.jsKb} kB, CSS ${bundle.cssKb} kB, fonts ${bundle.fontsKb} kB`);
}
process.exit(ok ? 0 : 1);
