# Règles du projet — Intelligence Logistique

## Stack

- Laravel (dernière version stable) + Inertia.js + React.
- AUCUNE API REST. Aucune route `/api`. Aucun `axios`, `fetch` ou `useEffect` de chargement.
- Les données arrivent UNIQUEMENT via les props Inertia retournées par les contrôleurs.
- Les mutations passent par `useForm` / `router.post|put|delete` puis un `redirect()->back()` côté serveur.
- Rafraîchissement ciblé : `router.reload({ only: ['alertes'] })` + `Inertia::defer()` pour les calculs lourds.

## Presentation layer — redesign authorized (2026-11)

The React presentation layer may be changed under the enterprise redesign brief:
JSX structure, Tailwind classes, colours, spacing, typography, icons and element
order are all in scope.

Untouchable, with no exception:
- user-facing strings and i18n keys (fr / en / ar)
- business data, metrics, units, currencies and numeric precision
- routes, route params and navigation behaviour
- Inertia props contracts, useForm usage, router.get filter behaviour
- business logic, which stays in Services; no API layer is introduced
- database schemas and migrations

Process rules that still apply: Inertia props only (no API), logic in Services,
and a file list is presented before writing.

## Langue

- Interface, libellés, messages de validation, noms d'alertes : français.
- Code, noms de classes, variables, migrations, commits : anglais.

## Qualité

- Toute logique métier vit dans des classes de `app/Services` ou `app/Support`, jamais dans un contrôleur.
- Les contrôleurs : valider, appeler un service, retourner `Inertia::render()`. Rien d'autre.
- Un test Pest/PHPUnit par règle de calcul métier.
- Avant d'écrire du code, tu listes les fichiers que tu vas créer ou modifier et tu attends ma validation.
