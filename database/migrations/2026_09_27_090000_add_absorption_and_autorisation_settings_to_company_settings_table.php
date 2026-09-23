<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->decimal('seuil_absorption_pourcentage', 5, 2)->default(50.0)->after('budget_promotionnel_mensuel_dh');
            $table->decimal('seuil_remise_autorisation_manager_pourcentage', 5, 2)->default(10.0)->after('seuil_absorption_pourcentage');
            $table->decimal('seuil_remise_autorisation_owner_pourcentage', 5, 2)->default(20.0)->after('seuil_remise_autorisation_manager_pourcentage');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn(['seuil_absorption_pourcentage', 'seuil_remise_autorisation_manager_pourcentage', 'seuil_remise_autorisation_owner_pourcentage']);
        });
    }
};
