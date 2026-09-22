# Roadmap technique — Agent Entrepôt

Ce document liste, **sans les implémenter**, les trois extensions "au-delà de
la version standard" envisagées pour Agent Entrepôt, avec pour chacune le
point d'extension déjà présent dans le code actuel — pour qu'un futur
développement ne parte pas d'une page blanche.

## 1. Slotting précis au niveau emplacement/bin (au-delà de la zone)

**Aujourd'hui** : toute la logique (`App\Services\Entrepot\
ReimplantationRecommender`, `App\Models\StorageZone`) raisonne au niveau
"zone" (`nom`, `type`, `priorite`) — il n'existe aucune notion d'emplacement,
allée, travée ou bac à l'intérieur d'une zone.

**Extension envisagée** : un niveau `bin`/`emplacement` sous `StorageZone`
(ex. table `storage_locations` avec `storage_zone_id`, un code
d'emplacement, ses propres coordonnées/priorité), et `StockItem.
storage_zone_id` remplacé ou complété par un `storage_location_id` plus
précis.

**Point d'extension concret** : `ReimplantationRecommender::zonePrincipale()`
et `meilleureZone()` sont les DEUX seules méthodes qui raisonnent en
identifiants de zone — elles retournent déjà un objet unique (`StorageZone`)
dont l'appelant ne lit que `id`/`nom`/`type`/`priorite`. Le jour où un modèle
`StorageLocation` existe, ces deux méthodes peuvent être réécrites pour
retourner/comparer des emplacements précis SANS changer la signature
publique de `recommander()` ni le contrat de sortie
`ReimplantationRecommendation` (il suffit que `zoneActuelleNom`/
`zoneRecommandeeNom` deviennent des libellés d'emplacement plutôt que de
zone) — le reste de la classe (rotation ABC, flag FIFO, tri par impact) est
indépendant du grain géographique choisi.

## 2. Slotting dynamique (ré-optimisation continue vs. lot périodique actuel)

**Aujourd'hui** : `ReimplantationRecommender::recommander()` est un calcul
synchrone, à la demande (appelé depuis `Inertia::defer()` à chaque
chargement de `/zones-stockage`) — c'est un instantané, pas un processus
continu ; rien ne se déclenche automatiquement quand la situation change
(nouvelle vente, nouveau mouvement de stock, etc.).

**Extension envisagée** : recalculer les recommandations en arrière-plan à
chaque changement pertinent (nouvelle classification ABC, nouveau mouvement
de stock) plutôt qu'à chaque visite de page, et persister le résultat
(nouvelle table `reimplantation_recommendations`, upsert-latest — même
famille que `StockClassification`/`DlcRiskAssessment`) pour que la page
l'affiche instantanément au lieu de le recalculer à chaque requête.

**Point d'extension concret** : `App\Jobs\RecalculateStockClassification`
calcule déjà la classification ABC de tout le portefeuille à chaque
mouvement de stock (voir son hook dans `App\Observers\
StockMovementObserver`) — un futur `App\Jobs\RecalculateReimplantation`
suivrait exactement le même patron (dispatch depuis le même observer,
`ShouldBeUniqueUntilProcessing` pour absorber les rafales de mouvements,
appel à `ReimplantationRecommender::recommander()` puis upsert des lignes),
sans toucher au calculateur lui-même.

## 3. Optimisation du chemin de picking (séquencement des trajets dans une zone)

**Aujourd'hui** : aucune notion d'ordre/séquence de parcours n'existe nulle
part dans le code — une zone de picking est une entité plate, sans structure
interne de circulation (allées, sens de parcours, distances).

**Extension envisagée** : une fois le niveau emplacement du point 1 en
place, un service de séquencement (ex. plus proche voisin / TSP simplifié)
qui, pour une liste de produits à préparer (une commande), ordonne les
emplacements à visiter pour minimiser la distance parcourue dans la zone.

**Point d'extension concret** : rien de réutilisable n'existe encore pour
ce point précis — le point de départ le plus proche est
`ReimplantationRecommender`'s"zone principale" par produit
(`zonePrincipale()`), qui donnerait la localisation actuelle de chaque
produit d'une commande ; un futur `PickingPathOptimizer` consommerait cette
même information (étendue au niveau emplacement du point 1) en entrée, sans
dépendre du reste de cette classe.

---

# Extensions — Agent Transport, version standard

Ce qui suit prolonge le document ci-dessus (mêmes conventions : décrire
sans implémenter, en pointant le point d'extension déjà présent dans le
code) pour les trois extensions "au-delà de la version standard" du module
Transport (`App\Services\Transport\DeliveryPlanner`,
`App\Services\Transport\DeliveryLineTracker`).

## 4. Calcul d'ETA (heure d'arrivée estimée) par arrêt

**Aujourd'hui** : `DeliveryPlanner::ordonnerTournee()` produit un ORDRE de
passage (par plus-proche-voisin haversine, ou un tri de repli déterministe)
mais aucune heure — ni de départ, ni de durée de trajet, ni d'heure
d'arrivée par arrêt. Rien dans le schéma (`Delivery`, `DeliveryLine`) ne
porte de colonne d'horaire.

**Extension envisagée** : une heure de départ par tournée (nouvelle colonne
`Delivery.heure_depart` ou paramètre de planification) combinée à une
vitesse moyenne conventionnelle (ex. 30 km/h en zone urbaine) appliquée aux
distances déjà calculées par `ordonnerTournee()`, pour produire une ETA
cumulée arrêt par arrêt ; affinable plus tard avec un temps de service fixe
par arrêt (déchargement).

**Point d'extension concret** : `DeliveryPlanner::ordreNearestNeighbor()`
calcule déjà, à chaque étape, la distance haversine entre l'arrêt courant et
le suivant choisi (`distanceHaversine()`, méthode privée déjà isolée) — un
futur calcul d'ETA n'aurait qu'à accumuler ces distances déjà produites
(ou les recalculer sur l'ordre final retourné par `ordonnerTournee()`) sans
toucher à la logique de sélection du plus proche voisin elle-même. Pour
l'ordre de repli déterministe (pas de coordonnées), l'ETA ne serait qu'une
estimation grossière par nombre d'arrêts (aucune distance réelle disponible
dans ce cas) — une limite à documenter alors, pas à ce stade.

## 5. Suivi temps réel (application chauffeur / flux GPS)

**Aujourd'hui** : le suivi est entièrement déclaratif et manuel — un
chauffeur (ou un dispatcher) marque chaque `DeliveryLine` comme
livrée/non livrée/reportée après coup, via
`App\Services\Transport\DeliveryLineTracker::marquer()`. Aucune position
GPS, aucun flux temps réel, aucune notion de "en route vers cet arrêt
maintenant" n'existe nulle part (conforme à la contrainte de cette version :
zéro service de cartographie/géolocalisation payant).

**Extension envisagée** : une application chauffeur (mobile) qui remonte
une position GPS périodique, mise en correspondance avec la tournée en
cours pour détecter automatiquement l'arrivée à un arrêt (proximité avec
`Customer.latitude`/`longitude`) et proposer le passage à "livrée" en un
tap plutôt qu'en navigation complète dans l'écran de planification.

**Point d'extension concret** : `DeliveryLineTracker::marquer()` est déjà le
SEUL point d'écriture du statut d'une ligne (appelé aujourd'hui uniquement
depuis `DeliveryController::marquerLigne()`) — un futur endpoint mobile/API
interne appellerait exactement la même méthode avec la même règle métier
(`DeliveryLineStatus::motifRequis()`), sans dupliquer ni contourner la
validation existante. Le rapprochement GPS ↔ arrêt réutiliserait la même
formule `distanceHaversine()` déjà écrite dans `DeliveryPlanner` (à
extraire dans une classe partagée le jour venu plutôt que dupliquée).

## 6. Optimisation kilométrique réelle (réseau routier + vraies données de poids/volume)

**Aujourd'hui**, deux simplifications documentées coexistent :

- **Distance** : `DeliveryPlanner::ordonnerTournee()` utilise une distance
  à vol d'oiseau (haversine) quand des coordonnées existent, ou un tri
  alphabétique/zone à défaut — jamais une distance réelle de réseau routier
  (pas de service de routing, conformément à la contrainte "zéro dépendance
  payante" de cette version).
- **Capacité** : `DeliveryPlanner::calculerTauxRemplissage()` utilise la
  somme des `Sale.quantite` d'un arrêt comme seule proxy de charge, faute de
  toute donnée de poids/volume sur `Product`/`Sale`.

**Extension envisagée** : remplacer la distance à vol d'oiseau par un vrai
calcul d'itinéraire routier (via un service de routing, potentiellement
payant/à héberger) pour un ordre de tournée et un coût kilométrique
réellement optimisés ; et remplacer la proxy quantité par un vrai poids/
volume par produit (nouvelles colonnes `Product.poids_kg`/`Product.volume_m3`)
pour un calcul de capacité fidèle au chargement physique réel d'un véhicule.

**Points d'extension concrets** — délibérément isolés en méthodes séparées
pour que cette extension n'ait besoin de toucher qu'elles :

- `DeliveryPlanner::distanceHaversine()` (privée) est le SEUL endroit où une
  distance est calculée ; `ordonnerTournee()`/`ordreNearestNeighbor()` ne
  connaissent que "une distance entre deux arrêts", pas comment elle est
  obtenue — les remplacer par un appel à un service de routing externe ne
  change la signature d'aucune méthode publique de `DeliveryPlanner`.
- `DeliveryPlanner::calculerTauxRemplissage()` est le SEUL endroit où la
  proxy quantité est comparée à la capacité véhicule ; le jour où
  `Product`/`Sale` porteraient un poids/volume réel, seule la construction
  de `stop['quantite']` (aujourd'hui `array_sum` des `Sale.quantite`,
  calculée dans `DeliveryPlanner::agregerParClient()`/`poolACharger()`)
  changerait pour sommer un poids/volume à la place — `assignerVehicules()`
  et `calculerTauxRemplissage()` resteraient inchangés puisqu'ils ne
  raisonnent que sur un nombre, quelle que soit son unité.
