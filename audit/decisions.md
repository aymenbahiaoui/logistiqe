# Decisions made without asking

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- exclusion list in force: audit/scripts/scope.mjs
- rule: Autonomous Run §3. Anything not on the stop list is decided, logged here with its reasoning, and the run continues.

Each entry: what was decided, why, and where it applies.

## Process and tooling

**D1 — The gate accepts a ledger of expected string diffs (`audit/expected-diffs.json`).**
The run asks for the keys-used diff to be "empty". But the authorised AppLayout
phase must remove the mobile-drawer close label (`dashboardDict.closeMenu`)
from 20 pages and add it once to the shared layout. A strict per-file diff
would make that phase red by design. The gate therefore compares the after-files
with *before + ledger*. Each ledger entry names the exact line, count, phase and
reason, and the gate enforces two rules on the ledger itself: a new
`keys-used` or `literals` line must either be an a11y addition or a *move*
(the same key or value removed elsewhere in the ledger), and dictionaries may
only gain a11y entries, never lose one. A dropped call site with no matching
ledger entry still turns the gate red. `a11y-additions.md` is regenerated from
the ledger so the two cannot drift.

**D2 — measure-debt counts the redesign tokens.**
After migration, classes such as `text-body`, `bg-surface`, `text-success` or
`bg-accent` would not match the Tailwind-palette regexes, so every metric would
fall to zero just because the names changed. The script now counts type tokens
as font sizes, neutral tokens as greys, and accent/semantic tokens as hue
families. It also adds "shadow utilities (distinct)", to measure the
"2 tokens" target. None of these names exist at the baseline, so
`debt-before.md` is numerically unchanged (checked after the change).

**D3 — The C6 gate fails closed.**
`Login.jsx` shows the demo block only when `appEnv` is present *and* not
`production`. If the shared prop is ever missing (a test harness, a future
refactor of the middleware), the credentials stay hidden rather than shown.

**D4 — The baseline moved to `01c484d`.**
The run asks for C6 on `main` and the branch rebased onto it. `BASELINE_SHA` in
`scope.mjs` now points to that commit, and every `-before` file was regenerated
there. The content diff against the files generated at 7a879d6 is 0 lines for
keys, keys-used and literals. C6 changed visibility, not copy.

**D5 — Untracked root documents stay out of git.**
`public.zip`, the three PDFs, `index.html`, `workflow.html` and
`base-de-donnees.html` were not part of the WIP commit (they are not source).
`public.zip` contains old builds with the demo credentials; see SECURITY.md.
