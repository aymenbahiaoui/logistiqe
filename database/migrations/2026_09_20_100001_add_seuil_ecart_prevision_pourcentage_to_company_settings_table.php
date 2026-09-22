<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends `company_settings` (see App\Models\CompanySettings::forCompany())
 * with the configurable threshold App\Services\Alerts\Generators\
 * ForecastGapAlertGenerator uses to decide when a forecast-vs-realized gap is
 * significant enough to alert on. Default 20 (%): a round, TPE/PME-legible
 * starting point — vigilance at the threshold itself, action_requise at
 * double it (see the generator).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('seuil_ecart_prevision_pourcentage')->default(20);
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('seuil_ecart_prevision_pourcentage');
        });
    }
};
