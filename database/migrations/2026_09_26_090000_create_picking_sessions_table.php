<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picking_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('preparateur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('zone_principale_id')->nullable()->constrained('storage_zones')->nullOnDelete();
            $table->dateTime('debut');
            $table->dateTime('fin')->nullable();
            $table->unsignedInteger('nombre_lignes')->nullable();
            $table->decimal('nombre_unites', 12, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picking_sessions');
    }
};
