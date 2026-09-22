<?php

namespace App\Services\Alerts\Generators;

use App\Enums\AlertLevel;
use App\Enums\StockClassificationStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\StockClassification;
use App\Services\Alerts\AlertCandidate;
use App\Services\Alerts\AlertGenerator;

/**
 * Agent Stock's AlertGenerator — the missing integration: until now Agent
 * Stock only ever wrote to its own `stock_classifications` table (see
 * App\Jobs\RecalculateStockClassification), never to the shared `alerts`
 * table Agent Prévision already uses. This turns every NON-StockNormal
 * current classification into an AlertCandidate, reusing the
 * classification's own already-French `raison` / `action_recommandee` /
 * `echeance` (never re-derived here) — App\Services\Inventory\StockClassifier
 * itself is not touched beyond tightening a few `raison` sentences to make
 * the "pourquoi c'est important" business-impact clause explicit.
 *
 * ## Niveau mapping
 *
 * DlcProche / RisqueRupture -> ActionRequise (both are time-critical, hard
 * deadlines with a costly consequence if ignored — same precedence logic
 * StockClassifier itself already documents for why these two outrank the
 * others). StockFaible / Surstock / RotationFaible -> Vigilance (early
 * warnings / cash-efficiency signals, no hard deadline).
 *
 * ## Alert `type` naming
 *
 * Every status value is used as the alert `type` EXCEPT RisqueRupture,
 * which is renamed to 'stock_risque_rupture': Agent Prévision already emits
 * its own alerts of type 'risque_rupture' (agent_emetteur =
 * 'agent_prevision') for the same kind of situation from a demand-forecast
 * angle. Both can legitimately coexist for the same product (two different
 * agents, two different signals) — AlertEngine's matching key already keeps
 * them as separate rows via agent_emetteur, but reusing the exact same
 * `type` string would make it easy for any type-only query (e.g.
 * App\Http\Controllers\ForecastController's stockout-risk list) to
 * accidentally conflate the two, so a distinct type string is used instead.
 *
 * ## SURGICAL CHANGE — `DlcProche` no longer produces an `agent_stock` alert
 *
 * A new, dedicated module (App\Services\Dlc\DlcRiskAnalyzer, persisted via
 * App\Jobs\RecalculateDlcRisk, alerted via
 * App\Services\Alerts\Generators\DlcAlertGenerator, agent_emetteur =
 * 'agent_dlc') now provides a far more detailed, quantified, per-LOT
 * analysis (real sales velocity vs. real days remaining vs. real value at
 * risk) of the EXACT SAME underlying situation `StockClassificationStatus::
 * DlcProche` coarsely flags at the product level. Emitting an alert from
 * BOTH agents for the same situation would be duplicate, conflicting noise
 * about the same lot (two different "DLC problem" alerts, two different
 * severities/action texts, for the same expiring stock). DlcAlertGenerator
 * now owns DLC alerting entirely; this generator explicitly excludes
 * DlcProche from the statuses it turns into alerts (see the `whereNotIn`
 * below) while continuing to alert normally for every OTHER non-normal
 * status. `App\Services\Inventory\StockClassifier`'s own classification
 * math and the `DlcProche` status itself are UNCHANGED — the /stock page
 * still shows it exactly as before; only this generator's alert-emission
 * behavior for that one status was touched.
 */
final class StockAlertGenerator implements AlertGenerator
{
    public function nomAgent(): string
    {
        return 'agent_stock';
    }

    /**
     * @param  array<int, int>|null  $perimetre
     */
    public function genererAlertes(Company $company, ?array $perimetre = null): array
    {
        $query = StockClassification::where('company_id', $company->id)
            ->where('statut', '!=', StockClassificationStatus::StockNormal->value)
            // DlcProche is deliberately excluded here — see the SURGICAL
            // CHANGE note in this class's docblock: DlcAlertGenerator
            // (agent_dlc) now owns DLC alerting entirely, to avoid duplicate
            // alerts about the same lot.
            ->where('statut', '!=', StockClassificationStatus::DlcProche->value)
            ->with('product');

        if ($perimetre !== null) {
            $query->whereIn('product_id', $perimetre);
        }

        return $query->get()
            ->filter(fn (StockClassification $classification): bool => $classification->product !== null)
            ->map(fn (StockClassification $classification): AlertCandidate => $this->candidat($classification))
            ->values()
            ->all();
    }

    private function candidat(StockClassification $classification): AlertCandidate
    {
        $niveau = match ($classification->statut) {
            StockClassificationStatus::DlcProche, StockClassificationStatus::RisqueRupture => AlertLevel::ActionRequise,
            default => AlertLevel::Vigilance,
        };

        return new AlertCandidate(
            type: $this->typeAlerte($classification->statut),
            niveau: $niveau,
            alertableType: Product::class,
            alertableId: $classification->product_id,
            titre: sprintf('%s — %s', $classification->statut->label(), $classification->product->designation),
            explication: $classification->raison,
            actionRecommandee: $classification->action_recommandee,
            echeance: $classification->echeance,
            donnees: [
                'statut' => $classification->statut->value,
                'quantiteSuggeree' => $classification->quantite_suggeree !== null ? (float) $classification->quantite_suggeree : null,
                'coutEstime' => $classification->cout_estime !== null ? (float) $classification->cout_estime : null,
                'echeance' => $classification->echeance?->format('Y-m-d'),
            ],
            // Deliberately NO montantEnJeuDh/confiance here — see
            // App\Services\Alerts\AlertEngine's docblock: "% of company CA"
            // is only a coherent materiality signal for AGGREGATE entities
            // (a zone, a whole gamme). A single product's cout_estime will
            // almost always be a small % of a diversified catalogue's total
            // CA — that's normal, not noise. This alert is already gated by
            // genuine business logic (stock at/below the reorder point),
            // never the kind of "dozens of tiny aggregates" noise the
            // materiality gate exists to suppress.
        );
    }

    private function typeAlerte(StockClassificationStatus $statut): string
    {
        return $statut === StockClassificationStatus::RisqueRupture
            ? 'stock_risque_rupture'
            : $statut->value;
    }
}
