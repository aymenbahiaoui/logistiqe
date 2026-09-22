<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Freezes every prevision `forecast:run` emits, exactly as emitted — unlike
 * `forecasts` (upsert-latest, see its model docblock), a row here is NEVER
 * rewritten once written. Without this, `EcartAnalyzer` has no stored record
 * of "what had been predicted" to compare a completed period against (see
 * EcartAnalyzer's docblock before this migration — `forecast:run` used to
 * always pass `$prevu = null` for exactly this reason).
 *
 * `periode_debut`/`periode_fin` are the calendar window this specific
 * snapshot's `quantite_prevue` covers ([genere_le, genere_le + horizon_jours)
 * at write time) — NOT the same as `forecasts`' rolling latest-belief
 * horizon, which has no fixed calendar window at all.
 *
 * `quantite_reelle`/`ecart_pourcentage`/`evalue_le` start null and are filled
 * in later, once, by `forecast:evaluer-ecarts` — see that command.
 *
 * `origine` distinguishes a snapshot genuinely emitted by a nightly
 * `forecast:run` ('reel') from one manufactured by `forecast:backtest` to
 * seed evaluated history before the feature has been live long enough to
 * accumulate any on its own (see App\Enums\ForecastSnapshotOrigin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();

            $table->dateTime('genere_le');
            $table->unsignedSmallInteger('horizon_jours');
            $table->date('periode_debut');
            $table->date('periode_fin');

            $table->decimal('quantite_prevue', 12, 3);
            // Mirrors DemandForecaster::METHODE / a future alternative method.
            $table->string('methode');
            // Mirrors App\Services\Logistics\Confidence values.
            $table->string('confiance');
            // 'reel' | 'backtest' — mirrors App\Enums\ForecastSnapshotOrigin.
            $table->string('origine')->default('reel');

            // Filled once, later, by forecast:evaluer-ecarts.
            $table->decimal('quantite_reelle', 12, 3)->nullable();
            $table->decimal('ecart_pourcentage', 10, 2)->nullable();
            $table->dateTime('evalue_le')->nullable();

            $table->timestamps();

            // Idempotency: re-running forecast:run (or forecast:backtest) the
            // same day for the same product+horizon must not pile up
            // duplicate snapshots for the same target period.
            $table->unique(
                ['company_id', 'product_id', 'periode_debut', 'horizon_jours'],
                'forecast_snapshots_unique_target_period',
            );
            // forecast:evaluer-ecarts' nightly sweep: "not yet evaluated,
            // period over" — this is its exact scan predicate.
            $table->index(['company_id', 'periode_fin', 'evalue_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_snapshots');
    }
};
