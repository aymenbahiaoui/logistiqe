# Rapport d'avancement — Intelligence Logistique

Comparaison de l'état réel du code (au 2026-09-23) avec la spécification en 18 prompts de `plan.txt`, plus les prompts 19 (historique de prévisions et analyse d'écart), 20 (objectifs commerciaux et détection de sous-performance à trois références, business plan §5), 21 (intelligence géographique, business plan §11 — réalise ce que `plan.txt` demandait déjà au prompt 14) et 22 (KPI de ROI, business plan §15), tous ajoutés ou complétés hors séquence initiale au fil de cette session. Chaque affirmation ci-dessous est vérifiée sur le code : contrôleurs, services, migrations, routes, tests, pages React.

## Résumé exécutif

Le backend est largement construit : **17 des 18 prompts de `plan.txt` sont couverts**, dont l'intégralité du MVP (prompts 0 à 9), plus les **prompts 19, 20, 21 et 22** (hors plan initial), tous désormais complets (le prompt 20 hors sa section 6, niveaux d'autorisation, explicitement reportée). Le moteur de calcul, les 6 agents métier (Prévision, Stock, Alertes, Exécutif, DLC, Approvisionnement, Entrepôt, Transport), la couche IA narrative, le modèle de plans/quotas et désormais le registre de ROI sont tous implémentés avec tests. Le respect des contraintes non négociables (aucune route `/api`, aucun `axios`/`fetch`, isolation multi-société via scope global, mutations en `router.post`/`useForm`) est vérifié et conforme.

