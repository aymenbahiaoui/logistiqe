# Content exceptions

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b
- exclusion list in force: audit/scripts/scope.mjs
- verified with: `node audit/scripts/extract-strings.mjs --label before`, compared with the files generated at 7a879d6 (ignoring `#` header lines)

A content exception is a change to user-facing content, or to when it shows,
authorised outside the presentation-only rule. Only the items below are
authorised. Any other exception stops the run (Autonomous Run §3).

## C6 — demo-account hint gated outside production

- **Authorised by:** Autonomous Run §1.1 (2026-11-21)
- **Commit:** `01c484d` on `main`, before the redesign branch was rebased onto it
- **Change:** `Pages/Auth/Login.jsx` shows the demo-account block (title, hint, email, password, "use demo account" button) only when the shared `appEnv` prop is set and is not `production`. `HandleInertiaRequests` now shares `appEnv`.
- **Effect on extracted copy:** none. No string was added, removed or edited, so the content diff of `keys-before.txt`, `keys-used-before.txt` and `literals-before.txt` between 7a879d6 and 01c484d is 0 lines each. The baseline was regenerated at 01c484d anyway, and `BASELINE_SHA` in `scope.mjs` points to it.
- **Visible effect:** in production, the block no longer renders. Everywhere else, unchanged.
- **Follow-ups:** audit/SECURITY.md.
