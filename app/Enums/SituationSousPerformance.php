<?php

namespace App\Enums;

/**
 * The four named situations App\Services\Commercial\SousPerformanceAnalyzer
 * distinguishes, per the business plan §5 spec exactly — plus `Aucune`
 * (structurally necessary: "no signal fired", not one of the four named
 * problem situations, but a real outcome `analyser()` can return).
 *
 * `Combinaison` fires whenever 2 or more of the three underlying signals
 * (retard objectif, baisse historique, décrochage prévision) are true at
 * once — the spec names it as "la combinaison des trois", but a company
 * without an objectif configured for a scope can only ever trigger the
 * other two signals, so 2-out-of-3 is treated the same way: multiple
 * corroborating signals is the more severe case regardless of exactly which
 * two or three fired.
 */
enum SituationSousPerformance: string
{
    case Aucune = 'aucune';
    case RetardObjectif = 'retard_objectif';
    case BaisseHistorique = 'baisse_historique';
    case DecrochagePrevision = 'decrochage_prevision';
    case Combinaison = 'combinaison';

    public function label(): string
    {
        return match ($this) {
            self::Aucune => 'Aucun problème détecté',
            self::RetardObjectif => "Retard sur l'objectif",
            self::BaisseHistorique => "Baisse durable par rapport à l'historique",
            self::DecrochagePrevision => 'Décrochage par rapport à la prévision',
            self::Combinaison => 'Combinaison de plusieurs signaux',
        };
    }

    public function gravite(): AlertLevel
    {
        return match ($this) {
            self::Aucune => AlertLevel::Normal,
            self::RetardObjectif, self::BaisseHistorique, self::DecrochagePrevision => AlertLevel::Vigilance,
            self::Combinaison => AlertLevel::ActionRequise,
        };
    }
}
