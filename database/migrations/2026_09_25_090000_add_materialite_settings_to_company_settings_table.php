<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 §6 — anti-bruit: the central materiality gate every AlertGenerator
 * now passes through (see App\Services\Alerts\AlertEngine), the daily
 * new-alert display cap, and the same-type/same-day grouping threshold
 * (both applied at read time — see App\Services\Alerts\AlertNouveauteRanker
 * and App\Http\Controllers\AlertController).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->decimal('seuil_materialite_alerte_dh_pourcentage', 5, 2)->default(2.0);
            $table->unsignedTinyInteger('seuil_materialite_alerte_clients')->default(5);
            $table->unsignedTinyInteger('plafond_nouvelles_alertes_jour')->default(10);
            $table->unsignedTinyInteger('seuil_regroupement_alertes')->default(4);
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'seuil_materialite_alerte_dh_pourcentage',
                'seuil_materialite_alerte_clients',
                'plafond_nouvelles_alertes_jour',
                'seuil_regroupement_alertes',
            ]);
        });
    }
};
