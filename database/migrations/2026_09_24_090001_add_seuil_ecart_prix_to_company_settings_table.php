<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * App\Services\Alerts\Generators\SupplierAlertGenerator's new price-variance
 * evaluator (business plan phase 2 §1): percentage gap between a line's
 * ordered price and its received price above which a Vigilance alert fires.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('seuil_ecart_prix_fournisseur_pourcentage')->default(10);
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('seuil_ecart_prix_fournisseur_pourcentage');
        });
    }
};
