<?php

namespace App\Services\Transport;

use App\Enums\DeliveryLineStatus;
use App\Models\DeliveryLine;
use App\Services\Transport\Exceptions\MotifRequisException;

/**
 * Simple per-stop tracking: marks a `DeliveryLine` as livrée / non livrée /
 * reportée. Business rule (see App\Enums\DeliveryLineStatus::motifRequis()):
 * a `motif` is mandatory for non_livree/reportee and is cleared for the
 * other two states (never keeps a stale reason around after a stop is later
 * corrected back to "livrée", for instance).
 */
class DeliveryLineTracker
{
    /**
     * @throws MotifRequisException when $statut requires a motif and none
     *                               (or a blank one) was supplied.
     */
    public function marquer(DeliveryLine $ligne, DeliveryLineStatus $statut, ?string $motif): void
    {
        if ($statut->motifRequis() && trim((string) $motif) === '') {
            throw new MotifRequisException(
                'Un motif est obligatoire pour marquer cette ligne « '.$this->libelle($statut).' ».'
            );
        }

        $ligne->update([
            'statut' => $statut,
            'motif' => $statut->motifRequis() ? trim((string) $motif) : null,
        ]);
    }

    private function libelle(DeliveryLineStatus $statut): string
    {
        return match ($statut) {
            DeliveryLineStatus::NonLivree => 'non livrée',
            DeliveryLineStatus::Reportee => 'reportée',
            DeliveryLineStatus::Livree => 'livrée',
            DeliveryLineStatus::EnAttente => 'en attente',
        };
    }
}
