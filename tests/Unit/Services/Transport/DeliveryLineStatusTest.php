<?php

namespace Tests\Unit\Services\Transport;

use App\Enums\DeliveryLineStatus;
use PHPUnit\Framework\TestCase;

/**
 * Règle métier pure (App\Enums\DeliveryLineStatus::motifRequis(), consommée
 * par App\Services\Transport\DeliveryLineTracker) : un motif est obligatoire
 * uniquement pour « non livrée » et « reportée ».
 */
class DeliveryLineStatusTest extends TestCase
{
    public function test_motif_is_required_for_non_livree_and_reportee(): void
    {
        $this->assertTrue(DeliveryLineStatus::NonLivree->motifRequis());
        $this->assertTrue(DeliveryLineStatus::Reportee->motifRequis());
    }

    public function test_motif_is_not_required_for_en_attente_or_livree(): void
    {
        $this->assertFalse(DeliveryLineStatus::EnAttente->motifRequis());
        $this->assertFalse(DeliveryLineStatus::Livree->motifRequis());
    }
}
