<?php

namespace App\Services\Alerts;

use App\Enums\AlertLevel;
use App\Services\Logistics\Confidence;
use DateTimeInterface;

/**
 * One situation an AlertGenerator wants surfaced, described strictly along
 * the feature's 3-question contract:
 *
 *  - $titre        — "Quel est le problème ?" A short, plain, factual
 *                     statement (never vague).
 *  - $explication   — "Pourquoi est-ce important ?" The business impact/
 *                     consequence — must not merely restate $titre's fact.
 *  - $actionRecommandee — "Quelle action est recommandée ?" Concrete and
 *                     specific (a quantity, a deadline, a named next step).
 *
 * $alertableType/$alertableId are null for gamme/marque-level situations
 * with no single model instance to point at.
 *
 * $echeance is a real nullable date, never pre-formatted text — see
 * App\Services\Forecasting\Support\FrenchDateFormatter::echeanceRelative()
 * for how callers render it ("cette semaine" / "avant le {date}").
 *
 * $donnees is a snapshot of the key numeric/contextual values driving this
 * candidate (e.g. ['stockActuel' => ..., 'joursAvantRupture' => ...]), used
 * by AlertEngine to detect a meaningful "évolution" between two detections
 * for the alert_history log — never just a bare timestamp.
 *
 * $montantEnJeuDh / $nombreClientsConcernes / $confiance (Phase 2 §6) are the
 * UNIFORM materiality signals App\Services\Alerts\AlertEngine's central gate
 * reads — every generator populates whichever of these it genuinely has in
 * scope (never invented): a per-lot/per-supplier fact with no CA or client
 * concept simply leaves them null, which the gate treats as "not gateable on
 * that axis", never as "insignificant". See AlertEngine::estMateriel().
 */
final readonly class AlertCandidate
{
    /**
     * @param  array<string, mixed>|null  $donnees
     */
    public function __construct(
        public string $type,
        public AlertLevel $niveau,
        public ?string $alertableType,
        public ?int $alertableId,
        public string $titre,
        public string $explication,
        public ?string $actionRecommandee,
        public ?DateTimeInterface $echeance,
        public ?array $donnees = null,
        public ?float $montantEnJeuDh = null,
        public ?int $nombreClientsConcernes = null,
        public ?Confidence $confiance = null,
    ) {}
}
