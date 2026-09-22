<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Restricts every query on a scoped model to rows belonging to the
 * currently authenticated user's company.
 *
 * CRITICAL: a bug in this class is a cross-company data leak. Any change
 * here must be reviewed with that risk explicitly in mind (see CLAUDE.md).
 */
class CompanyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        // Artisan commands (migrate, db:seed, queue workers, …) run outside
        // any authenticated HTTP/session context, so applying the scope
        // there would silently return empty results instead of the rows a
        // command expects. We skip it in that context, except during the
        // automated test suite (APP_ENV=testing runs through the console
        // too) so this scope stays covered by tests. Seeders/commands that
        // create scoped rows must set `company_id` explicitly themselves.
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        if (auth()->check() && auth()->user()->company_id) {
            $builder->where($model->getTable().'.company_id', auth()->user()->company_id);
        }
    }
}
