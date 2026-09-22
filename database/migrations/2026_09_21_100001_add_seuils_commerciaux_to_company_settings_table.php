<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Extends `company_settings` with every threshold/constraint the new
 * three-reference sous-performance detection and commercial-action
 * recommender need (App\Services\Commercial\*) — see
 * App\Models\CompanySettings::forCompany() for the defaults below applied
 * when a company has customized nothing.
 *
 * Also MIGRATES the two thresholds UnderperformanceDetector already used
 * (seuil_baisse_significative_pourcentage, seuil_baisse_duree_semaines),
 * previously stored in `companies.parametres` (a JSON blob) via
 * App\Models\Company::seuilBaisseSignificativePourcentage()/
 * seuilBaisseDureeSemaines() — consolidated here so every sous-performance
 * threshold lives in one place, matching this feature's explicit spec
 * ("Seuils de déclenchement configurables dans company_settings"). The data
 * migration below copies each company's existing customized value (when
 * set) so no one's configuration is silently reset to the default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            // Migrated from companies.parametres (see class docblock).
            $table->decimal('seuil_baisse_significative_pourcentage', 5, 2)->default(15.00);
            $table->unsignedTinyInteger('seuil_baisse_duree_semaines')->default(6);

            // New — Prompt 20 §2: percentage below the pro-rata'd objectif
            // at or under which a scope counts as "en retard sur objectif".
            // Default 20%: aligned with the existing
            // seuil_ecart_prevision_pourcentage default (Prompt 19), the
            // same round, TPE/PME-legible starting tolerance band.
            $table->unsignedTinyInteger('seuil_retard_objectif_pourcentage')->default(20);

            // New — Prompt 20 §4: commercial constraints for
            // CommercialActionRecommender. 15% minimum margin and 15% max
            // discount are round, conservative TPE/PME defaults (a discount
            // at or above the margin floor would sell at a loss — the
            // recommender never proposes one that crosses this line).
            // 5 000 DH/month promotional budget: a modest, TPE-scale
            // starting envelope, adjustable per company.
            $table->decimal('marge_minimale_pourcentage', 5, 2)->default(15.00);
            $table->decimal('remise_maximale_pourcentage', 5, 2)->default(15.00);
            $table->decimal('budget_promotionnel_mensuel_dh', 12, 2)->default(5000.00);
        });

        // Data migration: preserve any company's already-customized
        // decline thresholds from companies.parametres before that storage
        // path stops being read (see App\Models\Company — the two accessor
        // methods are removed by this same change).
        DB::table('companies')->whereNotNull('parametres')->orderBy('id')->get()->each(function (object $company): void {
            $parametres = json_decode((string) $company->parametres, true) ?? [];

            $seuilBaisse = $parametres['seuil_baisse_significative_pourcentage'] ?? null;
            $seuilDuree = $parametres['seuil_baisse_duree_semaines'] ?? null;

            if ($seuilBaisse === null && $seuilDuree === null) {
                return;
            }

            $update = array_filter([
                'seuil_baisse_significative_pourcentage' => $seuilBaisse,
                'seuil_baisse_duree_semaines' => $seuilDuree,
            ], fn ($v) => $v !== null);

            DB::table('company_settings')->updateOrInsert(
                ['company_id' => $company->id],
                $update,
            );
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn([
                'seuil_baisse_significative_pourcentage',
                'seuil_baisse_duree_semaines',
                'seuil_retard_objectif_pourcentage',
                'marge_minimale_pourcentage',
                'remise_maximale_pourcentage',
                'budget_promotionnel_mensuel_dh',
            ]);
        });
    }
};
