<?php

namespace App\Services\Achats\Results;

/**
 * @phpstan-type PointMensuel array{mois: string, prixMoyenDh: float}
 */
final readonly class PrixEvolutionResult
{
    /**
     * @param  list<array{mois: string, prixMoyenDh: float}>  $evolutionMensuelle
     */
    public function __construct(
        public bool $disponible,
        public ?string $raisonIndisponible,
        public array $evolutionMensuelle,
        public ?float $variationRecentePourcentage,
        public bool $hausseDurable,
    ) {}

    public static function nonDisponible(string $raison): self
    {
        return new self(
            disponible: false,
            raisonIndisponible: $raison,
            evolutionMensuelle: [],
            variationRecentePourcentage: null,
            hausseDurable: false,
        );
    }
}
