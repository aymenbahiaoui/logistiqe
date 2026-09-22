<?php

namespace App\Services\Logistics\Results;

use App\Services\Logistics\Confidence;

/**
 * ecartMoyenJours: average (dateReceptionReelle - datePromise) in days over
 * received orders — can be negative (generally early). Null when there is
 * no received-order history yet.
 *
 * tauxRetard: share (0-1) of received orders that arrived later than
 * promised. Null when there is no received-order history yet.
 *
 * score: 0-100 reliability score. Never null in the current implementation
 * (a neutral 50.0 default is used instead of null when there's no history),
 * kept nullable for forward flexibility.
 */
final readonly class SupplierReliabilityResult
{
    public function __construct(
        public ?float $ecartMoyenJours,
        public ?float $tauxRetard,
        public int $nombreIncidents,
        public ?float $score,
        public Confidence $confidence,
        public string $explication,
    ) {}
}
