<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends `company_settings` with the thresholds App\Services\Geographie\
 * ZoneAnalyzer needs (Prompt 21 — business plan §11). See
 * App\Models\CompanySettings for the defaults' rationale.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('seuil_croissance_zone_pourcentage')->default(15);
            $table->unsignedTinyInteger('seuil_concentration_zone_pourcentage')->default(40);
            $table->unsignedTinyInteger('seuil_sous_exploitation_zone_pourcentage')->default(50);
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'seuil_croissance_zone_pourcentage',
                'seuil_concentration_zone_pourcentage',
                'seuil_sous_exploitation_zone_pourcentage',
            ]);
        });
    }
};
