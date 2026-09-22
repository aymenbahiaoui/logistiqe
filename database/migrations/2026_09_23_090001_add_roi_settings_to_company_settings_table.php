<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends `company_settings` with the thresholds business plan §15's ROI
 * feature needs (see App\Models\CompanySettings for the defaults'
 * rationale). `majoration_commande_urgente_dh` and `cout_par_livraison_dh`
 * are deliberately left with NO default (nullable, unset) — per the
 * feature's HONNÊTETÉ rule, an indicator whose input the client hasn't
 * supplied must read "non disponible", never assume a number nobody chose.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('seuil_jours_retour_client_recupere')->default(60);
            $table->decimal('taux_cout_possession_stock_pourcentage', 5, 2)->default(15.00);
            $table->unsignedTinyInteger('seuil_commande_urgente_jours')->default(5);
            $table->decimal('majoration_commande_urgente_dh', 12, 2)->nullable();
            $table->decimal('cout_par_livraison_dh', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'seuil_jours_retour_client_recupere',
                'taux_cout_possession_stock_pourcentage',
                'seuil_commande_urgente_jours',
                'majoration_commande_urgente_dh',
                'cout_par_livraison_dh',
            ]);
        });
    }
};
