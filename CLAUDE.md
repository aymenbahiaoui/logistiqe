# Règles du projet — Intelligence Logistique

## Stack

- Laravel (dernière version stable) + Inertia.js + React.
- AUCUNE API REST. Aucune route `/api`. Aucun `axios`, `fetch` ou `useEffect` de chargement.
- Les données arrivent UNIQUEMENT via les props Inertia retournées par les contrôleurs.
- Les mutations passent par `useForm` / `router.post|put|delete` puis un `redirect()->back()` côté serveur.
- Rafraîchissement ciblé : `router.reload({ only: ['alertes'] })` + `Inertia::defer()` pour les calculs lourds.

## Design — INTERDICTION ABSOLUE DE MODIFIER

- Le frontend React est terminé et validé. Thème sombre bleu/cyan, interface en français.
- Tu ne modifies JAMAIS : le JSX structurel, les classes CSS/Tailwind, les couleurs, les espacements, la typographie, les icônes, l'ordre des éléments, les libellés visibles.
- Tu as le droit UNIQUEMENT de : remplacer une donnée en dur par une prop, ajouter un `map()` sur une liste existante, brancher un `useForm` sur un formulaire existant, ajouter un état vide/chargement qui réutilise les classes déjà présentes dans le composant.
- Si une donnée réelle ne rentre pas dans le design existant : tu t'arrêtes, tu m'expliques le conflit, tu proposes 2 options. Tu ne redessines rien de ta propre initiative.

## Langue

- Interface, libellés, messages de validation, noms d'alertes : français.
- Code, noms de classes, variables, migrations, commits : anglais.

## Qualité

- Toute logique métier vit dans des classes de `app/Services` ou `app/Support`, jamais dans un contrôleur.
- Les contrôleurs : valider, appeler un service, retourner `Inertia::render()`. Rien d'autre.
- Un test Pest/PHPUnit par règle de calcul métier.
- Avant d'écrire du code, tu listes les fichiers que tu vas créer ou modifier et tu attends ma validation.
