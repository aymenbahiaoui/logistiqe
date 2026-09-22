<?php

namespace App\Services\Alerts\Generators;

use App\Enums\ActionCommerciale;
use App\Models\Company;
use App\Models\Product;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertGenerator;
use App\Services\Commercial\Results\RecommandationCommercialeResult;
use App\Services\Commercial\Results\SousPerformanceResult;
use App\Support\Money;

/**
 * `sous_performance_commerciale` — business plan §5's three-reference
 * detection + recommended action, as an alert. Distinct from the older,
 * simpler `sous_performance` type (App\Services\Alerts\Generators\
 * ForecastAlertGenerator, historique-only): both can coexist for the same
 * scope, `App\Services\Executive\ExecutiveSummaryService` prefers this
 * richer one for its narrative when both are open.
 *
 * Unlike App\Services\Alerts\Generators\ForecastGapAlertGenerator (Prompt
 * 19, an append-only historical fact never auto-resolved), a sous-
 * performance verdict IS a current, recomputable state — exactly like
 * StockAlertGenerator/ForecastAlertGenerator — so this generator is always
 * called with a FULL company sweep ($perimetre = null): a scope that
 * recovers must have its alert auto-resolved by AlertEngine, not linger.
 *
 * $situations is pre-built by App\Console\Commands\
 * AnalyzeSalesUnderperformanceCommand: every scope it evaluated this run,
 * already paired with its SousPerformanceAnalyzer + CommercialActionRecommender
 * output. Situations at SituationSousPerformance::Aucune are excluded by the
 * caller before reaching here (never produce a candidate) — see the
 * command's own filtering.
 */
final class SalesUnderperformanceAlertGenerator implements AlertGenerator
{
    /**
     * @param  list<array{libelle: string, product: ?Product, situation: SousPerformanceResult, recommandation: RecommandationCommercialeResult}>  $situations
     */
    public function __construct(
        private readonly array $situations,
    ) {}

    public function nomAgent(): string
    {
        return 'agent_prevision';
    }

    public function genererAlertes(Company $company, ?array $perimetre = null): array
    {
        return array_map(fn (array $item): AlertCandidate => $this->candidat($item), $this->situations);
    }

    /**
     * @param  array{libelle: string, product: ?Product, situation: SousPerformanceResult, recommandation: RecommandationCommercialeResult}  $item
     */
    private function candidat(array $item): AlertCandidate
    {
        $situation = $item['situation'];
        $recommandation = $item['recommandation'];
        $product = $item['product'];

        return new AlertCandidate(
            type: 'sous_performance_commerciale',
            niveau: $situation->situation->gravite(),
            alertableType: $product !== null ? Product::class : null,
            alertableId: $product?->id,
            titre: sprintf('Sous-performance commerciale — %s', $item['libelle']),
            explication: $this->explicationComplete($situation, $recommandation),
            actionRecommandee: $this->actionRecommandeeTexte($recommandation),
            echeance: $recommandation->echeance,
            donnees: [
                'situation' => $situation->situation->value,
                'tauxAtteinteObjectifPourcentage' => $situation->tauxAtteinteObjectifPourcentage,
                'ecartObjectifMontantDh' => $situation->ecartObjectifMontantDh,
                'ecartVsPrevisionPourcentage' => $situation->ecartVsPrevisionPourcentage,
                'actionRecommandee' => $recommandation->action->value,
                'remiseProposeePourcentage' => $recommandation->remiseProposeePourcentage,
                'impactEstimeDh' => $recommandation->impactEstimeDh,
                'nombreClientsARelancer' => count($recommandation->clientsARelancer),
            ],
            montantEnJeuDh: $recommandation->impactEstimeDh,
            nombreClientsConcernes: $recommandation->clientsARelancer !== [] ? count($recommandation->clientsARelancer) : null,
            confiance: $situation->confiance,
        );
    }

    private function explicationComplete(SousPerformanceResult $situation, RecommandationCommercialeResult $recommandation): string
    {
        $phrases = [$situation->explication];

        if ($recommandation->action === ActionCommerciale::RelanceClients && $recommandation->clientsARelancer !== []) {
            $plusAncien = $recommandation->clientsARelancer[0];
            foreach ($recommandation->clientsARelancer as $client) {
                if ($client->joursDepuisDernierAchat > $plusAncien->joursDepuisDernierAchat) {
                    $plusAncien = $client;
                }
            }

            $phrases[] = sprintf(
                '%d clients réguliers n\'ont pas commandé depuis %d jours.',
                count($recommandation->clientsARelancer),
                $plusAncien->joursDepuisDernierAchat,
            );
        }

        return implode(' ', $phrases);
    }

    private function actionRecommandeeTexte(RecommandationCommercialeResult $recommandation): string
    {
        $texte = match ($recommandation->action) {
            ActionCommerciale::ReductionTarifaire => sprintf('Réduction tarifaire de %.0f%%.', $recommandation->remiseProposeePourcentage ?? 0.0),
            ActionCommerciale::LotPromotionnel => 'Regrouper en lot promotionnel avec les autres références de la gamme.',
            ActionCommerciale::AnimationCommerciale => 'Organiser une animation commerciale ciblée.',
            ActionCommerciale::RelanceClients => sprintf('Relancer ces %d client(s) avant le %s.', count($recommandation->clientsARelancer), $recommandation->echeance?->format('d/m')),
            ActionCommerciale::Liquidation => sprintf('Liquider le stock restant (valeur estimée %s).', Money::dh($recommandation->impactEstimeDh)),
        };

        return $recommandation->contrainteAppliquee !== null
            ? $texte.' '.$recommandation->contrainteAppliquee
            : $texte;
    }
}
