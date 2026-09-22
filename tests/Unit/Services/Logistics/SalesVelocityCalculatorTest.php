<?php

namespace Tests\Unit\Services\Logistics;

use App\Services\Logistics\Confidence;
use App\Services\Logistics\SalesVelocityCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SalesVelocityCalculatorTest extends TestCase
{
    private DateTimeImmutable $today;

    private SalesVelocityCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->today = new DateTimeImmutable('2026-01-31');
        $this->calculator = new SalesVelocityCalculator();
    }

    public function test_brand_new_product_with_no_sales_history_returns_zero_velocity_with_low_confidence(): void
    {
        $result = $this->calculator->calculer([], $this->today);

        $this->assertNull($result->perDay7);
        $this->assertNull($result->perDay30);
        $this->assertNull($result->perDay90);
        $this->assertSame(0.0, $result->vitesseRetenue);
        $this->assertSame(Confidence::Faible, $result->confidence);
        $this->assertStringContainsString('nouveau', $result->explication);
    }

    public function test_short_history_is_degraded_and_excludes_zero_sales_days_from_the_average(): void
    {
        $faits = [
            ['date' => $this->today->modify('-9 days'), 'quantite' => 5.0],
            ['date' => $this->today->modify('-5 days'), 'quantite' => 20.0],
            ['date' => $this->today->modify('-1 days'), 'quantite' => 10.0],
        ];

        $result = $this->calculator->calculer($faits, $this->today);

        // History spans 10 calendar days (9 days ago to today, inclusive) — degraded.
        $this->assertSame(Confidence::Faible, $result->confidence);
        $this->assertStringContainsString('provisoire', $result->explication);
        $this->assertStringContainsString('exclus', $result->explication);

        // 30/90-day windows haven't had enough calendar time to even be attempted.
        $this->assertNull($result->perDay30);
        $this->assertNull($result->perDay90);

        // 7-day window: only day-1 (10) and day-5 (20) fall within it; the
        // zero-activity-day exclusion policy averages over the 2 active
        // days only, not over 7 calendar days.
        $this->assertEqualsWithDelta(15.0, $result->perDay7, 0.0001);

        // Recency-weighted blend over the 3 active days (zero days excluded).
        $this->assertEqualsWithDelta(12.11, $result->vitesseRetenue, 0.01);
    }

    public function test_very_young_product_has_no_meaningful_window_figures_yet(): void
    {
        // Only 3 calendar days of history: not even the 7-day window can be
        // attempted. This must be null (not enough calendar time), distinct
        // from a window that was computed and came out to 0.
        $faits = [
            ['date' => $this->today->modify('-2 days'), 'quantite' => 4.0],
            ['date' => $this->today->modify('-1 days'), 'quantite' => 4.0],
            ['date' => $this->today, 'quantite' => 4.0],
        ];

        $result = $this->calculator->calculer($faits, $this->today);

        $this->assertNull($result->perDay7);
        $this->assertNull($result->perDay30);
        $this->assertNull($result->perDay90);
        $this->assertEqualsWithDelta(4.0, $result->vitesseRetenue, 0.0001);
        $this->assertSame(Confidence::Faible, $result->confidence);
    }

    public function test_nominal_case_with_thirty_to_ninety_days_counts_zero_sales_days_as_real_data(): void
    {
        // 40 days of history (non-degraded), sales only every other day
        // (4.0 units) and an explicit zero on the days in between. Because
        // history is >= 30 days, zero-sales days must stay in the
        // denominator: perDay7 must come out to 16/7 (sum over 7 calendar
        // days), not 16/4 (sum over the 4 active days only).
        $faits = [];
        for ($i = 0; $i < 40; $i++) {
            $faits[] = ['date' => $this->today->modify("-{$i} days"), 'quantite' => $i % 2 === 0 ? 4.0 : 0.0];
        }

        $result = $this->calculator->calculer($faits, $this->today);

        $this->assertEqualsWithDelta(16 / 7, $result->perDay7, 0.0001);
        $this->assertEqualsWithDelta(2.0, $result->perDay30, 0.0001);
        $this->assertNull($result->perDay90, 'Only 40 days of history: the 90-day window has not elapsed yet.');

        // Sanity bounds on the blended figure rather than an exact value:
        // the underlying pattern averages 2.0/day either way, so the
        // recency-weighted blend should land close to that.
        $this->assertGreaterThan(1.5, $result->vitesseRetenue);
        $this->assertLessThan(3.0, $result->vitesseRetenue);

        $this->assertSame(Confidence::Moyenne, $result->confidence);
        $this->assertStringContainsString('fiable', $result->explication);
    }

    public function test_full_ninety_day_history_computes_all_windows_with_high_confidence(): void
    {
        $faits = [];
        for ($i = 0; $i < 100; $i++) {
            $faits[] = ['date' => $this->today->modify("-{$i} days"), 'quantite' => 3.0];
        }

        $result = $this->calculator->calculer($faits, $this->today);

        $this->assertEqualsWithDelta(3.0, $result->perDay7, 0.0001);
        $this->assertEqualsWithDelta(3.0, $result->perDay30, 0.0001);
        $this->assertEqualsWithDelta(3.0, $result->perDay90, 0.0001);
        $this->assertEqualsWithDelta(3.0, $result->vitesseRetenue, 0.0001);
        $this->assertSame(Confidence::Elevee, $result->confidence);
    }

    public function test_seasonal_pattern_blended_velocity_reflects_recent_trend_more_than_old_trend(): void
    {
        // First (oldest) 45 days at a slow pace, most recent 45 days at a
        // much faster pace — a step-change / seasonal pattern.
        $faits = [];
        for ($i = 0; $i < 90; $i++) {
            $daysAgo = 89 - $i;
            $quantite = $daysAgo < 45 ? 5.0 : 1.0; // most recent 45 days = 5.0/day
            $faits[] = ['date' => $this->today->modify("-{$daysAgo} days"), 'quantite' => $quantite];
        }

        $result = $this->calculator->calculer($faits, $this->today);

        // The flat 90-day average is pulled down by the old slow period.
        $this->assertEqualsWithDelta(3.0, $result->perDay90, 0.0001);
        $this->assertEqualsWithDelta(5.0, $result->perDay7, 0.0001);
        $this->assertEqualsWithDelta(5.0, $result->perDay30, 0.0001);

        // The recency-weighted blend should sit much closer to the recent
        // (5.0) regime than to the flat 90-day average (3.0), because the
        // exponential decay makes the 45+ day-old slow period nearly
        // weightless.
        $this->assertGreaterThan(4.9, $result->vitesseRetenue);
        $this->assertLessThanOrEqual(5.0, $result->vitesseRetenue);
    }
}
