<?php

namespace App\Services\Roi\Support;

use App\Models\PurchaseOrder;
use Carbon\CarbonImmutable;

/**
 * Définition partagée de "commande urgente" entre App\Services\Roi\
 * EconomieAchatCalculator (§2e) et le KPI achats "taux de commandes
 * urgentes" (§4) — pour ne jamais la définir deux fois différemment.
 *
 * Le socle ne conserve aucun historique du niveau de stock (voir
 * docs/methodologie-roi.md), donc la définition littérale du prompt
 * ("commande passée avec moins de X jours avant rupture") n'est pas
 * calculable, y compris pour les commandes importées avant l'activation.
 * Proxy honnête et calculable pour toute commande, ancienne ou récente :
 * le délai RÉELLEMENT DEMANDÉ au fournisseur (date_promise - date_commande)
 * anormalement court, sous le seuil configuré — un signe direct de
 * précipitation, indépendant de toute reconstitution de stock.
 */
final class CommandeUrgenteClassifier
{
    public function estUrgente(PurchaseOrder $commande, int $seuilJours): bool
    {
        if ($commande->date_promise === null) {
            return false;
        }

        $delaiDemandeJours = CarbonImmutable::parse($commande->date_commande)
            ->diffInDays(CarbonImmutable::parse($commande->date_promise));

        return $delaiDemandeJours < $seuilJours;
    }
}
