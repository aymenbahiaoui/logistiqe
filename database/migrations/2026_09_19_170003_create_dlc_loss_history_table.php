<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Monthly, per-company DLC loss-prevention ledger — closes the gap
 * documented in App\Services\Executive\Results\PertesDlcEviteesResult /
 * App\Services\Executive\ExecutiveSummaryService, where "pertes DLC évitées"
 * used to be hardcoded to 0.0 for lack of any traceable quantity/cost data.
 *
 * `mois` is always the first day of a calendar month (one row per
 * company+month, see the unique index) — a deliberate monthly granularity,
 * not the Agent Exécutif's own 30-day rolling window, since this ledger is
 * fed by a nightly sweep (see App\Console\Commands\RecalculateDlcCommand)
 * rather than computed on demand; ExecutiveSummaryService maps its rolling
 * window onto the calendar month(s) it overlaps (documented there).
 *
 * `valeur_a_risque_detectee`: a SNAPSHOT (SET, not additive) of the sum of
 * App\Services\Dlc\Results\DlcLotRiskResult::$valeurARisque across every
 * currently-open App\Models\DlcRiskAssessment row for the company, refreshed
 * every time the nightly sweep runs during that month — see
 * App\Console\Commands\RecalculateDlcCommand's docblock for why this is a
 * replace, not an accumulator (repeatedly adding the same still-at-risk
 * lot's value every night would double/triple/… count it).
 *
 * `valeur_reellement_perdue`: a genuine running ACCUMULATOR, incremented by
 * App\Jobs\DetectDlcLosses each time it finds a newly-expired lot with stock
 * still on hand — see that job's docblock for the exact per-stock_item
 * dedup mechanism (`stock_items.perte_dlc_constatee_le`) that keeps this
 * idempotent across runs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dlc_loss_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('mois');
            $table->decimal('valeur_a_risque_detectee', 12, 2)->default(0);
            $table->decimal('valeur_reellement_perdue', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'mois']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dlc_loss_history');
    }
};
