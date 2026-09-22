<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends `company_settings` (see App\Models\CompanySettings::forCompany())
 * with the configurable N used by
 * App\Services\Alerts\Generators\SupplierAlertGenerator to detect recurring
 * lateness: a supplier whose last N completed orders were ALL late. Default
 * 3, matching the mission's example phrasing exactly ("...sur les trois
 * dernières commandes.").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('seuil_retards_recurrents_fournisseur')->default(3);
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('seuil_retards_recurrents_fournisseur');
        });
    }
};
