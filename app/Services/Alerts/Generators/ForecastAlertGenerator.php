<?php

namespace App\Services\Alerts\Generators;

use App\Enums\AlertLevel;
use App\Models\Company;
use App\Models\Product;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertGenerator;
use App\Services\Forecasting\Results\StockoutRiskResult;
use App\Services\Forecasting\Results\UnderperformanceResult;

/**
 * Agent Prévision's AlertGenerator. Replaces the old
 * App\Services\Forecasting\AlertDispatcher: candidate-building (turning an
 * already-computed StockoutRiskResult / UnderperformanceResult into the
 * 3-question AlertCandidate shape) lives here now; App\Services\Alerts\
 * AlertEngine owns all the dedup/history/resolution logic that
 * AlertDispatcher used to hand-roll itself.
 *
 * The actual forecasting math (velocity, coverage, reorder point,
 * stockout-risk composition, underperformance detection) is NOT
 * recomputed here — it stays exactly where it already lived
 * (App\Console\Commands\RunForecastCommand, composing
 * App\Services\Forecasting / App\Services\Logistics). RunForecastCommand
 * hands this generator the already-computed results for the whole company
 * run via the constructor, and genererAlertes() is a pure mapping step.
 *
 * $perimetre is always null for this generator in practice: forecast:run
 * always processes a company's full active product/gamme/marque set
 * (a nightly, full-scope run) — see the class docblock on
 * App\Services\Alerts\AlertGenerator for what that implies for automatic
 * resolution.
 */
final class ForecastAlertGenerator implements AlertGenerator
{
    /**
     * @param  list<array{product: Product, stockDisponible: float, risque: StockoutRiskResult}>  $risquesRupture
     * @param  list<array{product: ?Product, titre: string, resultat: UnderperformanceResult}>  $sousPerformances
     */
    public function __construct(
        private readonly array $risquesRupture,
        private readonly array $sousPerformances,
    ) {}

    public function nomAgent(): string
    {
        return 'agent_prevision';
    }

    public function genererAlertes(Company $company, ?array $perimetre = null): array
    {
        $candidats = [];

        foreach ($this->risquesRupture as $item) {
            if (! $item['risque']->risqueDetecte) {
                continue;
            }

            $candidats[] = $this->candidatRisqueRupture($item['product'], $item['stockDisponible'], $item['risque']);
        }

        foreach ($this->sousPerformances as $item) {
            if (! $item['resultat']->enDeclin) {
                continue;
            }

            $candidats[] = $this->candidatSousPerformance($item['product'], $item['titre'], $item['resultat']);
        }

        return $candidats;
    }

    private function candidatRisqueRupture(Product $product, float $stockDisponible, StockoutRiskResult $risque): AlertCandidate
    {
        // Same 30-day cutoff already used by the previous AlertDispatcher:
        // an imminent stockout (<=30 days) is action-requise, a further-out
        // one (within the 90-day monitoring horizon) is vigilance-only.
        $niveau = $risque->joursAvantRupture !== null && $risque->joursAvantRupture <= 30
            ? AlertLevel::ActionRequise
            : AlertLevel::Vigilance;

        return new AlertCandidate(
            type: 'risque_rupture',
            niveau: $niveau,
            alertableType: Product::class,
            alertableId: $product->id,
            titre: sprintf('Risque de rupture — %s', $product->designation),
            explication: $risque->explication,
            actionRecommandee: $risque->quantiteRecommandee !== null
                ? sprintf('Commander %s unités.', number_format($risque->quantiteRecommandee, 0, ',', ' '))
                : 'Passer une commande de réapprovisionnement dès que possible.',
            echeance: $risque->dateRuptureEstimee,
            donnees: [
                'stockDisponible' => $stockDisponible,
                'joursAvantRupture' => $risque->joursAvantRupture,
                'quantiteRecommandee' => $risque->quantiteRecommandee,
            ],
            // No montantEnJeuDh/confiance — same reasoning as
            // StockAlertGenerator/DlcAlertGenerator: a single product's
            // stakes aren't comparable to total company CA, and this alert
            // is already gated by genuine business logic (stock at/below
            // the reorder point), not the "many small aggregates" noise
            // the materiality gate targets.
        );
    }

    private function candidatSousPerformance(?Product $product, string $titre, UnderperformanceResult $resultat): AlertCandidate
    {
        return new AlertCandidate(
            type: 'sous_performance',
            niveau: AlertLevel::Vigilance,
            alertableType: $product !== null ? Product::class : null,
            alertableId: $product?->id,
            titre: $titre,
            explication: $resultat->explication,
            actionRecommandee: 'Analyser les causes de la baisse (concurrence, rupture, saisonnalité) et ajuster '.
                'les commandes en conséquence.',
            echeance: null,
            donnees: [
                'dureeSemaines' => $resultat->dureeSemaines,
                'baisseObserveePourcentage' => round($resultat->baisseObserveePourcentage, 1),
            ],
            // No confiance signal alone here: with no materiality signal to
            // balance it, a lone confidence gate would risk suppressing a
            // genuine decline on a new/thin-history product exactly when
            // confidence is naturally still low — the same failure mode
            // already fixed for the other per-product generators above.
        );
    }
}
