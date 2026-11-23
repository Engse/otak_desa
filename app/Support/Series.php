<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Utilitas deret waktu bulanan (agnostik database: agregasi dilakukan di PHP). */
class Series
{
    /** @return array<int, Carbon> awal bulan, urut lama -> baru, berakhir di bulan ini */
    public static function months(int $count): array
    {
        $months = [];
        $cursor = now()->startOfMonth()->subMonths($count - 1);

        for ($i = 0; $i < $count; $i++) {
            $months[] = $cursor->copy();
            $cursor->addMonth();
        }

        return $months;
    }

    /**
     * @param  iterable<int, mixed>  $dates  nilai tanggal (Carbon/string/null)
     * @param  array<int, Carbon>  $months
     * @return array<int, int> jumlah kejadian per bulan
     */
    public static function countByMonth(iterable $dates, array $months): array
    {
        $counts = array_fill(0, count($months), 0);
        $index = [];
        foreach ($months as $i => $month) {
            $index[$month->format('Y-m')] = $i;
        }

        foreach ($dates as $date) {
            if (! $date) {
                continue;
            }
            $key = ($date instanceof CarbonInterface ? $date : Carbon::parse($date))->format('Y-m');
            if (isset($index[$key])) {
                $counts[$index[$key]]++;
            }
        }

        return $counts;
    }

    /** @param  array<int, Carbon>  $months */
    public static function labels(array $months): array
    {
        return array_map(fn (Carbon $m) => $m->translatedFormat('M Y'), $months);
    }

    /**
     * Regresi linear sederhana (least squares) untuk perkiraan beberapa periode ke depan.
     *
     * @param  array<int, int|float>  $values
     * @return array<int, float>
     */
    public static function forecast(array $values, int $ahead = 3): array
    {
        $n = count($values);

        if ($n < 3) {
            return array_fill(0, $ahead, $n ? (float) end($values) : 0.0);
        }

        $sumX = $sumY = $sumXY = $sumXX = 0.0;
        foreach (array_values($values) as $x => $y) {
            $sumX += $x;
            $sumY += $y;
            $sumXY += $x * $y;
            $sumXX += $x * $x;
        }

        $denominator = $n * $sumXX - $sumX * $sumX;
        $slope = $denominator != 0.0 ? ($n * $sumXY - $sumX * $sumY) / $denominator : 0.0;
        $intercept = ($sumY - $slope * $sumX) / $n;

        $out = [];
        for ($i = 0; $i < $ahead; $i++) {
            // Half-even (seperti round() Python) agar hasilnya identik dengan python/desa_ds/series.py
            $out[] = round(max(0.0, $intercept + $slope * ($n + $i)), 1, PHP_ROUND_HALF_EVEN);
        }

        return $out;
    }

    /**
     * Residual terhadap garis tren Theil-Sen (median kemiringan antar pasangan titik).
     * Tahan pencilan, sehingga deret yang memang sedang naik/turun tidak dianggap anomali.
     *
     * @param  array<int, int|float>  $values
     * @return array<int, float>
     */
    public static function detrend(array $values): array
    {
        $y = array_values(array_map('floatval', $values));
        $n = count($y);

        if ($n < 2) {
            return $y;
        }

        $slopes = [];
        for ($i = 0; $i < $n - 1; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $slopes[] = ($y[$j] - $y[$i]) / ($j - $i);
            }
        }
        $slope = self::median($slopes);

        $offsets = [];
        foreach ($y as $i => $value) {
            $offsets[] = $value - $slope * $i;
        }
        $intercept = self::median($offsets);

        $residuals = [];
        foreach ($y as $i => $value) {
            $residuals[] = $value - ($intercept + $slope * $i);
        }

        return $residuals;
    }

    /**
     * Deteksi anomali: z-score atas residual setelah detrending (Theil-Sen).
     * Mengembalikan indeks yang |z| >= ambang beserta nilai ASLI-nya.
     *
     * @param  array<int, int|float>  $values
     * @return array<int, array{index:int,value:float,z:float}>
     */
    public static function anomalies(array $values, float $threshold = 1.5): array
    {
        $values = array_values($values);
        $n = count($values);

        if ($n < 4) {
            return [];
        }

        $residuals = self::detrend($values);
        $mean = array_sum($residuals) / $n;
        $std = sqrt(array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $residuals)) / $n);

        if ($std < 0.0001) {
            return [];
        }

        $out = [];
        foreach ($residuals as $i => $residual) {
            $z = ($residual - $mean) / $std;
            if (abs($z) >= $threshold) {
                $out[] = ['index' => $i, 'value' => (float) $values[$i], 'z' => round($z, 2)];
            }
        }

        return $out;
    }

    /** @param  array<int, float>  $values */
    private static function median(array $values): float
    {
        sort($values);
        $count = count($values);
        $mid = intdiv($count, 2);

        return $count % 2 ? (float) $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
    }
}
