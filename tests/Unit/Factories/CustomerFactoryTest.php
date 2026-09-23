<?php

namespace Tests\Unit\Factories;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards a real data-quality fix: latitude/longitude must always be set (or
 * unset) TOGETHER — a half-populated coordinate pair is never realistic and
 * would silently defeat any consumer relying on both being present (e.g.
 * App\Services\Transport\DeliveryCostCalculator).
 */
class CustomerFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_latitude_and_longitude_are_always_both_set_or_both_null(): void
    {
        $customers = Customer::factory()->count(100)->make();

        foreach ($customers as $customer) {
            $this->assertSame(
                $customer->latitude === null,
                $customer->longitude === null,
                'Expected latitude and longitude to be set together.',
            );
        }
    }
}
