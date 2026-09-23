<?php

namespace App\Services\Roi\Results;

/**
 * @phpstan-type MoisEvolution array{mois: string, total: float}
 * @phpstan-type KpiAchats array{delai_annonce_moyen_jours: ?float, delai_constate_moyen_jours: ?float, taux_commandes_urgentes_pourcentage: ?float, evolution_prix_achat_disponible: bool, evolution_prix_achat_raison: ?string, evolution_prix_achat_pourcentage: ?float}
 * @phpstan-type KpiTransport array{nombre_livraisons: int, taux_remplissage_moyen_pourcentage: ?float, cout_par_livraison_dh: ?float, cout_total_dh: ?float}
 * @phpstan-type KpiEntrepot array{disponible: bool, raison: ?string, temps_moyen_par_ligne_secondes: ?float, temps_moyen_par_commande_secondes: ?float, nombre_sessions: int}
 */
final readonly class RoiSummaryResult
{
    /**
     * @param  array<string, float>  $gainsDuMoisParType
     * @param  list<array{mois: string, total: float}>  $evolutionMensuelle
     * @param  list<RoiGainDetailResult>  $gainsDetailles
     * @param  array{delai_annonce_moyen_jours: ?float, delai_constate_moyen_jours: ?float, taux_commandes_urgentes_pourcentage: ?float, evolution_prix_achat_disponible: bool, evolution_prix_achat_raison: ?string, evolution_prix_achat_pourcentage: ?float}  $kpiAchats
     * @param  array{nombre_livraisons: int, taux_remplissage_moyen_pourcentage: ?float, cout_par_livraison_dh: ?float, cout_total_dh: ?float}  $kpiTransport
     * @param  array{disponible: bool, raison: ?string, temps_moyen_par_ligne_secondes: ?float, temps_moyen_par_commande_secondes: ?float, nombre_sessions: int}  $kpiEntrepot
     */
    public function __construct(
        public bool $enCoursDeMesure,
        public array $gainsDuMoisParType,
        public float $gainsDuMoisTotal,
        public float $gainsCumulesTotal,
        public ?float $roiMensuel,
        public ?float $roiCumule,
        public ?string $phraseNarrative,
        public array $evolutionMensuelle,
        public array $gainsDetailles,
        public array $kpiAchats,
        public array $kpiTransport,
        public array $kpiEntrepot,
    ) {}
}