Deux lacunes structurelles restantes :
- **Prompt 17 (Automatisation/fiabilité) : partiel.** La commande `logistics:health` n'existe pas ; le journal d'audit est limité aux alertes et aux logs IA (pas d'import, de paramétrage, ni de validation de commande) ; les narrations IA ne passent pas par une file d'attente.
- **Prompt 18 (Recette) : partiel.** `docs/recette.md` n'existe pas.

L'anomalie de devise précédemment signalée (€ au lieu de DH) est **corrigée** : un helper centralisé `App\Support\Money` a été créé et rétrofité dans les 5 fichiers concernés (voir Prompt 20 ci-dessous).

---

## Tableau de synthèse

| # | Prompt | Statut | Preuve principale |
|---|--------|--------|--------------------|
| 0 | Règles CLAUDE.md | ✅ Fait | `CLAUDE.md` à la racine, contenu conforme au texte du prompt |
| 1 | Audit frontend | ✅ Fait | `docs/frontend-inventory.md` (7 sections attendues présentes) |
| 2 | Fondations Laravel+Inertia | ✅ Fait | Breeze en mode Inertia, `HandleInertiaRequests`, `CompanyScope`, `routes/web.php` complet |
| 3 | Modèle de données | ✅ Fait | Toutes les entités listées existent, `company_id` partout, soft deletes sur products/suppliers/customers, `DemoMoroccanSeeder` |
| 4 | Import Excel/CSV | ✅ Fait | Wizard 4 étapes, `ColumnMatcher` (flou FR/EN), mapping mémorisé, `ProcessDataImport` en queue, idempotent |
| 5 | Moteur de calcul | ✅ Fait | 5 calculateurs dans `app/Services/Logistics`, résultats typés, `Confidence`, tests Unit exhaustifs |
| 6 | Agent Prévision | ✅ Fait | `DemandForecaster`, table `forecasts`, `forecast:run` planifié 03:00 ; écart vs prévision désormais réel (voir prompt 19) |
| 7 | Agent Stock | ✅ Fait | `StockClassifier` avec les 6 statuts exacts du prompt, seuils dans `company_settings`, recalcul auto via `StockMovementObserver` |
| 8 | Système d'alertes | ✅ Fait | `AlertEngine` (dédup/historique/résolution auto), 3 niveaux stricts, actions en `router.post`, `AlertsJournal.jsx` filtrable |
| 9 | Agent Exécutif | ✅ Fait | `ExecutiveSummaryService` mis en cache + invalidation versionnée, `NarrativeComposer`, blocs `Inertia::defer()` |
| 10 | DLC | ✅ Fait | `DlcRiskAnalyzer`, escalade 4 niveaux, `dlc_loss_history` mensuel ; valorisation en DH via `App\Support\Money` |
| 11 | Approvisionnement/Fournisseurs | ✅ Fait | Cycle de vie complet, score de fiabilité détaillé, boucle fermée vers `ReorderPointCalculator` (testée), regroupement des brouillons par fournisseur | ⚠️ Minimum de commande **affiché seulement**, jamais bloquant (choix documenté) |
| 12 | Agent Entrepôt | ✅ Fait | `ReimplantationRecommender`, `FifoController` + alertes, `docs/roadmap-technique.md` documente le slotting avancé |
| 13 | Agent Transport | ✅ Fait | `DeliveryPlanner`, `RouteOrderManager`, feuille de route imprimable, suivi livrée/non livrée/reportée + motif |
| 14 | Intelligence géographique | ✅ Fait *(livré au prompt 21)* | `ZoneNormalizer`/`ZoneAnalyzer` (concentration HHI, dynamique, sous-exploitation, attrition, coût de service), alerte `geographie_zone`, `/analyses` sans donnée mockée |
| 15 | IA narrative | ✅ Fait | `NarrativeService` (cache sha256, fallback gabarits), `AnthropicClient`, clé API serveur uniquement, `NarrativeUsageLog` pour la facturation — seul point d'appel LLM de tout le produit, voir `ai.txt` |
| 16 | Plans et droits | ✅ Fait | `Plan`/`Feature` enums, `FeatureGate`, `QuotaTracker`, middleware `feature:xxx` avec redirection + message (jamais d'erreur brute) |
| 17 | Automatisation/perf/fiabilité | ⚠️ **Partiel** | Planificateur décalé ✅, queues pour imports/recalculs ✅, cache versionné ✅ — mais `logistics:health` absent, audit trail incomplet, narrations IA non mises en queue |
| 18 | Tests/démo/recette | ⚠️ **Partiel** | ~59 fichiers de tests Feature/Unit, isolation multi-société testée, seeder démo complet — mais `docs/recette.md` absent |
| 19 | *(hors plan.txt)* Historique de prévisions et analyse d'écart | ✅ Fait | `forecast_snapshots` (instantanés immuables), `forecast:evaluer-ecarts` (03:05), `forecast:backtest`, `EcartAnalyzer::fiabilite()` (MAPE/biais), alerte `ecart_prevision` |
| 20 | *(hors plan.txt)* Objectifs commerciaux et sous-performance à 3 références | ✅ Fait (§1–5), §6 reportée | `sales_targets`, `SousPerformanceAnalyzer`, `CommercialActionRecommender`, `CustomerChurnDetector`, alerte `sous_performance_commerciale`, écran `/objectifs`, `App\Support\Money` |
| 21 | *(business plan §11, réalise le prompt 14)* Intelligence géographique | ✅ Fait | `ZoneNormalizer` (dictionnaire d'alias villes, jamais de rejet), `ZoneAnalyzer` (HHI, dynamique, sous-exploitation, attrition via `CustomerChurnDetector`, coût de service via `DeliveryPlanner`), alerte `geographie_zone`, `/analyses` entièrement réel, intégration à la synthèse narrative |
| 22 | *(business plan §15)* KPI de ROI | ✅ Fait | `roi_gains` (registre unique, 5 calculateurs), `roi:calculer` (03:40), `/roi` sans FeatureGate (tous plans), méthodologie complète dans `docs/methodologie-roi.md` |

---

## Détail par domaine

### Socle technique (prompts 0–2)
- `CLAUDE.md` reprend mot pour mot les règles du prompt 0 (stack, interdiction API, langue, qualité).
- Authentification : Laravel Breeze en mode Inertia (`laravel/breeze ^2.4`), pas de Fortify. Écrans `Auth/Login.jsx`, `Register.jsx`, `ForgotPassword.jsx`, `ResetPassword.jsx`.
- Multi-société : `App\Models\Concerns\BelongsToCompany` (auto-stamp `company_id` + scope global `CompanyScope`), appliqué à 21 modèles métier. Testé (`CompanyScopeTest`, `BusinessModelsCompanyScopeTest`, `DataImportCompanyScopeTest`).
- Données partagées Inertia (`HandleInertiaRequests`) : utilisateur, société, rôle, plan, fonctionnalités du plan, compteur d'alertes non lues, messages flash — conforme au prompt.
- **Aucune route `/api` n'existe** ; **aucun `axios`/`fetch`** dans `resources/js` — contrainte respectée à 100 %.

### Modèle de données et import (prompts 3–4)
- Schéma complet conforme à la liste d'entités du prompt 3, avec factories réalistes et `DemoMoroccanSeeder` (120 produits, 8 fournisseurs, 40 clients, 6 mois de ventes, villes marocaines).
- Import : lecture chunkée (CSV via générateur `SplFileObject`, XLSX via `ChunkReadFilter`), détection floue de colonnes bilingue, mapping mémorisé par société/type (`ImportColumnMapping`), validation avec rapport clair avant écriture, écriture idempotente par clé naturelle (`ImportWriter`), job `ProcessDataImport` en queue avec progression.

### Moteur de calcul et agents (prompts 5–13)
- `app/Services/Logistics` : les 5 calculateurs demandés existent, chacun retourne un objet `Result` typé avec confiance et explication en français, aucune division par zéro silencieuse (contrats testés en Unit).
- Agent Prévision, Agent Stock, Système d'alertes, Agent Exécutif, DLC, Approvisionnement, Entrepôt, Transport : tous implémentés avec la logique métier demandée, orchestrés par des commandes planifiées (`forecast:run`, `forecast:evaluer-ecarts`, `dlc:recalculer`, `fournisseurs:recalculer-alertes`, `ventes:analyser-sous-performance`) décalées à 03:00/03:05/03:15/03:20/03:25 pour ne pas tout lancer en même temps.
- Boucle fermée Approvisionnement → Stock : `SupplierLeadTimeEstimator` alimente `ReorderPointCalculator`, vérifié par `ReorderPointClosedLoopTest`.
- FIFO : `FifoController` détecte les violations et alimente `EntrepotAlertGenerator`.

### IA générative : où elle intervient réellement

Un seul point d'intégration LLM existe dans tout le produit : `NarrativeService::raconter()`, appelé uniquement par `ExecutiveSummaryService` pour habiller le bloc « Synthèse narrative » du tableau de bord (`/dashboard`) — jamais pour décider, classifier, prévoir ou calculer quoi que ce soit (respecte strictement le prompt 15 : « Le LLM ne fait QUE reformuler »). Tous les autres modules nommés « Agent X » (Prévision, Stock, DLC, Approvisionnement, Entrepôt, Transport) sont du calcul statistique/déterministe en PHP pur, sans LLM ni ML — le nom marketing « agent » ne doit pas être confondu avec de l'IA générative. Détail complet de la chaîne technique (prompt/fallback/cache/quota/coûts) dans `ai.txt` à la racine du projet.

### Ce qui manque ou est incomplet

**Prompt 17 — Automatisation, performance, fiabilité (partiel) :**
- ✅ Planificateur : recalculs nocturnes décalés par société.
- ✅ Queues : `ProcessDataImport`, `RecalculateStockClassification`, `RecalculateDlcRisk` sont `ShouldQueue`.
- ❌ **Narrations IA non mises en queue** : `NarrativeService` s'exécute en synchrone dans la requête, contrairement à l'exigence explicite du prompt (« Files d'attente pour tous les traitements longs : imports, recalculs, narrations IA »).
- ❌ **Commande `php artisan logistics:health` absente**, ainsi que l'écran « qualité des données » qu'elle est censée alimenter.
- ⚠️ **Journal d'audit incomplet** : seuls `AlertHistoryEntry` (historique des alertes) et `NarrativeUsageLog` (coûts IA) existent. Rien ne trace qui a importé un fichier, modifié un paramètre de société, ou validé une commande fournisseur — alors que `DataImport` a bien un `user_id` et que `PurchaseOrder` a un cycle de vie, ces actions ne sont pas journalisées nommément.
- ✅ Cache : `ExecutiveSummaryService` en cache avec compteur de version par société, invalidé après import/recalcul/forecast (testé).

**Prompt 18 — Tests, démo, recette (partiel) :**
- ✅ Suite de tests large (~59 fichiers), isolation multi-société testée sur chaque domaine, scénarios métier testés (`ReorderPointClosedLoopTest`, `StockAlertGenerationTest`, etc.).
- ✅ Seeder de démonstration marocain cohérent, couvrant désormais toutes les tables (alertes stock bas, péremption proche, livraison en retard, commande en retard, écart de prévision).
- ❌ **`docs/recette.md` n'existe pas** — pas de checklist manuelle écran par écran.
- Le scénario « gamme en baisse » du seeder n'est plus une alerte texte fixe : un produit reçoit désormais une vraie baisse de ventes sur ses 35 derniers jours (données réellement générées), rejoué par `forecast:backtest`, et l'alerte `ecart_prevision` qui en résulte est un signal réellement calculé par `EcartAnalyzer` — plus de `anomalie_ventes` codé en dur.

**Prompt 19 — Historique de prévisions et analyse d'écart (hors `plan.txt`, ajouté cette session) :**
- ✅ Table `forecast_snapshots` : chaque prévision émise par `forecast:run` est figée (immuable), avec sa période cible exacte.
- ✅ `forecast:evaluer-ecarts` (planifiée 03:05, entre `forecast:run` et `dlc:recalculer`) : évalue une fois pour toutes chaque instantané dont la période est terminée, en sommant les ventes réelles sur `[periode_debut, periode_fin]`.
- ✅ `forecast:backtest {--mois=} {--company=}` : amorce l'historique en rejouant `DemandForecaster` sur des dates de coupe passées hebdomadaires, avec un historique de ventes STRICTEMENT borné avant la date de coupe (`SalesHistoryFetcher`) — testé explicitement contre la fuite de données futures (`BacktestForecastCommandTest::test_never_leaks_sales_that_occur_after_the_cutoff_date`).
- ✅ `EcartAnalyzer::fiabilite()` : MAPE + biais signé sur les instantanés évalués, alimente la `Confidence` des prévisions futures du même produit (plafonnement uniquement, jamais de bonus).
- ✅ Alerte `ecart_prevision` (`ForecastGapAlertGenerator`), avec un mécanisme de périmètre calqué sur `EntrepotAlertGenerator`/FIFO pour éviter qu'un run ultérieur non lié ne résolve automatiquement une alerte plus ancienne.
- ✅ Carte KPI « Fiabilité du moteur (MAPE) » ajoutée à `/forecast` sans aucune modification de JSX (liste de cartes déjà pilotée par les props) ; le détail par produit reste dans le Journal d'alertes existant plutôt que d'ajouter un nouveau bloc — décision validée explicitement avec l'utilisateur face au gel du design.
- Bug réel trouvé et corrigé pendant l'implémentation : une prévision quasi nulle (ex. `0.0000084`) faisait exploser le pourcentage d'écart au-delà de la capacité de la colonne `decimal(10,2)` — corrigé par un seuil de négligeabilité (0,5 unité), distinct du cas « aucune prévision ».

**Prompt 20 — Objectifs commerciaux et sous-performance à 3 références (business plan §5, hors `plan.txt`, sections 1 à 5 livrées, section 6 reportée) :**
- ✅ Table `sales_targets` (portée global/gamme/marque/produit, même triade que `forecasts`), écran `/objectifs` (nouvelle entrée sidebar), import Excel/CSV (nouveau type `objectifs` greffé sur l'infrastructure existante, aucune duplication).
- ✅ `App\Services\Commercial\SousPerformanceAnalyzer` : compose (sans les modifier) `UnderperformanceDetector` et `EcartAnalyzer` existants ; pro-rata correct en début de mois ; 4 situations distinctes ; n'échoue jamais sans objectif défini.
- ✅ `CommercialActionRecommender` : chaîne de règles documentée et ordonnée, ne contredit jamais une recommandation DLC déjà émise (testé explicitement) ; `CustomerChurnDetector` produit la liste nominative de clients en rupture (date dernier achat, fréquence habituelle, volume perdu estimé).
- ✅ Contraintes commerciales (`company_settings` : marge minimale, remise maximale, budget promotionnel) avec plafonnement réel des remises et bascule vers une action gratuite quand le budget est épuisé — premier formulaire réellement persisté sur la page Paramètres.
- ✅ Alerte `sous_performance_commerciale` (résolution automatique, contrairement à l'alerte `ecart_prevision` du prompt 19 qui est un fait historique jamais réévalué), planifiée à 03:25, remonte dans la synthèse narrative du tableau de bord.
- ⚠️ **Limitation documentée** : la détection nocturne automatique couvre les portées produit et gamme uniquement ; marque et global restent saisissables et importables mais pas encore analysés chaque nuit.
- Deux bugs réels trouvés et corrigés en testant sur données réelles (pas seulement en tests unitaires) : le budget promotionnel n'était jamais réellement décrémenté (variable jamais mise à jour) ; une recommandation « Liquidation » affichait une valeur de 0 DH (elle utilisait le CA de la période — nul pour un produit qui vient de s'effondrer — au lieu de la valeur du stock à écouler).
- Devise : `App\Support\Money::dh()`/`dhAbrege()` créé et rétrofité dans les 5 fichiers où l'euro apparaissait (`StockClassificationController.php`, `DlcController.php`, `AchatController.php`, `NarrativeComposer.php`, `ExecutiveSummaryPresenter.php`) — l'anomalie de devise notée dans les sessions précédentes est résolue.

**Prompt 21 — Intelligence géographique (business plan §11, réalise le prompt 14 de `plan.txt`) :**
- ✅ `App\Services\Geographie\ZoneNormalizer` : dictionnaire d'alias (Casa→Casablanca, Fes/Fez→Fès, Tanger/Tangier/Tanja→Tanger, etc.), ne rejette jamais une valeur inconnue (titre-case de secours), résolution en cascade zone client → zone de la vente → ville client → « Zone non renseignée ».
- ✅ `App\Services\Geographie\ZoneAnalyzer` (pur, sans Eloquent) : par zone — part du chiffre d'affaires, dynamique (croissance/stable/recul vs période précédente et année précédente), concentration (indice Herfindahl-Hirschman sur l'échelle standard 0–10 000), sous-exploitation (nombre de clients ou panier moyen sous un seuil paramétrable), attrition (réutilise `CustomerChurnDetector` tel quel, jamais réimplémenté), taux de remplissage moyen des livraisons (réutilise `DeliveryPlanner::calculerTauxRemplissage()`, marque « non disponible » plutôt que d'inventer une donnée). Confiance systématiquement plafonnée (jamais relevée) selon l'historique disponible.
- ✅ `App\Services\Geographie\GeographieAnalysisService` : orchestrateur Eloquent, une seule requête groupée pour les ventes (400 jours d'historique pour l'attrition), une seule requête groupée pour les livraisons — aucune requête N+1 même avec 15 zones (testé par comparaison directe du nombre de requêtes petite vs grande société). Résultat mis en cache et invalidé via le même compteur de version partagé (`ExecutiveSummaryCacheVersion`) que les prompts 9/19/20.
- ✅ Alerte `geographie_zone` (`GeographieAlertGenerator`, balayage complet à résolution automatique comme les alertes Stock) : « action requise » si la zone principale est elle-même en recul durable ou si l'attrition se concentre sur une zone dominante/dépendante ; « vigilance » sinon dès qu'un seuil de dépendance ou un recul durable est franchi. Planifiée à 03:30, dernière de la chaîne nocturne.
- ✅ `/analyses` : les 3 blocs déférés (`analyticsStats`, `categoryPerformance`, `analyticsInsights`) sont désormais alimentés par de vraies données de zone — plus aucune donnée mockée sur cette page. Aucune structure JSX/CSS n'a été modifiée ; seul le titre codé en dur « Performance par catégorie » a été renommé en « Performance par zone » après validation explicite (question bloquante posée à l'utilisateur, seul point du gel de design nécessitant un changement visible).
- ✅ Intégration à la synthèse narrative du tableau de bord (`ExecutiveSummaryService`/`NarrativeComposer`) : la phrase géographique la plus sévère (dépendance ou recul de la zone principale) apparaît en tête du récit quand une alerte `geographie_zone` ouverte existe.
- ✅ `DemoMoroccanSeeder` enrichi pour raconter une vraie histoire géographique (calculée, jamais codée en dur) : Casablanca dominante avec un léger recul récent, Tanger en forte croissance, Fès avec peu de clients mais un bon panier moyen, des clients sans zone renseignée, des clients « Casa » (variante orthographique repliée sur Casablanca par le normaliseur). Les alertes `geographie_zone` issues du bruit statistique sur les zones non pilotées par le scénario (autres clients répartis sur des dizaines de quartiers réels) sont élaguées après coup, ne laissant que le signal volontaire — même traitement que pour `sous_performance_commerciale` (prompt 20) et `ecart_prevision` (prompt 19).
- Bug réel trouvé et corrigé pendant l'implémentation : `customers.ville`/`zone` et `sales.ville`/`zone` sont des colonnes `NOT NULL` en base — l'hypothèse initiale d'utiliser `null` pour « zone non renseignée » violait la contrainte ; corrigé en utilisant `''` (déjà traité comme vide par `ZoneNormalizer`, aucun changement de logique nécessaire) dans le seeder et les tests.
- Un second bug a été évité avant exécution (pas un vrai incident) : la commande `geographie:analyser` n'invalidait pas initialement le cache versionné partagé, contrairement à toutes les autres commandes nocturnes — corrigé avant le premier test.

**Prompt 22 — KPI de ROI (business plan §15) :**
- ✅ `roi_gains` : la seule source de vérité de tous les chiffres de ROI, un enregistrement par gain, unique par `(company_id, type, source_type, source_id)` — un rejeu de `roi:calculer` met à jour en place, ne duplique jamais.
- ✅ Cinq calculateurs dans `App\Services\Roi`, un par type (`VentesRecupereesCalculator`, `PertesEviteesCalculator`, `ClientsRecuperesCalculator`, `EconomieStockCalculator`, `EconomieAchatCalculator`), tous derrière l'interface `GainCalculator` : jamais de gain sans action humaine tracée (commande créée depuis une alerte, client relancé revenu, lot écoulé avant DLC), toujours valorisé à la marge, jamais au chiffre d'affaires.
- ✅ `activated_at` (`companies`) = fin du premier import réussi, jamais la date de la première vente importée — l'historique importé sert de période de référence « avant la plateforme », jamais de période créditée. Aucun gain n'est jamais enregistré avant ce point (`CalculateRoiCommand`, testé explicitement — `ActivationDateGuardTest`).
- ✅ ROI de la plateforme : mensuel et cumulé, prix des plans dans `config/plans.php` (**valeurs provisoires marquées « À CONFIRMER »** — Essential 490 DH, Business 990 DH, Advanced 1990 DH, à remplacer avant mise en production), « En cours de mesure » tant que la société a moins d'un mois d'activité.
- ✅ `/roi` : nouvelle page dédiée (précédent : `/objectifs`), **sans aucun `App\Services\Plans\FeatureGate`** — disponible sur tous les plans y compris Essential, testé explicitement (`RoiPageWiringTest`).
- ✅ Intégration à la synthèse narrative : la phrase ROI mensuelle remplace la phrase de plus faible priorité (le plafond reste à 6 phrases, jamais relevé).
- ⚠️ **Deux indicateurs honnêtement marqués « non disponible »**, documentés dans `docs/methodologie-roi.md` : l'évolution du prix d'achat par produit (`purchase_order_lines` ne conserve aucun prix unitaire) et le temps de préparation en entrepôt (aucun horodatage de picking) ; l'économie d'achat reste « non disponible » tant que le client n'a pas renseigné la majoration d'une commande urgente (aucune valeur par défaut inventée).
- Limite de donnée assumée et documentée : le socle ne conserve pas d'historique du niveau de stock (`stock_movements` n'est alimenté que par les imports) — le contrôle « le stock n'est jamais tombé à zéro » (ventes récupérées) et la référence de surstock (économie de stock) s'appuient sur ce qui est réellement enregistré, avec repli explicite en confiance Faible plutôt que d'inventer une vérification.
- Un bug réel trouvé et corrigé pendant la validation (pas seulement en tests unitaires) : `EconomieStockCalculator` comparait une valeur d'énumération castée (`Builder::pluck()` hydrate le cast du modèle) à une chaîne brute — l'exclusion « produit tombé en rupture depuis la référence » ne s'appliquait jamais. Corrigé, testé (`EconomieStockCalculatorTest`).
- 24 tests (`tests/Unit/Services/Roi`, `tests/Feature/Roi`) couvrant : rupture évitée/non évitée, alerte sans action, stock tombé à zéro malgré la commande, client revenu dans/hors délai, plafonnement au volume habituel, double signalement (un seul gain), surcoût non renseigné, société de moins d'un mois, rejeu sans doublon, isolation multi-société, accès sans FeatureGate.

### Autres écarts constatés (hors plan.txt)

- **Back-office « superviseur »** (`components/dashboard/CompaniesPage`, `BillingPage`, `SupervisorOverview`, etc.) référencé dans `Dashboard.jsx` mais explicitement documenté comme hors périmètre dans le commentaire de fin de `routes/web.php` — aucun contrôleur ne le sert. Ce n'est pas un écart avec `plan.txt` (qui ne le demande pas) mais un risque de confusion si quelqu'un clique sur ce mode.
- `Feature::Integrations`, `Feature::Automatisations`, `Feature::AgentsAvances` (plan Advanced) existent comme cases d'enum mais n'ont aucun écran ni service associé — cohérent avec le fait que le prompt 16 ne demande que le *gate*, pas les fonctionnalités elles-mêmes.
- `SettingsController`/`Parametres.jsx` : le nom du secteur d'activité et la liste d'intégrations restent mockés côté React, sans `useForm` ni persistance.
- `ReportController`/`Rapports.jsx` : aucun moteur de rapport réel, uniquement une route de navigation vers une page mock.

---

## Recommandations, par ordre de priorité

1. **Écrire `docs/recette.md`** (prompt 18) : une checklist manuelle écran par écran est un livrable explicitement demandé et peu coûteux à produire à partir de l'inventaire ci-dessus.
2. **Ajouter la commande `logistics:health`** (prompt 17) : fraîcheur des imports, produits sans historique, fournisseurs sans délai — les données sources existent déjà (`DataImport.created_at`, `Sale`, `Supplier.delai_annonce_jours`), il s'agit principalement d'agréger.
3. **Mettre `NarrativeService::generer()` en queue** pour respecter la contrainte du prompt 17, ou documenter explicitement pourquoi ce choix synchrone a été fait (le narratif étant généralement de petite taille, l'impact peut être jugé négligeable — mais cela mérite une décision explicite plutôt qu'un oubli).
4. **Étendre le journal d'audit** au-delà des alertes et de l'IA : à minima les imports (déjà tracés par `user_id`, il manque juste la restitution) et la validation des commandes fournisseurs (`envoyer`/`confirmer`/`recevoir`/`annuler`), pour répondre littéralement au prompt 17.
5. **Étendre `ventes:analyser-sous-performance` aux portées marque et global** (prompt 20) : la table `sales_targets` et l'écran les acceptent déjà, seule la détection nocturne automatique s'arrête à produit/gamme.
6. **Livrer le prompt 20 §6** (niveaux d'autorisation manager/owner pour valider une remise) une fois le cœur de la détection/recommandation validé à l'écran.
7. **Confirmer les prix réels des plans dans `config/plans.php`** (prompt 22) : les valeurs actuelles (Essential 490 DH, Business 990 DH, Advanced 1990 DH) sont provisoires et marquées comme telles — le ROI affiché en dépend directement.
