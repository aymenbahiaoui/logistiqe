<?php

namespace App\Services\Achats\Results;

final readonly class ComparaisonFournisseurResult
{
    public function __construct(
        public int $fournisseurId,
        public string $fournisseurNom,
        public float $prixMoyenRecentDh,
        public int $nombreCommandes,
        public ?string $dernierPrixLe,
    ) {}
}
