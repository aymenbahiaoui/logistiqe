<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the lifecycle columns App\Services\Alerts\AlertEngine needs to
 * dedup/reopen/resolve alerts and to support the user actions
 * (App\Http\Controllers\AlertController), plus the `alert_history` audit
 * trail table.
 *
 * `premiere_detection_le` / `derniere_detection_le` are nullable to keep
 * this migration backfill-safe for any pre-existing `alerts` rows (there are
 * none in production yet, but the columns are nullable defensively) —
 * App\Services\Alerts\AlertEngine always sets both going forward, on every
 * create/update/reopen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alerts', function (Blueprint $table) {
            $table->dateTime('premiere_detection_le')->nullable()->after('statut');
            $table->dateTime('derniere_detection_le')->nullable()->after('premiere_detection_le');
            $table->text('motif_ignoree')->nullable()->after('derniere_detection_le');
            // Date (not datetime): "reportee jusqu'au" is a calendar-day
            // deferral, matching `echeance`'s own date-only granularity.
            $table->date('reportee_jusqu_au')->nullable()->after('motif_ignoree');
            // Snapshot of the last AlertCandidate::$donnees logged for this
            // alert, used by AlertEngine to detect a "meaningful" change
            // between two runs (see its docblock) rather than spamming
            // alert_history with no-op nightly updates.
            $table->json('derniere_donnees')->nullable()->after('reportee_jusqu_au');
        });

        Schema::create('alert_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_id')->constrained('alerts')->cascadeOnDelete();
            // creee|mise_a_jour|resolue_automatiquement|marquee_traitee|ignoree|reportee|reouverte
            $table->string('evenement');
            $table->json('donnees')->nullable();
            $table->dateTime('survenu_le');
            // Null for automatic AlertEngine transitions, set for a
            // user-triggered action (App\Http\Controllers\AlertController).
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['alert_id', 'survenu_le']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_history');

        Schema::table('alerts', function (Blueprint $table) {
            $table->dropColumn([
                'premiere_detection_le',
                'derniere_detection_le',
                'motif_ignoree',
                'reportee_jusqu_au',
                'derniere_donnees',
            ]);
        });
    }
};
