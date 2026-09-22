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
        Schema::create('stock_classifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // Plain string column (cast to the StockClassificationStatus PHP
            // enum at the model level) rather than a DB-level enum, for
            // portability — same choice already made for alerts.statut,
            // alerts.niveau and forecasts.confiance.
            $table->string('statut');
            $table->text('raison');
            $table->text('action_recommandee');
            $table->date('echeance')->nullable();
            // Quantities: decimal(12,3), matching purchase_order_lines /
            // stock_items, to allow fractional units without float drift.
            $table->decimal('quantite_suggeree', 12, 3)->nullable();
            $table->foreignId('fournisseur_suggere_id')->nullable()->constrained('suppliers')->nullOnDelete();
            // Monetary amount: decimal(12,2), matching products.prix_achat.
            $table->decimal('cout_estime', 12, 2)->nullable();
            // Mirrors App\Services\Logistics\Confidence enum values.
            $table->string('confiance');
            $table->dateTime('calcule_le');
            $table->timestamps();

            // Upsert-latest, same pattern as `forecasts`: this table always
            // reflects the CURRENT classification belief for a product, not
            // a history log.
            $table->unique(['company_id', 'product_id']);
            $table->index(['company_id', 'statut']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_classifications');
    }
};
