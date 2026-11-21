// Regenerates the -before files from the baseline commit itself, with the
// current extractor. Needed whenever extract-strings.mjs learns a new "this
// is code, not copy" rule: the baseline must be re-read by the same rules as
// the after-files, but from BASELINE_SHA's sources, not from the working tree.
//
//   node audit/scripts/rebaseline.mjs
//
// Steps: git worktree at BASELINE_SHA (detached, in the OS temp dir) ->
// node_modules junction -> copy the current audit/scripts into it -> run
// `extract-strings --label before` there -> copy the four -before files back
// -> remove the worktree. Prints a content diff (header lines ignored)
// against the -before files it replaced.

import { execSync } from "node:child_process";
import { cpSync, existsSync, mkdtempSync, readFileSync, rmSync, symlinkSync, unlinkSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { BASELINE_SHA, REPO_ROOT } from "./scope.mjs";

const FILES = ["keys-before.txt", "keys-used-before.txt", "literals-before.txt", "dynamic-keys-before.md"];
const run = (cmd, cwd = REPO_ROOT) => execSync(cmd, { cwd, encoding: "utf8", stdio: ["ignore", "pipe", "pipe"] });
const body = (path) => (existsSync(path) ? readFileSync(path, "utf8").split("\n").filter((l) => l && !l.startsWith("#") && !l.startsWith("- ")) : []);

const tmp = mkdtempSync(join(tmpdir(), "rebaseline-"));
const tree = join(tmp, "tree");
try {
  run(`git worktree add --detach "${tree}" ${BASELINE_SHA}`);
  symlinkSync(join(REPO_ROOT, "node_modules"), join(tree, "node_modules"), "junction");
  cpSync(join(REPO_ROOT, "audit", "scripts"), join(tree, "audit", "scripts"), { recursive: true });
  // scope.mjs pins BASELINE_SHA; its listing, git info and paths resolve inside the worktree.
  const out = run("node audit/scripts/extract-strings.mjs --label before", tree).trim();
  console.log(`extracted at ${BASELINE_SHA.slice(0, 7)}: ${out}`);
  // Debt numbers of the baseline, measured with the current scope and rules.
  run("node audit/scripts/measure-debt.mjs --label before", tree);
  for (const f of ["debt-before.md", "debt-before.json"]) cpSync(join(tree, "audit", f), join(REPO_ROOT, "audit", f));
  console.log("debt-before.md / .json regenerated at the baseline");
  for (const f of FILES) {
    const before = body(join(REPO_ROOT, "audit", f));
    const after = body(join(tree, "audit", f));
    const removed = before.filter((l) => !after.includes(l));
    const added = after.filter((l) => !before.includes(l));
    console.log(`${f}: -${removed.length} +${added.length}`);
    for (const l of removed) console.log(`  - ${l}`);
    for (const l of added) console.log(`  + ${l}`);
    cpSync(join(tree, "audit", f), join(REPO_ROOT, "audit", f));
  }
} finally {
  // Unlink the node_modules junction FIRST. Removing the worktree with the
  // junction still in place deletes the real node_modules through it
  // (this happened once on Windows; npm ci restored it).
  try {
    unlinkSync(join(tree, "node_modules"));
  } catch {}
  try {
    run(`git worktree remove --force "${tree}"`);
  } catch {}
  rmSync(tmp, { recursive: true, force: true });
  run("git worktree prune");
}
