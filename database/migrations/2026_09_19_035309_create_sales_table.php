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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('date_vente');
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            // Quantities: decimal(12,3), not float, to allow fractional
            // units (kg, L, etc.) without floating point drift.
            $table->decimal('quantite', 12, 3);
            // Monetary amounts: decimal(12,2), not integer cents, not float.
            // decimal(12,2) is exact and reads naturally in TPE/PME reporting,
            // avoiding centime-conversion boilerplate everywhere.
            $table->decimal('montant', 12, 2);
            $table->string('ville');
            $table->string('zone');
            // Plain string, no enum: no closed list of sales channels was
            // specified by the business, so we don't invent one.
            $table->string('canal');
            $table->timestamps();

            $table->index(['company_id', 'date_vente']);
            $table->index(['company_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
