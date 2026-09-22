<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds the validation-report column populated by RowValidator once the
     * column mapping is confirmed (Imports/Review step). Nullable: a fresh
     * import row created at upload time has no report yet.
     */
    public function up(): void
    {
        Schema::table('data_imports', function (Blueprint $table) {
            $table->json('rapport')->nullable()->after('mapping_colonnes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_imports', function (Blueprint $table) {
            $table->dropColumn('rapport');
        });
    }
};
