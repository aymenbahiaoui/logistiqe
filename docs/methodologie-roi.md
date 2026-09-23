# Méthodologie du Retour sur investissement (ROI)

Ce document explique, chiffre par chiffre, comment la page **Retour sur investissement**
(`/roi`) calcule ce qu'elle affiche. Il est écrit pour être montré tel quel à un client :
chaque montant affiché dans l'application renvoie à une section de ce document.

## Principes (non négociables)

- **Prudence** — tout gain est valorisé à la **marge**, jamais au chiffre d'affaires. En cas
  de doute sur une hypothèse, la valeur basse est retenue.
- **Attribution** — un gain n'est compté que si une **action humaine tracée** a suivi une
  alerte ou une recommandation de la plateforme (commande créée depuis une alerte, client
  relancé puis revenu, lot écoulé avant péremption). Sans action tracée, aucun gain.
- **Unicité** — chaque gain est rattaché à un événement source unique
  (`company_id, type, source_type, source_id`, contrainte d'unicité en base). Aucun gain
  n'est jamais compté deux fois, même si plusieurs "agents" ont signalé la même situation.
- **Transparence** — chaque ligne du registre porte sa méthode de calcul et les données qui
  l'ont produite (colonne `donnees_calcul`), consultable depuis la page.
- **Honnêteté** — un indicateur dont la donnée nécessaire n'existe pas affiche
  **« non disponible »**, jamais une estimation inventée.

## Le registre : `roi_gains`

C'est la **seule source de vérité** de tous les chiffres de ROI affichés dans l'application —
la page `/roi` et la phrase de synthèse du tableau de bord ne font que lire et agréger cette
table, jamais recalculer quoi que ce soit par eux-mêmes. Elle est alimentée une fois par nuit
par la commande `roi:calculer` (03:40, dernière de la chaîne nocturne), qui exécute les cinq
calculateurs ci-dessous puis enregistre chaque gain qu'ils décident d'attribuer.

**Idempotence** : rejouer `roi:calculer` ne crée jamais de doublon — chaque gain est identifié
de façon unique par sa source (l'alerte, le client, ou le mois concerné), et un rejeu met à
jour la ligne existante plutôt que d'en créer une nouvelle.

**Garde-fou d'activation** : aucun gain n'est jamais enregistré pour une période antérieure à
`companies.activated_at` — la date de fin du **premier import réussi** de la société (jamais
la date de la première vente : l'historique importé est antérieur à l'usage réel de la
plateforme et sert de période de référence "avant la plateforme", pas de période à créditer).

## Les cinq types de gains

### 1. Ventes récupérées (`vente_recuperee`)

Pour chaque alerte "risque de rupture" (`type = risque_rupture`, générée par l'Agent
Prévision — jamais `stock_risque_rupture` de l'Agent Stock, qui ne conserve pas le niveau de
stock au moment de la détection, indispensable au contrôle ci-dessous) :

1. Une commande fournisseur doit avoir été **passée après** la première détection et
   **réceptionnée avant** la date de rupture prévue.
2. Le stock ne doit **jamais être tombé à zéro** entre la détection et la réception.
3. Le gain = quantité prévue sur la fenêtre (lue dans `forecast_snapshots`, la prévision
   active au moment de la détection) × marge unitaire (prix de vente − prix d'achat).

**Limite de donnée assumée** : le socle ne conserve pas d'historique du niveau de stock
(`stock_movements` n'est alimenté aujourd'hui que par les imports, jamais par les ventes ou
les réceptions). Le contrôle "jamais tombé à zéro" part donc du niveau de stock **réellement
enregistré par l'alerte elle-même** au moment de la détection, puis rejoue les seuls
mouvements de stock réellement enregistrés sur la fenêtre. Quand aucun mouvement n'existe sur
cette fenêtre (le cas le plus fréquent aujourd'hui), le gain est **quand même compté** — rien
ne vient contredire l'hypothèse d'une rupture évitée — mais la confiance est plafonnée à
**Faible** et la méthode l'indique explicitement.

### 2. Pertes évitées (`perte_evitee`)

Généralise `dlc_loss_history` (déjà tenue à jour par le module DLC) sans rien recalculer :
gain = valeur détectée à risque − valeur réellement perdue, pour chaque mois clos depuis
l'activation. Jamais négatif.

### 3. Clients récupérés (`client_recupere`)

Réutilise `CustomerChurnDetector` tel quel pour identifier les clients en rupture. Si le
client repasse commande dans les `seuil_jours_retour_client_recupere` jours suivant le
signalement (60 par défaut), le gain = marge des commandes des 90 jours suivant le retour,
**plafonnée à son volume habituel** des 90 jours précédant l'arrêt — un client qui revient en
achetant bien plus que d'habitude ne gonfle pas artificiellement le gain attribué.

### 4. Économie de stock (`economie_stock`)

Compare la valeur du stock en surstock à une **référence unique par société**
(`roi_stock_baselines`), jamais recalculée une fois capturée :

- **Reconstituée à la date d'activation** quand c'est possible, à partir du dernier mouvement
  d'ajustement de stock antérieur à l'activation (posé par l'import initial) et de la vitesse
  de vente antérieure (réutilise `SalesVelocityCalculator`/`StockCoverageCalculator`, jamais
  réimplémentés).
- **À défaut** (aucun mouvement de stock disponible avant l'activation), la référence est
  capturée au premier calcul de ROI, avec une confiance **Faible** et cette limite explicitée
  dans la méthode du gain.

La baisse de valeur (référence − actuelle) × taux de coût de possession annuel configurable
(15 %/an par défaut), proratisée au mois, donne le gain mensuel. **Un produit tombé en risque
de rupture depuis la référence est exclu de la comparaison** (des deux côtés) : sa disparition
du surstock est une rupture, jamais un désengorgement volontaire à valoriser.

### 5. Économie d'achat (`economie_achat`)

Compare le taux de "commandes urgentes" sur l'historique importé avant l'activation à celui
depuis l'activation. Économie = (taux avant − taux actuel) × nombre de commandes actuelles ×
majoration moyenne d'une commande urgente.

**Ce paramètre (`majoration_commande_urgente_dh`) n'a aucune valeur par défaut** : tant que le
client ne l'a pas renseigné dans les paramètres de la société, cet indicateur affiche
**« non disponible »**, jamais une estimation inventée.

**Définition de "commande urgente"** — le socle ne conserve pas d'historique du niveau de
stock, donc la définition littérale ("commande passée avec moins de X jours avant rupture")
n'est pas calculable, y compris pour l'historique importé avant l'activation. Proxy honnête et
calculable pour toute commande, ancienne ou récente : le délai **réellement demandé** au
fournisseur (date promise − date de commande) anormalement court par rapport aux délais
habituels — sous `seuil_commande_urgente_jours` (5 jours par défaut). Cette même définition
est utilisée pour le KPI achats "taux de commandes urgentes" (voir plus bas).

## Le ROI de la plateforme

- **ROI mensuel** = gains du mois / prix mensuel de l'abonnement.
- **ROI cumulé** = gains cumulés depuis l'activation / (prix mensuel × nombre de mois pleins
  écoulés depuis l'activation).
- Tant que la société a moins d'un mois complet d'activité, la page affiche
  **« En cours de mesure »** plutôt qu'un ratio instable sur une fenêtre trop courte.
- Prix des plans : `config/plans.php` — **valeurs provisoires, marquées « À CONFIRMER »**
  dans le fichier. À remplacer par les prix réels avant toute mise en production.

## KPI par domaine (business plan §15, §4)

- **Achats** : délai fournisseur moyen annoncé vs constaté (mesures directes, aucun
  recalcul du score de fiabilité existant), taux de commandes urgentes (voir ci-dessus).
  **"Évolution du prix d'achat par produit" (prompt 23 §1)** : `purchase_order_lines`
  conserve désormais `prix_unitaire_commande`/`prix_unitaire_recu` par ligne de commande.
  `App\Services\Achats\PrixAchatAnalyzer` calcule la variation moyenne sur 12 mois glissants,
  **uniquement pour les produits ayant au moins 2 mois distincts de prix réels renseignés** —
  en dessous, l'indicateur reste honnêtement "non disponible" pour ce produit plutôt qu'une
  estimation sur un point de donnée unique. Le pourcentage affiché au niveau société est la
  moyenne sur les seuls produits qui qualifient.
- **Transport** : nombre de livraisons et taux de remplissage moyen (30 jours glissants,
  réutilise `DeliveryPlanner::calculerTauxRemplissage()` tel quel). Coût par livraison
  **seulement si** `cout_par_livraison_dh` est renseigné dans les paramètres — sinon
  "non disponible". *(Distinct du coût de livraison "à vol d'oiseau" du prompt 23 §4 —
  voir `docs/roadmap-technique.md` — qui vit sur l'écran Livraisons, pas dans ce KPI ROI :
  les deux sources de coût coexistent délibérément, l'une manuelle et toujours disponible,
  l'autre calculée mais dépendante de données GPS souvent incomplètes.)*
- **Entrepôt (prompt 23 §3)** : temps de préparation et productivité sont **disponibles dès
  qu'au moins une session de préparation a été chronométrée** (boutons "Démarrer/Terminer
  la préparation" sur l'écran Livraisons, `App\Models\PickingSession`). Tant qu'aucune
  session n'a jamais été chronométrée, l'indicateur reste honnêtement "non disponible" —
  jamais une estimation inventée.

## Tableau récapitulatif — statut de chaque KPI du business plan §15

| KPI | Statut | Donnée manquante, le cas échéant |
|---|---|---|
| Ventes récupérées | Calculé | — |
| Pertes évitées | Calculé | — |
| Clients récupérés | Calculé | — |
| Économie de stock | Calculé | Référence pré-activation reconstituée seulement si un mouvement de stock existe avant `activated_at` ; sinon confiance Faible |
| Économie d'achat | Calculé si `majoration_commande_urgente_dh` renseigné | Ce paramètre, saisi par le client |
| ROI mensuel / cumulé | Calculé (dès 1 mois plein d'activité) | Prix des plans à confirmer (`config/plans.php`) |
| Achats — délai annoncé vs constaté | Calculé | — |
| Achats — taux de commandes urgentes | Calculé | — |
| Achats — évolution du prix d'achat | Calculé si ≥ 2 mois distincts de prix réels par produit | Historique de prix trop court pour certains produits |
| Transport — nombre de livraisons | Calculé | — |
| Transport — taux de remplissage moyen | Calculé | — |
| Transport — coût par livraison (KPI ROI) | Calculé si `cout_par_livraison_dh` renseigné | Ce paramètre, saisi par le client |
| Entrepôt — temps de préparation / productivité | Calculé si ≥ 1 session chronométrée | Aucune session `PickingSession` chronométrée encore |
