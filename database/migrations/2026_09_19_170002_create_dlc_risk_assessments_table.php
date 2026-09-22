<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The CURRENT DLC-risk assessment for one stock item (lot) — upsert-latest,
 * same idea as `stock_classifications` / `forecasts`: this always reflects
 * what App\Services\Dlc\DlcRiskAnalyzer currently believes about a specific
 * lot, not a history log. One row per stock_item (unique stock_item_id), NOT
 * per product: unlike Agent Stock's single-status-per-product cascade
 * (`stock_classifications`), this module's whole point is a per-LOT analysis
 * (two lots of the same product can have very different DLC dates, hence
 * very different escalation levels) — see App\Jobs\RecalculateDlcRisk and
 * App\Services\Alerts\Generators\DlcAlertGenerator for why the lot
 * (StockItem), not the product, is this module's natural grain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dlc_risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->integer('jours_restants');
            // Null when the sales velocity is 0 — treated as "jamais" (see
            // DlcRiskAnalyzer), not an uncomputable error.
            $table->decimal('jours_necessaires', 12, 3)->nullable();
            $table->decimal('ratio', 10, 4)->nullable();

            // Mirrors App\Enums\DlcEscalationLevel values.
            $table->string('niveau_escalade');

            $table->decimal('quantite_non_ecoulee', 12, 3);
            $table->decimal('valeur_a_risque', 12, 2);

            // Mirrors App\Services\Logistics\Confidence values.
            $table->string('confiance');
            $table->text('explication');
            $table->text('action_recommandee');
            $table->dateTime('calcule_le');
            $table->timestamps();

            $table->unique(['company_id', 'stock_item_id']);
            $table->index(['company_id', 'niveau_escalade']);
            $table->index(['company_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dlc_risk_assessments');
    }
};
