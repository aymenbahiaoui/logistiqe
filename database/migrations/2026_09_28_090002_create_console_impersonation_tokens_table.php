<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * MIROIR de schéma, pas la source de vérité. Ce n'est pas une table
 * métier de ce projet ; elle est réellement possédée/créée par les
 * migrations du dépôt Console (voir son docs/architecture-console.md §2 et
 * §6), qui écrit dedans avec un utilisateur MySQL dédié (`console_admin`,
 * INSERT/SELECT/UPDATE uniquement, jamais DELETE — une ligne s'expire ou
 * se révoque, elle ne s'efface jamais, c'est aussi le journal d'audit de
 * cette fonctionnalité).
 *
 * Cette migration existe ICI uniquement pour que la suite de tests et
 * l'environnement local de CE dépôt disposent de la table (RefreshDatabase
 * ne rejoue que les migrations trouvées dans ce dépôt) — gardée par
 * `Schema::hasTable()` pour ne jamais entrer en conflit si elle a déjà été
 * créée par le dépôt Console sur la même base physique partagée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('console_impersonation_tokens')) {
            return;
        }

        Schema::create('console_impersonation_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('console_user_id');
            $table->string('selecteur')->unique();
            $table->string('verificateur_hash');
            $table->string('motif');
            $table->string('ip_emission');
            $table->string('user_agent_hash_emission');
            $table->dateTime('expire_le');
            $table->dateTime('consomme_le')->nullable();
            $table->string('ip_consommation')->nullable();
            $table->dateTime('revoque_le')->nullable();
            $table->string('revoque_par')->nullable();
            $table->timestamps();

            $table->index('company_id');
        });
    }

    public function down(): void
    {
        // Jamais de drop depuis ce dépôt : la table n'est pas la sienne.
    }
};
