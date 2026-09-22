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
        Schema::create('narrative_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            // Which Agent Exécutif/Prévision/Stock/... call site requested a
            // narration — e.g. 'executif'. Free string rather than an enum:
            // new agents will be wired onto NarrativeService over time (see
            // Prompt 15's scope), and each is a legitimate new value here.
            $table->string('agent');

            $table->string('modele');

            // Null on a failed/skipped attempt (LLM disabled, timeout,
            // error) — see `succes` below. A billing report sums these
            // only where succes = true.
            $table->unsignedInteger('tokens_entree')->nullable();
            $table->unsignedInteger('tokens_sortie')->nullable();
            $table->unsignedInteger('cout_estime_centimes')->nullable();

            // false covers both a genuine API failure/timeout AND a
            // deliberate skip because the LLM is disabled — either way, the
            // gabarit fallback produced the narration instead.
            $table->boolean('succes');

            $table->timestamps();

            $table->index(['company_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('narrative_usage_logs');
    }
};
