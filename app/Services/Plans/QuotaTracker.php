<?php

namespace App\Services\Plans;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\DataImport;
use App\Models\NarrativeUsageLog;
use App\Models\Product;
use App\Services\Plans\Results\QuotaResult;
use Carbon\CarbonImmutable;

/**
 * Quantitative usage limits per Prompt 16 ("nombre de produits, imports par
 * mois, appels IA"). Every count is a cheap, real-time query against
 * already-existing tables — no dedicated counter column, nothing to keep in
 * sync: products against the company's live row count, imports and AI calls
 * against their trailing calendar-month window (AI calls reuse
 * `narrative_usage_logs`, written by App\Services\Narrative\NarrativeUsageLogger
 * — no new table for Prompt 16 at all).
 *
 * Never deletes or touches existing data — only new creation/generation
 * actions consult these results (see ProductController::store,
 * DataImportController::store, NarrativeService::generer). A downgraded
 * plan simply means fewer NEW products/imports/AI calls are allowed from
 * here on; nothing already created is affected.
 */
final class QuotaTracker
{
    public function produits(int $companyId): QuotaResult
    {
        $utilise = Product::where('company_id', $companyId)->count();

        return new QuotaResult($utilise, $this->plan($companyId)->limiteProduits(), 'produits enregistrés');
    }

    public function importsCeMois(int $companyId): QuotaResult
    {
        $utilise = DataImport::where('company_id', $companyId)
            ->where('created_at', '>=', $this->debutDuMois())
            ->count();

        return new QuotaResult($utilise, $this->plan($companyId)->limiteImportsParMois(), 'imports ce mois-ci');
    }

    public function appelsIaCeMois(int $companyId): QuotaResult
    {
        $utilise = NarrativeUsageLog::where('company_id', $companyId)
            ->where('succes', true)
            ->where('created_at', '>=', $this->debutDuMois())
            ->count();

        return new QuotaResult($utilise, $this->plan($companyId)->limiteAppelsIaParMois(), 'appels IA ce mois-ci');
    }

    private function plan(int $companyId): Plan
    {
        return Company::findOrFail($companyId)->plan;
    }

    private function debutDuMois(): CarbonImmutable
    {
        return CarbonImmutable::now()->startOfMonth();
    }
}
