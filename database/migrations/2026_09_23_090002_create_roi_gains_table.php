<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The single source of truth for every ROI figure shown anywhere in the
 * product (business plan §15) — see App\Models\RoiGain and
 * docs/methodologie-roi.md. `source_type`/`source_id` trace each gain back
 * to the exact traceable action that earned it:
 *   - vente_recuperee   -> App\Models\Alert (the risque_rupture alert rescued)
 *   - client_recupere   -> App\Models\Customer (the customer who came back)
 *   - perte_evitee      -> App\Models\DlcLossHistoryEntry (already monthly, unique per company+month)
 *   - economie_stock / economie_achat -> the literal string 'periode' as
 *     source_type, with source_id = the month encoded as YYYYMM (e.g.
 *     202609) — these two types are company-wide monthly aggregates with no
 *     single triggering event, so the month itself is the "source".
 * The unique constraint below is what makes `roi:calculer` idempotent on
 * replay: recomputing an already-registered gain updates it in place
 * instead of duplicating it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roi_gains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('source_type');
            $table->unsignedBigInteger('source_id');
            $table->decimal('montant_dh', 12, 2);
            $table->string('methode');
            $table->json('donnees_calcul')->nullable();
            $table->string('confiance');
            $table->date('periode');
            $table->dateTime('calcule_le');
            $table->timestamps();

            $table->unique(['company_id', 'type', 'source_type', 'source_id'], 'roi_gains_source_unique');
            $table->index(['company_id', 'periode']);
            $table->index(['company_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roi_gains');
    }
};
