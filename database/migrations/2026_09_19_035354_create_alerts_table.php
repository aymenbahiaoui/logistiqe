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
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('agent_emetteur');
            // Plain string column (cast to the AlertLevel PHP enum at the
            // model level) rather than a DB-level enum, for portability.
            $table->string('niveau');
            // Polymorphic relation to whichever entity the alert concerns
            // (a StockItem for a low-stock alert, a Delivery for an
            // overdue-delivery alert, etc.).
            $table->nullableMorphs('alertable');
            $table->string('titre');
            $table->text('explication');
            $table->text('action_recommandee')->nullable();
            $table->date('echeance')->nullable();
            // Plain string column (cast to the AlertStatus PHP enum at the
            // model level) rather than a DB-level enum, for portability.
            $table->string('statut')->default('ouverte');
            $table->timestamps();

            $table->index(['company_id', 'statut']);
            $table->index(['company_id', 'niveau']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
