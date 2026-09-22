<?php

namespace App\Observers;

use App\Enums\MovementType;
use App\Jobs\RecalculateDlcRisk;
use App\Jobs\RecalculateStockClassification;
use App\Models\Company;
use App\Models\StockMovement;
use App\Services\Alerts\AlertEngine;
use App\Services\Alerts\Generators\EntrepotAlertGenerator;
use App\Services\Entrepot\FifoController;

/**
 * After a stock movement is recorded, queues a scoped recompute of that one
 * product's Agent Stock classification.
 *
 * RecalculateStockClassification is ShouldBeUniqueUntilProcessing (see its
 * docblock), so a burst of movements on the SAME product — e.g. during a
 * bulk import — collapses into a single queued run instead of one per
 * movement, rather than needing a bespoke debounce guard here.
 *
 * The bulk-import case is additionally covered by a company/product-scoped
 * dispatch from App\Jobs\ProcessDataImport once the whole import finishes
 * (see its docblock), so this observer mainly matters for stock movements
 * recorded outside of an import (manual adjustments, etc.) — for those, it
 * is the only trigger.
 *
 * Also queues App\Jobs\RecalculateDlcRisk for the same product, at the same
 * trigger point — a stock movement can change a lot's `quantite_disponible`
 * (and DlcRiskAnalyzer's `quantiteNonEcoulee`/`valeurARisque` depend on it
 * directly). RecalculateDlcRisk itself is a cheap no-op when the product
 * isn't perishable (internal query simply finds nothing), so no extra
 * `perissable` check is needed here — same "filter is the callee's job, not
 * the trigger's" convention already used for RecalculateStockClassification
 * above.
 *
 * Agent Entrepôt: also runs App\Services\Entrepot\FifoController::verifier()
 * SYNCHRONOUSLY (not queued, unlike the two dispatches above) for every
 * `sortie` movement that names a `stock_item_id` — the check is a handful of
 * cheap indexed queries scoped to one product, and running it inline (rather
 * than as a queued job) guarantees it sees the exact `quantite_disponible`
 * values as of the instant this movement was recorded, before any other
 * movement can race it (see FifoController's docblock on why that matters).
 * When a violation is detected, App\Services\Alerts\AlertEngine is invoked
 * immediately after with App\Services\Alerts\Generators\
 * EntrepotAlertGenerator, scoped (`$perimetre`) to that ONE violation's id —
 * exactly the same perimeter-scoping discipline RecalculateStockClassification
 * /RecalculateDlcRisk already use, so detecting a violation on one product
 * can never touch another product's still-open agent_entrepot alert.
 */
class StockMovementObserver
{
    public function created(StockMovement $stockMovement): void
    {
        RecalculateStockClassification::dispatch($stockMovement->company_id, [$stockMovement->product_id]);
        RecalculateDlcRisk::dispatch($stockMovement->company_id, [$stockMovement->product_id]);

        if ($stockMovement->type === MovementType::Sortie && $stockMovement->stock_item_id !== null) {
            $violation = app(FifoController::class)->verifier($stockMovement);

            if ($violation !== null) {
                $company = Company::find($stockMovement->company_id);

                if ($company !== null) {
                    app(AlertEngine::class)->executer($company, new EntrepotAlertGenerator, [$violation->id]);
                }
            }
        }
    }
}
