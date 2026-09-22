<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the supplier fiche with two more optional, informational ordering
 * conditions, alongside the existing `montant_minimum_commande` (see
 * 2026_09_19_180001_add_montant_minimum_commande_to_suppliers_table.php).
 * `quantite_minimum_commande`: a quantity-based minimum, independent of the
 * DH-based one — a supplier can have either, both, or neither configured;
 * App\Services\Achats\MinimumCommandeChecker warns on any configured
 * threshold that isn't met, never blocking. `franco_de_port_dh`: informational
 * only, shown on the supplier fiche — free-shipping threshold, not part of
 * the minimum-order warning logic.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->decimal('quantite_minimum_commande', 12, 3)->nullable()->after('montant_minimum_commande');
            $table->decimal('franco_de_port_dh', 12, 2)->nullable()->after('quantite_minimum_commande');
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn(['quantite_minimum_commande', 'franco_de_port_dh']);
        });
    }
};
