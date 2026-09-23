<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->foreignId('valide_par_user_id')->nullable()->after('nombre_clients_concernes')->constrained('users')->nullOnDelete();
            $table->dateTime('valide_le')->nullable()->after('valide_par_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('valide_par_user_id');
            $table->dropColumn('valide_le');
        });
    }
};
