<?php

use App\Enums\DeliveryLineStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns `delivery_lines.statut` — until now a loose, nullable, unvalidated
 * string (see create_delivery_lines_table.php and DemoMoroccanSeeder, which
 * wrote arbitrary 'en_attente'/'livree'/'echouee' values with no validation
 * anywhere) — into a real tracking status backed by App\Enums\
 * DeliveryLineStatus (en_attente|livree|non_livree|reportee), plus a
 * nullable `motif` column required at the application level (see
 * App\Services\Transport\DeliveryLineTracker) whenever the status is
 * non_livree or reportee.
 *
 * The column stays a plain string at the DB level (portability across
 * engines, same convention as `deliveries.statut` — see
 * create_deliveries_table.php's docblock); only the PHP-level enum cast
 * (added on the model) and this one-off data backfill enforce the new
 * three/four-state model. No ->change() call is used (doctrine/dbal is not
 * installed in this project — see composer.json), so the column's
 * nullability/type are left untouched; a `NOT NULL` DEFAULT is unnecessary
 * since every write path (DeliveryPlanner::planifier(),
 * DeliveryLineTracker::marquer()) always sets a concrete enum value.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_lines', function (Blueprint $table) {
            $table->text('motif')->nullable()->after('statut');
        });

        // Backfill: fold the seeder's old free-text values into the new
        // enum's value set so no pre-existing row is left in an
        // unrecognized state. 'echouee' ("failed") maps to 'non_livree'
        // (same real-world outcome); anything null/unknown defaults to the
        // "not yet attempted" state; 'en_attente'/'livree' are unchanged.
        DB::table('delivery_lines')->where('statut', 'echouee')->update([
            'statut' => DeliveryLineStatus::NonLivree->value,
        ]);

        DB::table('delivery_lines')
            ->whereNull('statut')
            ->orWhereNotIn('statut', array_map(fn (DeliveryLineStatus $s) => $s->value, DeliveryLineStatus::cases()))
            ->update(['statut' => DeliveryLineStatus::EnAttente->value]);
    }

    public function down(): void
    {
        Schema::table('delivery_lines', function (Blueprint $table) {
            $table->dropColumn('motif');
        });
    }
};
