<?php

use App\Enums\DataImportStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `activated_at` — when a company genuinely started using the platform, as
 * distinct from the historical data it may have imported (which predates
 * that date, on purpose — it's the "before the platform" reference period
 * business plan §15's ROI feature needs). Set at the end of a company's
 * first successful import (see App\Jobs\ProcessDataImport); backfilled here
 * for already-seeded/existing companies from their own first successful
 * `data_imports` row, falling back to `companies.created_at` if none exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dateTime('activated_at')->nullable()->after('plan');
        });

        $companies = DB::table('companies')->select('id', 'created_at')->get();

        foreach ($companies as $company) {
            $premierImportReussi = DB::table('data_imports')
                ->where('company_id', $company->id)
                ->where('statut', DataImportStatus::Termine->value)
                ->orderBy('updated_at')
                ->value('updated_at');

            DB::table('companies')
                ->where('id', $company->id)
                ->update(['activated_at' => $premierImportReussi ?? $company->created_at]);
        }
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('activated_at');
        });
    }
};
