<?php

namespace Tests\Unit\Services\Executive;

use App\Services\Executive\NarrativeComposer;
use App\Services\Executive\Results\ComparaisonPeriodeResult;
use App\Services\Executive\Results\PertesDlcEviteesResult;
use App\Services\Executive\Results\TopAlerteResult;
use PHPUnit\Framework\TestCase;

class NarrativeComposerTest extends TestCase
{
    public function test_produces_the_honest_positive_fallback_when_nothing_is_notable(): void
    {
        $composer = new NarrativeComposer;

        $texte = $composer->composer(null, null, 0.0, null);

        $this->assertStringContainsString('Aucune anomalie majeure', $texte);
        $this->assertStringContainsString('stables', $texte);
    }

    public function test_composes_every_available_fact_in_the_target_register(): void
    {
        $composer = new NarrativeComposer;

        $alerte = new TopAlerteResult(
            id: 1,
            type: 'stock_risque_rupture',
            titre: 'Risque de rupture — Produit X',
            explication: 'Le stock est bas.',
            actionRecommandee: 'Accélérer les ventes avant de renouveler la commande.',
            echeance: null,
            impactFinancierEstime: 5000.0,
        );

        $texte = $composer->composer(
            'Les ventes de la gamme A diminuent depuis six semaines.',
            150.0, // 150 jours de couverture -> 5 mois
            18.0,
            $alerte,
        );

        $this->assertStringContainsString('Les ventes de la gamme A diminuent depuis six semaines.', $texte);
        $this->assertStringContainsString('Le stock représente encore 5 mois de ventes.', $texte);
        $this->assertStringContainsString('18 % des produits actifs approchent de leur seuil DLC.', $texte);
        $this->assertStringContainsString('Action recommandée : accélérer les ventes avant de renouveler la commande.', $texte);
    }

    public function test_dlc_percentage_below_half_a_point_is_omitted_as_rounding_noise(): void
    {
        $composer = new NarrativeComposer;

        $texte = $composer->composer(null, null, 0.2, null);

        $this->assertStringNotContainsString('seuil DLC', $texte);
    }

    /**
     * The real "pertes DLC évitées" figure (see
     * App\Services\Executive\Results\PertesDlcEviteesResult), when
     * meaningfully positive, is folded into the narrative — closing the
     * Prompt 9 gap where this metric had no sentence at all because it was
     * always hardcoded to 0.0.
     */
    public function test_includes_pertes_dlc_evitees_when_meaningfully_positive(): void
    {
        $composer = new NarrativeComposer;

        $pertes = new PertesDlcEviteesResult(
            montant: 3800.0,
            nombreAlertesResolues: 2,
            comparaison: ComparaisonPeriodeResult::comparer(3800.0, null),
        );

        $texte = $composer->composer(null, null, 0.0, null, $pertes);

        $this->assertStringContainsString('3 800 DH de pertes', $texte);
    }

    public function test_omits_pertes_dlc_evitees_sentence_when_montant_is_negligible(): void
    {
        $composer = new NarrativeComposer;

        $pertes = new PertesDlcEviteesResult(
            montant: 0.0,
            nombreAlertesResolues: 0,
            comparaison: ComparaisonPeriodeResult::comparer(0.0, null),
        );

        $texte = $composer->composer(null, null, 0.0, null, $pertes);

        $this->assertStringNotContainsString('pertes', $texte);
    }
}
