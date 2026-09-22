<?php

namespace App\Services\Entrepot\Results;

/**
 * Warehouse "KPI entrepôt" summary produced by
 * App\Services\Entrepot\PickingStatsService, over completed `PickingSession`
 * rows only (`fin` not null) within its rolling window.
 *
 * `parPreparateur`/`parZone` are each a list of
 * {nom, nombreSessions, tempsMoyenParLigneSecondes} — never an anonymous
 * array shape scattered across the codebase, per CLAUDE.md.
 *
 * `zoneLaPlusLenteNom`/`zoneLaPlusLenteTempsParLigneSecondes` are the
 * "signal de réimplantation" this service feeds to Agent Entrepôt: the
 * slowest picking zone by average time-per-line, only surfaced once it has
 * at least SEUIL_SESSIONS_SIGNIFICATIVES sessions (see the service) so a
 * single unusual run doesn't flag a zone on a statistically meaningless
 * sample.
 */
final readonly class PickingStatsResult
{
    /**
     * @param  array<int, array{nom: string, nombreSessions: int, tempsMoyenParLigneSecondes: ?float}>  $parPreparateur
     * @param  array<int, array{nom: string, nombreSessions: int, tempsMoyenParLigneSecondes: ?float}>  $parZone
     */
    public function __construct(
        public int $nombreSessions,
        public ?float $tempsMoyenParLigneSecondes,
        public ?float $tempsMoyenParUniteSecondes,
        public ?float $tempsMoyenParCommandeSecondes,
        public array $parPreparateur,
        public array $parZone,
        public ?string $zoneLaPlusLenteNom,
        public ?float $zoneLaPlusLenteTempsParLigneSecondes,
    ) {}
}
