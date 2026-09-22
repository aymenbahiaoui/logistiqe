<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Captures reception-time quality/quantity incident data per line (e.g.
 * "produit endommagé", "quantité incorrecte", "non conforme") — see
 * App\Services\Achats\PurchaseOrderReceptionService, where these are set.
 *
 * This closes the documented gap left open by both
 * App\Console\Commands\RunForecastCommand::fiabiliteFournisseur() and
 * App\Jobs\RecalculateStockClassification::fiabiliteFournisseur(), which
 * previously hardcoded `incident => false` for every order because no
 * incident-tracking column existed anywhere in the schema. Both call sites
 * are updated in this same task to read this real column instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->boolean('incident')->default(false)->after('quantite_recue');
            $table->string('motif_incident')->nullable()->after('incident');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->dropColumn(['incident', 'motif_incident']);
        });
    }
};
