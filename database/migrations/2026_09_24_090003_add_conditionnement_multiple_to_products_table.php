<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Packaging multiple (colis/palette) a product must be ordered in — e.g. a
 * product sold by the unit but only ever supplied in boxes of 24. Nullable:
 * most products have no such constraint, and
 * App\Services\Achats\ConditionnementRounder simply leaves the quantity
 * untouched when it's null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('conditionnement_multiple', 12, 3)->nullable()->after('unite');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('conditionnement_multiple');
        });
    }
};
