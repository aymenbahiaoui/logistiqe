<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('data_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('fichier');
            $table->string('type');
            $table->json('mapping_colonnes');
            $table->integer('lignes_ok')->default(0);
            $table->integer('lignes_ko')->default(0);
            // Plain string column (cast to the DataImportStatus PHP enum at
            // the model level) rather than a DB-level enum, for
            // portability across database engines.
            $table->string('statut');
            $table->timestamps();

            $table->index(['company_id', 'statut']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_imports');
    }
};
