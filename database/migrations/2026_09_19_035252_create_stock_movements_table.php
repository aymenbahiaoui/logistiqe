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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // Plain string column (cast to the MovementType PHP enum at the
            // model level) rather than a DB-level enum, for portability.
            $table->string('type');
            // Quantities: decimal(12,3), not float, to allow fractional
            // units (kg, L, etc.) without floating point drift.
            $table->decimal('quantite', 12, 3);
            $table->string('motif')->nullable();
            $table->dateTime('date_mouvement');
            $table->string('source')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'product_id', 'date_mouvement']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
