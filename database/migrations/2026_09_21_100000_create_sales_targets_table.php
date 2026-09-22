<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A company's sales objective for one calendar month and one scope
 * (global | gamme | marque | produit) — business plan §5's "objectif" arm of
 * the three-reference sous-performance detection (see
 * App\Services\Commercial\SousPerformanceAnalyzer).
 *
 * `portee`/`portee_reference`/`product_id` mirror the exact same
 * cible_type/cible_code/product_id triad already established by `forecasts`
 * (see its migration): `portee_reference` is never null — for `portee` =
 * 'global' it holds the literal string 'global' rather than a real null, so
 * the unique index below stays meaningful across every database engine
 * (MySQL treats multiple NULLs in a unique index as distinct, which would
 * silently allow duplicate global targets for the same month).
 *
 * Upsert-latest per (company, période, portée) — like `forecasts` and
 * `stock_classifications`, this is not a history log: a target can be
 * corrected (manual edit or re-import) and the correction replaces the
 * prior value for that exact month, it doesn't pile up alongside it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            // First day of the target month.
            $table->date('periode');
            // 'global' | 'gamme' | 'marque' | 'produit' — mirrors App\Enums\SalesTargetScope.
            $table->string('portee');
            // Never null (see class docblock): 'global' for portee=global,
            // the gamme/marque string, or the product id as a string.
            $table->string('portee_reference');
            // Convenience FK for joins when portee = 'produit'; null otherwise.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();

            // Both nullable: a target can be expressed in units, in DH, or
            // both — App\Services\Commercial\SousPerformanceAnalyzer treats
            // either being null as "not tracked on that axis", never as an
            // error (same "never fail without a target" spirit as the whole
            // feature).
            $table->decimal('quantite_cible', 12, 3)->nullable();
            $table->decimal('montant_cible_dh', 12, 2)->nullable();

            // Null for a row created by an import whose DataImport has no
            // resolvable user, or by any other non-interactive write path.
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(['company_id', 'periode', 'portee', 'portee_reference'], 'sales_targets_unique_scope_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_targets');
    }
};
