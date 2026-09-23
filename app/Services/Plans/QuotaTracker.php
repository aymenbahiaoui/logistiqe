<?php

namespace App\Services\Plans;

use App\Enums\Plan;
use App\Models\Company;
use App\Models\CompanyQuotaOverride;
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

        return new QuotaResult($utilise, $this->limite($companyId, CompanyQuotaOverride::TYPE_PRODUITS, fn (Plan $p) => $p->limiteProduits()), 'produits enregistrés');
    }

    public function importsCeMois(int $companyId): QuotaResult
    {
        $utilise = DataImport::where('company_id', $companyId)
            ->where('created_at', '>=', $this->debutDuMois())
            ->count();

        return new QuotaResult($utilise, $this->limite($companyId, CompanyQuotaOverride::TYPE_IMPORTS_PAR_MOIS, fn (Plan $p) => $p->limiteImportsParMois()), 'imports ce mois-ci');
    }

    public function appelsIaCeMois(int $companyId): QuotaResult
    {
        $utilise = NarrativeUsageLog::where('company_id', $companyId)
            ->where('succes', true)
            ->where('created_at', '>=', $this->debutDuMois())
            ->count();

        return new QuotaResult($utilise, $this->limite($companyId, CompanyQuotaOverride::TYPE_APPELS_IA_PAR_MOIS, fn (Plan $p) => $p->limiteAppelsIaParMois()), 'appels IA ce mois-ci');
    }

    private function plan(int $companyId): Plan
    {
        return Company::findOrFail($companyId)->plan;
    }

    /**
     * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
     * a per-company override (App\Models\CompanyQuotaOverride), when one
     * exists for this exact (société, type), always wins — including an
     * explicit `null` (illimité). No row at all falls back to the plan's
     * own default, exactly as before this feature existed.
     */
    private function limite(int $companyId, string $type, \Closure $defautDuPlan): ?int
    {
        $override = CompanyQuotaOverride::where('company_id', $companyId)->where('type', $type)->first();

        if ($override !== null) {
            return $override->limite;
        }

        return $defautDuPlan($this->plan($companyId));
    }

    private function debutDuMois(): CarbonImmutable
    {
        return CarbonImmutable::now()->startOfMonth();
    }
}
