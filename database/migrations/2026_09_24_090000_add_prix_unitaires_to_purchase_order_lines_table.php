<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Closes the gap documented in docs/methodologie-roi.md: no unit price was
 * ever conserved on a purchase order line, so EconomieAchatCalculator's
 * "évolution des coûts" KPI stayed "non disponible" forever. Backfill: left
 * `null` for every existing row — no retroactive price is ever invented
 * (see App\Services\Achats\PrixAchatAnalyzer, which reads these as-is and
 * reports "non disponible" until enough real data accumulates).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->decimal('prix_unitaire_commande', 12, 2)->nullable()->after('quantite_recue');
            $table->decimal('prix_unitaire_recu', 12, 2)->nullable()->after('prix_unitaire_commande');
            $table->decimal('remise_pourcentage', 5, 2)->nullable()->after('prix_unitaire_recu');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_order_lines', function (Blueprint $table) {
            $table->dropColumn(['prix_unitaire_commande', 'prix_unitaire_recu', 'remise_pourcentage']);
        });
    }
};
