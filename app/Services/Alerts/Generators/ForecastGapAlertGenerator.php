<?php

namespace App\Services\Alerts\Generators;

use App\Enums\AlertLevel;
use App\Models\Company;
use App\Models\ForecastSnapshot;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertGenerator;

/**
 * Agent Prévision's second AlertGenerator (alongside ForecastAlertGenerator):
 * turns an evaluated App\Models\ForecastSnapshot whose |ecart_pourcentage|
 * clears the company's seuil_ecart_prevision_pourcentage into a
 * `ecart_prevision` alert.
 *
 * ## Why this ALWAYS requires a perimeter (never a full-company sweep)
 *
 * `forecast_snapshots.ecart_pourcentage`, once written by
 * App\Console\Commands\EvaluateForecastGapsCommand, is frozen forever — same
 * "append-only historical fact, not a current state" shape as
 * App\Models\FifoViolation (see EntrepotAlertGenerator's docblock, which
 * this class mirrors exactly). A full-company, no-perimeter run would
 * therefore either re-emit a candidate for EVERY evaluated snapshot that
 * ever cleared the threshold (keeping ancient alerts perpetually open) or,
 * if only this run's freshly-evaluated batch were passed with $perimetre =
 * null, would let AlertEngine::resoudreDisparues() auto-close every
 * OLDER ecart_prevision alert on the very next run simply because it wasn't
 * in this run's small batch. EvaluateForecastGapsCommand always calls
 * AlertEngine::executer() with $perimetre = exactly the snapshot ids it just
 * evaluated this run, so each run's auto-resolution scan is restricted to
 * that same narrow set — a past alert is closed only by an explicit user
 * action, never automatically by an unrelated later run.
 */
final class ForecastGapAlertGenerator implements AlertGenerator
{
    public function __construct(
        private readonly int $seuilPourcentage,
    ) {}

    public function nomAgent(): string
    {
        return 'agent_prevision';
    }

    /**
     * @param  array<int, int>|null  $perimetre  ForecastSnapshot ids just evaluated this run.
     */
    public function genererAlertes(Company $company, ?array $perimetre = null): array
    {
        $query = ForecastSnapshot::where('company_id', $company->id)
            ->whereNotNull('ecart_pourcentage')
            ->with('product');

        if ($perimetre !== null) {
            $query->whereIn('id', $perimetre);
        }

        return $query->get()
            ->filter(fn (ForecastSnapshot $s): bool => abs((float) $s->ecart_pourcentage) >= $this->seuilPourcentage)
            ->map(fn (ForecastSnapshot $s): AlertCandidate => $this->candidat($s))
            ->values()
            ->all();
    }

    private function candidat(ForecastSnapshot $snapshot): AlertCandidate
    {
        $ecart = (float) $snapshot->ecart_pourcentage;

        $niveau = abs($ecart) >= $this->seuilPourcentage * 2
            ? AlertLevel::ActionRequise
            : AlertLevel::Vigilance;

        $sens = $ecart > 0 ? 'supérieures' : 'inférieures';
        $produit = $snapshot->product?->designation ?? "produit #{$snapshot->product_id}";

        $titre = sprintf('Écart de prévision — %s', $produit);
        $explication = sprintf(
            'Sur la période du %s au %s, les ventes réalisées (%s unités) ont été %s de %.1f%% à la '.
                'prévision (%s unités) pour ce produit.',
            $snapshot->periode_debut->format('d/m/Y'),
            $snapshot->periode_fin->format('d/m/Y'),
            number_format((float) $snapshot->quantite_reelle, 2, ',', ' '),
            $sens,
            abs($ecart),
            number_format((float) $snapshot->quantite_prevue, 2, ',', ' '),
        );

        $actionRecommandee = $ecart > 0
            ? 'Vérifier le risque de rupture et envisager d\'anticiper la prochaine commande.'
            : 'Revoir la prochaine commande à la baisse pour éviter un surstock.';

        return new AlertCandidate(
            type: 'ecart_prevision',
            niveau: $niveau,
            alertableType: ForecastSnapshot::class,
            alertableId: $snapshot->id,
            titre: $titre,
            explication: $explication,
            actionRecommandee: $actionRecommandee,
            echeance: null,
            donnees: [
                'productId' => $snapshot->product_id,
                'periodeDebut' => $snapshot->periode_debut->toDateString(),
                'periodeFin' => $snapshot->periode_fin->toDateString(),
                'ecartPourcentage' => round($ecart, 1),
            ],
        );
    }
}
