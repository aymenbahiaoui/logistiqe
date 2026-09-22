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
        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('storage_zone_id')->constrained()->cascadeOnDelete();
            // Quantities: decimal(12,3) everywhere, not float, to allow
            // fractional units (kg, L, etc.) without floating point drift.
            $table->decimal('quantite_disponible', 12, 3);
            $table->decimal('quantite_reservee', 12, 3)->default(0);
            $table->string('lot')->nullable();
            $table->date('dlc')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'product_id', 'storage_zone_id'], 'stock_items_company_product_zone_idx');
            $table->index(['company_id', 'dlc']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_items');
    }
};
