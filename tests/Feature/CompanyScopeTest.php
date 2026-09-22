<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Concerns\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CompanyScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A minimal, test-only table/model demonstrating BelongsToCompany /
        // CompanyScope in isolation, without depending on a real business
        // model that doesn't exist yet (Prompt 3/4 territory).
        Schema::create('scope_demo_items', function ($table) {
            $table->id();
            $table->foreignId('company_id')->constrained();
            $table->string('name');
            $table->timestamps();
        });
    }

    /**
     * A cross-company data leak here would be a critical bug (see CLAUDE.md
     * and the comments on CompanyScope/BelongsToCompany).
     */
    public function test_global_scope_prevents_cross_company_reads(): void
    {
        $companyA = Company::create(['name' => 'Atlas Distribution', 'plan' => 'essential']);
        $companyB = Company::create(['name' => 'Sahara Logistics', 'plan' => 'essential']);

        ScopeDemoItem::create(['company_id' => $companyA->id, 'name' => 'Item A']);
        ScopeDemoItem::create(['company_id' => $companyB->id, 'name' => 'Item B']);

        $userA = User::factory()->create(['company_id' => $companyA->id, 'role' => 'owner']);

        $this->actingAs($userA);

        $items = ScopeDemoItem::all();

        $this->assertCount(1, $items);
        $this->assertSame('Item A', $items->first()->name);
        $this->assertTrue($items->every(fn ($item) => $item->company_id === $companyA->id));
    }
}

class ScopeDemoItem extends Model
{
    use BelongsToCompany;

    protected $table = 'scope_demo_items';

    protected $fillable = ['company_id', 'name'];
}
