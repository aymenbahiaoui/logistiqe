<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * une ligne par (société, type de quota) explicitement ajustée par un admin
 * Console ; `App\Services\Plans\QuotaTracker` la lit en priorité, retombe
 * sur la limite par défaut du plan (`config/plans.php`) en son absence.
 * Une nouvelle table, jamais une colonne sur `companies` : ce n'est ni
 * systématique (la plupart des sociétés n'ont aucun ajustement) ni une
 * propriété structurelle de la société, mais une décision ponctuelle
 * tracée (`defini_par_console_user_id`, sans contrainte FK — cet
 * identifiant appartient au schéma du dépôt Console, jamais migré ici).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_quota_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->unsignedInteger('limite')->nullable();
            $table->unsignedBigInteger('defini_par_console_user_id')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_quota_overrides');
    }
};
