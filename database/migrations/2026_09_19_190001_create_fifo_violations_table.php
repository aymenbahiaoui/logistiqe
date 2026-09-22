<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per detected FIFO violation — see
     * App\Services\Entrepot\FifoController. A violation is an immutable
     * historical fact (a `sortie` movement drew from a newer lot while an
     * older lot of the same product still had stock available): unlike
     * App\Models\StockClassification / DlcRiskAssessment (upsert-latest
     * "current state" tables), this table never gets a row deleted or
     * overwritten by a later recompute — `stock_movement_id` is unique so
     * the SAME movement can only ever produce one violation row, but a new
     * movement always produces a brand-new row rather than updating an old
     * one. See App\Services\Alerts\Generators\EntrepotAlertGenerator's
     * docblock for why this "facts never disappear" design deliberately
     * means its alerts are never auto-resolved by AlertEngine — only a user
     * action (marquer traitée / ignorer) closes one.
     */
    public function up(): void
    {
        Schema::create('fifo_violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_movement_id')->unique()->constrained()->cascadeOnDelete();
            // The lot that was (wrongly) picked first.
            $table->foreignId('stock_item_id')->constrained()->cascadeOnDelete();
            // The older lot that should have been picked instead.
            $table->foreignId('lot_plus_ancien_stock_item_id')->constrained('stock_items')->cascadeOnDelete();
            $table->decimal('quantite_restante_lot_plus_ancien', 12, 3);
            $table->dateTime('detectee_le');
            $table->timestamps();

            $table->index(['company_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fifo_violations');
    }
};
