<?php

namespace App\Models\Concerns;

use App\Models\Scopes\CompanyScope;

/**
 * Ties an Eloquent model to the authenticated user's company: every query
 * is transparently scoped to `company_id`, and new rows are auto-stamped
 * with the current user's company when it isn't already set.
 *
 * CRITICAL: this is the primary multi-tenant data isolation mechanism.
 * A mistake here (e.g. bypassing the scope, forgetting to apply the trait
 * on a model that holds tenant data) is a cross-company data leak — treat
 * any regression here as a critical bug per CLAUDE.md.
 */
trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function ($model) {
            if (! $model->company_id && auth()->check()) {
                $model->company_id = auth()->user()->company_id;
            }
        });
    }
}
