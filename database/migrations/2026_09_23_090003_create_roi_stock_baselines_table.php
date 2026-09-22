<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One reference row per company: the value of stock sitting in surstock at
 * `mesuree_le`, against which App\Services\Roi\EconomieStockCalculator
 * measures the "surstock réduit" gain (business plan §15, §2d). This is a
 * reference/configuration value, not itself a gain — it never appears in
 * `roi_gains` directly, only informs what EconomieStockCalculator computes
 * from it each run. `mesuree_le` is `companies.activated_at` whenever it can
 * be genuinely reconstructed from `stock_movements` as of that date;
 * otherwise it falls back to the date of the first `roi:calculer` run, with
 * `confiance` = 'faible' and that fallback spelled out in `methode`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roi_stock_baselines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('valeur_surstock_reference_dh', 12, 2);
            // Détail {product_id: valeur_dh} des produits qui composaient la
            // référence — nécessaire pour exclure, au moment de la lecture,
            // un produit tombé depuis en risque de rupture (une baisse de
            // stock due à une rupture ne doit jamais compter comme une
            // économie, voir EconomieStockCalculator).
            $table->json('detail_produits');
            $table->dateTime('mesuree_le');
            $table->string('methode');
            $table->string('confiance');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roi_stock_baselines');
    }
};
