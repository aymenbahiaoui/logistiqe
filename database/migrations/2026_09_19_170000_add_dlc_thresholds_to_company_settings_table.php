<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the existing `company_settings` table (see
 * 2026_09_19_150000_create_company_settings_table.php and
 * App\Models\CompanySettings::forCompany()) with the 3 configurable
 * escalation-ratio thresholds App\Services\Dlc\DlcRiskAnalyzer needs — the
 * same one-row-per-company table, not a parallel settings mechanism, per the
 * mission's explicit instruction.
 *
 * `ratio` = joursRestants / joursNecessaires (see DlcRiskAnalyzer). The 3
 * defaults below carve the ratio axis into DlcEscalationLevel's 4 stages:
 *
 *   ratio >= 1.5                       -> VenteNormaleRenforcee (plenty of
 *                                          runway: at the current sales
 *                                          pace, the lot would sell out with
 *                                          50% time to spare)
 *   1.0 <= ratio <  1.5 (seuil_promotion)   -> Promotion (still on track but
 *                                          the safety margin has eroded —
 *                                          worth nudging with a discount)
 *   0.5 <= ratio <  1.0 (seuil_destockage)  -> Destockage (at the current
 *                                          pace the lot will NOT fully sell
 *                                          before its DLC — a priority
 *                                          clearance push is needed)
 *   ratio <  0.5 (seuil_liquidation)        -> Liquidation (less than half
 *                                          the needed runway remains — the
 *                                          lot is very likely to be a
 *                                          write-off without an aggressive,
 *                                          immediate markdown)
 *
 * These are starting defaults chosen for a TPE/PME distributor (same spirit
 * as company_settings' existing thresholds): comfortable round numbers on
 * the ratio scale that give a full stage of lead time before the situation
 * becomes a likely write-off, adjustable per company like every other
 * threshold in this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->decimal('seuil_dlc_ratio_promotion', 5, 2)->default(1.5)->after('seuil_dlc_jours_avant_peremption');
            $table->decimal('seuil_dlc_ratio_destockage', 5, 2)->default(1.0)->after('seuil_dlc_ratio_promotion');
            $table->decimal('seuil_dlc_ratio_liquidation', 5, 2)->default(0.5)->after('seuil_dlc_ratio_destockage');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'seuil_dlc_ratio_promotion',
                'seuil_dlc_ratio_destockage',
                'seuil_dlc_ratio_liquidation',
            ]);
        });
    }
};
