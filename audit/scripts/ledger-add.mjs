// Appends entries to audit/expected-diffs.json from a JSON file of entries.
//
//   node audit/scripts/ledger-add.mjs <entries.json>
//
// Each entry: { file, op, line, count?, phase, reason, a11y? }. Duplicate
// (file, op, line) entries are refused so a re-run cannot double-count.

import { readFileSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { REPO_ROOT } from "./scope.mjs";

const path = join(REPO_ROOT, "audit", "expected-diffs.json");
const ledger = JSON.parse(readFileSync(path, "utf8"));
const incoming = JSON.parse(readFileSync(process.argv[2], "utf8"));
let added = 0;
for (const e of incoming) {
  const dup = ledger.entries.some((x) => x.file === e.file && x.op === e.op && x.line === e.line);
  if (dup) {
    console.error(`skipped duplicate: ${e.file} ${e.op} ${e.line}`);
    continue;
  }
  ledger.entries.push(e);
  added++;
}
writeFileSync(path, JSON.stringify(ledger, null, 2) + "\n", "utf8");
console.log(`added ${added} entr${added === 1 ? "y" : "ies"} (total ${ledger.entries.length})`);
