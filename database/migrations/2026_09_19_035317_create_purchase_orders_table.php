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
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->date('date_commande');
            $table->date('date_promise')->nullable();
            $table->date('date_reception_reelle')->nullable();
            // Plain string column (cast to the PurchaseOrderStatus PHP enum
            // at the model level) rather than a DB-level enum, for
            // portability across database engines.
            $table->string('statut');
            $table->timestamps();

            $table->index(['company_id', 'statut']);
            $table->index(['company_id', 'supplier_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
