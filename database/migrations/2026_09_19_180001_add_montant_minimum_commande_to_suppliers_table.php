<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional minimum order amount for a supplier, used only to power a simple
 * "vous êtes à X % du minimum" indicator on the grouped draft-PO screen
 * (see App\Http\Controllers\AchatController) — this module is explicitly
 * not an ERP, so no minimum-order ENFORCEMENT workflow (blocking "envoyer"
 * below the minimum, etc.) is built on top of this, per the mission's
 * explicit scope note. Nullable: most suppliers won't have one recorded, and
 * the indicator simply doesn't show in that case.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->decimal('montant_minimum_commande', 12, 2)->nullable()->after('conditions_paiement');
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn('montant_minimum_commande');
        });
    }
};
