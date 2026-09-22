<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the missing link between a `sortie` movement and the exact lot
     * (StockItem) it drew from — without it, FIFO compliance can never be
     * checked (see App\Services\Entrepot\FifoController). Nullable: an
     * `entree`/`ajustement`/`transfert` movement, or a `sortie` recorded
     * without lot-level detail, simply has no value here and is not
     * FIFO-checked (see the observer wiring).
     *
     * nullOnDelete(), not cascadeOnDelete(): a stock movement is a
     * historical record and must survive the lot it referenced being
     * removed later — only the pointer is cleared, not the movement row
     * itself.
     */
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('stock_item_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_item_id');
        });
    }
};
