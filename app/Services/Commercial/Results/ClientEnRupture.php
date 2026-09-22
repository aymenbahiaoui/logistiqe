<?php

namespace App\Services\Commercial\Results;

use DateTimeImmutable;

/**
 * One customer who used to buy a given scope (produit/gamme/marque)
 * regularly and has stopped — see App\Services\Commercial\CustomerChurnDetector.
 */
final readonly class ClientEnRupture
{
    public function __construct(
        public int $customerId,
        public string $customerNom,
        public DateTimeImmutable $dateDernierAchat,
        public int $joursDepuisDernierAchat,
        public float $frequenceHabituelleJours,
        public float $volumePerduEstimeDh,
    ) {}
}
