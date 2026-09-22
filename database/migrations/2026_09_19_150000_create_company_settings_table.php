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
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            // One settings row per company (explicitly a real table per the
            // Agent Stock spec, not reusing companies.parametres which is a
            // different feature's JSON blob).
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();

            // Coverage (days of remaining sales at the current pace) at or
            // below which stock is "faible" but not yet at the reorder-point
            // -defined stockout risk. Default 14 days: for a TPE/PME
            // distributor, two weeks of runway is a common point to start
            // paying closer attention without it being an emergency yet
            // (the emergency threshold is the reorder point itself,
            // evaluated separately by RisqueRupture).
            $table->integer('seuil_stock_faible_jours_couverture')->default(14);

            // Coverage at or above which stock is "surstock" (cash tied up
            // in inventory, risk of obsolescence/DLC waste). Default 120
            // days (~4 months): comfortably beyond a typical TPE/PME
            // replenishment cycle (weeks, not months), so only genuine
            // overstock is flagged rather than a normal safety buffer.
            $table->integer('seuil_surstock_jours_couverture')->default(120);

            // Days before a lot's DLC at which it counts as "proche" of
            // expiry. Default 30 days: enough lead time to run a discount
            // / priority-sale action before the product becomes unsellable,
            // without flagging so early the alert becomes noise.
            $table->integer('seuil_dlc_jours_avant_peremption')->default(30);

            // ABC class (from App\Services\Logistics\RotationCalculator,
            // reused rather than re-derived) at or below which a product's
            // rotation counts as "faible". Default 'C': a product in ABC
            // class C contributes only marginally to revenue relative to
            // the stock value it immobilizes. Reusing the ABC classification
            // (already needed by the business for other decisions) instead
            // of introducing a second, competing numeric rotation-rate
            // threshold keeps "what counts as slow-moving" consistent
            // across every screen that already shows ABC class/rotation.
            $table->string('rotation_faible_classe_abc')->default('C');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
