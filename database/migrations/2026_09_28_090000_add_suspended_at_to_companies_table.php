<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * seule action d'écriture inter-application sur une colonne métier :
 * `console_admin` reçoit un GRANT UPDATE limité à `plan`/`suspended_at`
 * (voir docs/architecture-console.md §1 dans le dépôt Console). Une société
 * suspendue est bloquée à chaque requête (App\Http\Middleware\
 * EnsureCompanyNotSuspended), plus aucun traitement nocturne, plus aucun
 * appel IA — jamais seulement au login.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('activated_at');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('suspended_at');
        });
    }
};
