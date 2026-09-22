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
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('storage_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date_livraison');
            $table->integer('ordre_tournee')->nullable();
            // Plain string column (cast to the DeliveryStatus PHP enum at
            // the model level) rather than a DB-level enum, for
            // portability across database engines.
            $table->string('statut');
            $table->timestamps();

            $table->index(['company_id', 'date_livraison']);
            $table->index(['company_id', 'statut']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
