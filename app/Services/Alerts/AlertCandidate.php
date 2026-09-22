<?php

namespace App\Services\Alerts;

use App\Enums\AlertLevel;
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
    ) {}
}
