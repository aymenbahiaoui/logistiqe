<?php

namespace Tests\Unit\Services\Transport;

use App\Models\Company;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Services\Transport\RouteOrderManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteOrderManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_swaps_a_line_with_its_next_sibling_only(): void
    {
        $company = Company::factory()->create();
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);
        $first = DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 1]);
        $second = DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 2]);

        app(RouteOrderManager::class)->move($first, 1);

        $this->assertSame(2, $first->fresh()->ordre);
        $this->assertSame(1, $second->fresh()->ordre);
    }

    public function test_it_keeps_the_first_line_in_place_when_moved_up(): void
    {
        $company = Company::factory()->create();
        $delivery = Delivery::factory()->create(['company_id' => $company->id]);
        $first = DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 1]);
        DeliveryLine::factory()->create(['company_id' => $company->id, 'delivery_id' => $delivery->id, 'ordre' => 2]);

        app(RouteOrderManager::class)->move($first, -1);

        $this->assertSame(1, $first->fresh()->ordre);
    }
}
