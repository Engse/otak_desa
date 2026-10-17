<?php

namespace Tests\Unit;

use App\Support\Series;
use PHPUnit\Framework\TestCase;

class SeriesTest extends TestCase
{
    public function test_linear_forecast_extends_a_perfect_trend(): void
    {
        $this->assertSame([7.0, 8.0, 9.0], Series::forecast([1, 2, 3, 4, 5, 6], 3));
    }

    public function test_forecast_never_goes_below_zero_and_handles_short_series(): void
    {
        $this->assertSame([0.0, 0.0], Series::forecast([6, 4, 2], 2));
        $this->assertSame([5.0, 5.0], Series::forecast([5], 2));
        $this->assertSame([0.0], Series::forecast([], 1));
    }

    public function test_outlier_is_detected_by_zscore(): void
    {
        $anomalies = Series::anomalies([5, 5, 5, 5, 5, 30]);

        $this->assertCount(1, $anomalies);
        $this->assertSame(5, $anomalies[0]['index']);
        $this->assertGreaterThan(1.5, $anomalies[0]['z']);
    }

    public function test_a_steady_trend_is_not_an_anomaly(): void
    {
        $this->assertSame([], Series::anomalies([1, 2, 3, 4, 5, 6, 7, 8]));
        $this->assertSame([], Series::anomalies([8, 7, 6, 5, 4, 3, 2, 1]));
    }

    public function test_a_spike_on_top_of_a_trend_is_detected(): void
    {
        $anomalies = Series::anomalies([2, 3, 4, 5, 6, 7, 8, 30]);

        $this->assertCount(1, $anomalies);
        $this->assertSame(7, $anomalies[0]['index']);
        $this->assertSame(30.0, $anomalies[0]['value']);
    }

    public function test_detrend_returns_zero_residuals_for_a_perfect_line(): void
    {
        foreach (Series::detrend([3, 5, 7, 9, 11]) as $residual) {
            $this->assertEqualsWithDelta(0.0, $residual, 1e-9);
        }
    }

    public function test_constant_or_tiny_series_have_no_anomalies(): void
    {
        $this->assertSame([], Series::anomalies([4, 4, 4, 4, 4]));
        $this->assertSame([], Series::anomalies([1, 100]));
    }

    public function test_count_by_month_buckets_dates(): void
    {
        $months = Series::months(3);
        $dates = [now()->startOfMonth()->addDay(), now()->startOfMonth()->addDays(2), now()->subMonth()->startOfMonth()->addDay(), now()->subYears(2), null];

        $this->assertSame([0, 1, 2], Series::countByMonth($dates, $months));
        $this->assertCount(3, Series::labels($months));
    }
}
