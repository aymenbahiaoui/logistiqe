<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            // 'produit' | 'gamme' | 'marque' — what this forecast row is for.
            $table->string('cible_type');
            // Product id (as a string) when cible_type = 'produit', else the
            // raw 'gamme' or 'marque' string value from the products table.
            $table->string('cible_code');
            // Convenience FK for joins when cible_type = 'produit'; left null
            // for gamme/marque-level rows (no single product to point at).
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('horizon_jours');
            $table->decimal('valeur', 12, 3);
            $table->string('methode');
            // Plain string column (mirrors App\Services\Logistics\Confidence
            // enum values), cast at the model level — same portability choice
            // already made for alerts.niveau / alerts.statut.
            $table->string('confiance');
            $table->dateTime('calcule_le');
            $table->timestamps();

            // Re-running the forecast upserts the latest calculation for a
            // given target + horizon instead of piling up duplicate rows —
            // this table only ever holds the latest run, no history.
            $table->unique(['company_id', 'cible_type', 'cible_code', 'horizon_jours'], 'forecasts_unique_target_horizon');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('forecasts');
    }
};
