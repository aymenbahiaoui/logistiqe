<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dedup bookkeeping column for App\Jobs\DetectDlcLosses: once a lot's
 * remaining quantity has been counted as a real, realized DLC loss into
 * `dlc_loss_history.valeur_reellement_perdue`, this timestamp is stamped so
 * a later run (nightly or triggered) never counts the SAME stock_item's
 * loss twice. Deliberately NOT a new App\Enums\MovementType case and
 * deliberately NEVER mutates `quantite_disponible` itself (see that job's
 * docblock) — this is a pure detection/reporting concern, not an inventory
 * write-off workflow. Nullable: null means "not yet counted as a loss (or
 * not expired)"; non-null is a real timestamp of when it was counted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_items', function (Blueprint $table) {
            $table->dateTime('perte_dlc_constatee_le')->nullable()->after('dlc');
        });
    }

    public function down(): void
    {
        Schema::table('stock_items', function (Blueprint $table) {
            $table->dropColumn('perte_dlc_constatee_le');
        });
    }
};
