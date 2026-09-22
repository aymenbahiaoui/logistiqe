<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persists the two uniform materiality signals App\Services\Alerts\
 * AlertCandidate now carries (`montantEnJeuDh`, `nombreClientsConcernes`) —
 * used both by App\Services\Alerts\AlertEngine's materiality gate at
 * creation time and, downstream, by App\Services\Alerts\AlertNouveauteRanker
 * to rank today's alerts by impact for the daily display cap, without
 * hunting through each generator's differently-shaped `derniere_donnees`.
 * Nullable: most alert types genuinely have no such figure (see
 * AlertCandidate's docblock) — never fabricated when absent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->decimal('montant_en_jeu_dh', 14, 2)->nullable()->after('derniere_donnees');
            $table->unsignedInteger('nombre_clients_concernes')->nullable()->after('montant_en_jeu_dh');
        });
    }

    public function down(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->dropColumn(['montant_en_jeu_dh', 'nombre_clients_concernes']);
        });
    }
};
