<?php

namespace Tests\Feature\Executive;

use App\Models\Company;
use App\Services\Executive\Support\ExecutiveSummaryCacheVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutiveSummaryCacheVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_version_defaults_to_one_when_never_bumped(): void
    {
        $company = Company::factory()->create();

        $this->assertSame(1, app(ExecutiveSummaryCacheVersion::class)->version($company->id));
    }

    public function test_invalider_increments_the_version_and_is_scoped_per_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $cacheVersion = app(ExecutiveSummaryCacheVersion::class);

        $cacheVersion->invalider($companyA->id);
        $cacheVersion->invalider($companyA->id);

        $this->assertSame(3, $cacheVersion->version($companyA->id));
        $this->assertSame(1, $cacheVersion->version($companyB->id), 'Bumping one company must not affect another.');
    }
}
