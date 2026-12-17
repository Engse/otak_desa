<?php

namespace App\Services;

use App\Models\AgriculturalLand;
use App\Models\HarvestRecord;
use Illuminate\Support\Carbon;

class HarvestPredictionService
{
    /**
     * Referensi produktivitas dasar (Ton/Hektar) jika belum ada riwayat panen komoditas tersebut.
     */
    public const DEFAULT_PRODUCTIVITY = [
        'Padi'            => 6.50,
        'Jagung'          => 7.40,
        'Cabai Rawit'     => 8.80,
        'Bawang Merah'    => 10.20,
        'Kangkung & Sawi' => 11.50,
    ];

    public const WEATHER_FACTORS = [
        'Normal'             => 1.00,
        'Kemarau'            => 0.90,
        'Curah Hujan Tinggi' => 0.88,
    ];

    public const STATUS_FACTORS = [
        'sehat'           => 1.00,
        'siap_panen'      => 1.02,
        'perlu_perhatian' => 0.90,
        'terserang_hama'  => 0.78,
        'panen_selesai'   => 0.00,
    ];

    /**
     * Hitung estimasi panen untuk simulasi kalkulator agronomi.
     */
    public function calculateEstimate(
        string $commodityName,
        float $areaHectares,
        string $weatherCondition = 'Normal',
        string $plantStatus = 'sehat',
        ?float $customProductivity = null
    ): array {
        $historicalAvg = (float) HarvestRecord::where('commodity_name', $commodityName)
            ->avg('productivity_ton_per_ha');

        $baseProductivity = $customProductivity
            ?? ($historicalAvg > 0 ? round($historicalAvg, 2) : (self::DEFAULT_PRODUCTIVITY[$commodityName] ?? 6.00));

        $weatherFactor = self::WEATHER_FACTORS[$weatherCondition] ?? 1.00;
        $statusFactor  = self::STATUS_FACTORS[$plantStatus] ?? 1.00;

        $adjustedProductivity = round($baseProductivity * $weatherFactor * $statusFactor, 2);
        $estimatedYieldTon    = round($areaHectares * $adjustedProductivity, 2);
        $estimatedYieldKg     = round($estimatedYieldTon * 1000, 0);

        // Rentang kepercayaan ±8%
        $minYieldTon = round($estimatedYieldTon * 0.92, 2);
        $maxYieldTon = round($estimatedYieldTon * 1.08, 2);

        return [
            'commodity_name'        => $commodityName,
            'area_hectares'         => $areaHectares,
            'base_productivity'     => $baseProductivity,
            'adjusted_productivity' => $adjustedProductivity,
            'weather_condition'     => $weatherCondition,
            'weather_factor'        => $weatherFactor,
            'plant_status'          => $plantStatus,
            'status_factor'         => $statusFactor,
            'estimated_yield_ton'   => $estimatedYieldTon,
            'estimated_yield_kg'    => $estimatedYieldKg,
            'min_yield_ton'         => $minYieldTon,
            'max_yield_ton'         => $maxYieldTon,
            'source'                => $historicalAvg > 0 ? 'Rata-rata Historis Panen Desa' : 'Standar Agronomi Wilayah',
        ];
    }

    /**
     * Proyeksi hasil panen seluruh lahan aktif desa dalam 6 bulan ke depan + data grafik Chart.js.
     */
    public function getVillageHarvestForecast(): array
    {
        $activeLands = AgriculturalLand::with('farmerGroup')
            ->where('plant_status', '!=', 'panen_selesai')
            ->orderBy('estimated_harvest_date')
            ->get();

        $landForecasts = $activeLands->map(function (AgriculturalLand $land) {
            $calc = $this->calculateEstimate(
                $land->commodity_name,
                (float) $land->area_hectares,
                'Normal',
                $land->plant_status
            );

            return [
                'land'                => $land,
                'estimated_yield_ton' => $calc['estimated_yield_ton'],
                'productivity'        => $calc['adjusted_productivity'],
                'days_remaining'      => max(0, now()->startOfDay()->diffInDays($land->estimated_harvest_date, false)),
            ];
        });

        // Agregasi 6 bulan ke depan untuk Chart.js
        $months = collect();
        for ($i = 0; $i < 6; $i++) {
            $date = now()->startOfMonth()->addMonths($i);
            $key  = $date->format('Y-m');

            $monthYield = $landForecasts
                ->filter(fn ($item) => $item['land']->estimated_harvest_date->format('Y-m') === $key)
                ->sum('estimated_yield_ton');

            $months->push([
                'key'       => $key,
                'label'     => $date->translatedFormat('M Y'),
                'yield_ton' => round((float) $monthYield, 2),
            ]);
        }

        // Rekap per komoditas
        $byCommodity = $landForecasts
            ->groupBy(fn ($item) => $item['land']->commodity_name)
            ->map(function ($items, $commodity) {
                return [
                    'commodity'           => $commodity,
                    'total_area'          => round((float) $items->sum(fn ($i) => $i['land']->area_hectares), 2),
                    'estimated_yield_ton' => round((float) $items->sum('estimated_yield_ton'), 2),
                ];
            })
            ->sortByDesc('estimated_yield_ton')
            ->values();

        return [
            'total_projected_ton' => round((float) $landForecasts->sum('estimated_yield_ton'), 2),
            'land_forecasts'      => $landForecasts,
            'monthly_chart'       => [
                'labels' => $months->pluck('label')->values(),
                'values' => $months->pluck('yield_ton')->values(),
            ],
            'by_commodity'        => $byCommodity,
            'recent_records'      => HarvestRecord::with('land')->latest('harvest_date')->limit(8)->get(),
        ];
    }
}