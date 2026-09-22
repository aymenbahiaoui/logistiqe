<?php

namespace App\Services\Achats\Results;

/**
 * @phpstan-type ProduitSuggere array{id: int, reference: string, designation: string}
 */
final readonly class MinimumCommandeResult
{
    /**
     * @param  list<array{id: int, reference: string, designation: string}>  $produitsSuggeres
     */
    public function __construct(
        public bool $seuilAtteint,
        public ?float $montantManquantDh,
        public ?float $quantiteManquante,
        public array $produitsSuggeres = [],
    ) {}

    public static function aucunSeuilConfigure(): self
    {
        return new self(seuilAtteint: true, montantManquantDh: null, quantiteManquante: null);
    }
}
