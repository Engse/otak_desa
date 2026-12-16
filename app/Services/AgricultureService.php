<?php

namespace App\Services;

use App\Models\AgriculturalLand;
use App\Models\AgriculturalLog;
use App\Models\FarmerGroup;
use Illuminate\Support\Collection;

class AgricultureService
{
    public function getOverviewStats(): array
    {
        $lands = AgriculturalLand::all();

        $activeLands = $lands->where('plant_status', '!=', 'panen_selesai');
        $totalArea = round((float) $activeLands->sum('area_hectares'), 2);
        $readyToHarvestCount = $lands->where('plant_status', 'siap_panen')->count();
        $alertCount = $lands->whereIn('plant_status', ['perlu_perhatian', 'terserang_hama'])->count();
        $farmerGroupsCount = FarmerGroup::count();
        $totalFarmers = (int) FarmerGroup::sum('member_count');

        $byCommodity = $activeLands
            ->groupBy('commodity_name')
            ->map(function (Collection $items, string $commodity) {
                return [
                    'commodity'  => $commodity,
                    'land_count' => $items->count(),
                    'total_area' => round((float) $items->sum('area_hectares'), 2),
                ];
            })
            ->sortByDesc('total_area')
            ->values();

        $byDusun = $activeLands
            ->groupBy('dusun')
            ->map(function (Collection $items, string $dusun) {
                return [
                    'dusun'      => $dusun,
                    'land_count' => $items->count(),
                    'total_area' => round((float) $items->sum('area_hectares'), 2),
                ];
            })
            ->sortByDesc('total_area')
            ->values();

        return [
            'total_lands'            => $activeLands->count(),
            'total_area_hectares'    => $totalArea,
            'ready_to_harvest_count' => $readyToHarvestCount,
            'alert_count'            => $alertCount,
            'farmer_groups_count'    => $farmerGroupsCount,
            'total_farmers'          => $totalFarmers,
            'by_commodity'           => $byCommodity,
            'by_dusun'               => $byDusun,
            'recent_logs'            => AgriculturalLog::with(['land', 'recorder'])
                ->latest('activity_date')
                ->latest('id')
                ->limit(6)
                ->get(),
        ];
    }
}