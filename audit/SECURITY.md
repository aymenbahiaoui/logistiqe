# SECURITY — C6 demo credentials

- baseline SHA: 01c484d0943425b031f2024d0a48c63979a1b78b (the C6 gate commit on `main`)
- exclusion list in force: audit/scripts/scope.mjs (does not apply here: the search covers the whole working tree)
- searched for: `Demo@2026` and `admin@atlas-distribution.ma`
- produced by: a Node scan of the whole working tree (tracked, untracked and git-ignored files, entries inside `.zip` archives, raw PDF bytes), skipping `node_modules/`, `vendor/` and `.git/`; plus `git grep --no-index` over `vendor/` (no hit) and `git log -S "Demo@2026"` for history. Run on 2026-11-21.

## What was done (gate)

Commit `01c484d` on `main`: `HandleInertiaRequests` shares `appEnv`
(`config('app.env')`), and `Pages/Auth/Login.jsx` renders the demo-account block
only when `appEnv` is set and is not `production`. If the prop is missing, the
block is hidden (fail closed). Covered by `tests/Feature/AppEnvSharedPropTest.php`.

## Complete hit list

| # | File:line | Tracked in git | Content | Notes |
|---|---|---|---|---|
| 1 | `resources/js/Pages/Auth/Login.jsx:9` | yes | `username: "admin@atlas-distribution.ma"` | Still present: the gate hides the block but the literal stays (removing it is a content change, outside C6) |
| 2 | `resources/js/Pages/Auth/Login.jsx:10` | yes | `password: "Demo@2026"` | Same as #1 |
| 3 | `database/seeders/DemoMoroccanSeeder.php:72` | yes | `'email' => 'admin@atlas-distribution.ma'` | Creates the account |
| 4 | `database/seeders/DemoMoroccanSeeder.php:73` | yes | `'password' => Hash::make('Demo@2026')` | Sets the password |
| 5 | `database/seeders/DemoMoroccanSeeder.php:79` | yes | `$this->command?->info('Demo login: admin@atlas-distribution.ma / Demo@2026')` | Printed to the console when seeding |
| 6 | `database/seeders/DatabaseSeeder.php:25` | yes | `$this->call(DemoMoroccanSeeder::class);` | No hit for the strings, listed because it makes #3–#5 run on every `db:seed`, with no environment check |
| 7 | `public/build/assets/Login-Bs613CHv.js:1` | no (git-ignored build output) | both strings, minified | Current local build. Every production build of `Login.jsx` contains them (see residual risk) |
| 8 | `public.zip` → `public/build/assets/Login-Ddly_qCF.js:1` | no (untracked root file) | both strings, minified | An older build inside the archive |
| 9 | `public.zip` → `public/build/assets/Login-Be4RaD9B.js:1` | no (untracked root file) | both strings, minified | Another older build inside the archive |
| 10 | `audit/known-debt.md:61`, `audit/literals-before.txt:17` | yes (redesign branch) | both strings, quoted | The audit's own records of this issue |

No hit in: `.env`, `.env.example`, `README`, `tests/`, factories, fixtures, `config/`, `routes/`, `app/`.

Not fully scanned: `base-de-donnees.pdf`, `guide-utilisation.pdf`, `workflow-plateforme.pdf` (untracked root files). The raw bytes have no match, but compressed PDF text streams were not decoded. The guide, in particular, may document the demo login, so open and check it by hand.

History: `git log -S "Demo@2026"` shows the password has been in the repository
since commit `04ec881` (2026-09-22). It stays in git history whatever is changed
now.

## Residual risk after the gate

1. **The password ships in the JS bundle.** The block is hidden in production, but the literals in `Login.jsx` are compiled into `Login-*.js`, which any visitor can download from `/build/assets/`. The gate stops the page *advertising* the account. It does not keep the password secret.
2. **The seeder has no environment guard.** `DatabaseSeeder` always calls `DemoMoroccanSeeder`, so a `db:seed` on production creates the account with this known password.
3. **Old builds in `public.zip`.** If that archive was ever served or shared, it holds the same strings.

## Recommendations (yours to decide; none applied)

1. **Rotate** the production password of `admin@atlas-distribution.ma`, or delete the account if production should not have it (owner's action, as agreed).
2. **Guard the seeder:** call `DemoMoroccanSeeder` only when `app()->environment(['local', 'staging', 'demo'])`.
3. **Remove the literals from the bundle:** move the demo email and password to config (for example `DEMO_LOGIN_EMAIL` / `DEMO_LOGIN_PASSWORD` in `.env`, absent in production) and share them as an Inertia prop only outside production. This changes `Login.jsx` strings, so it is a content exception and a backend change, outside the redesign.
4. **Delete or move `public.zip`** out of the project folder if it is not needed.
