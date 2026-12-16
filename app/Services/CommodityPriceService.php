<?php

namespace App\Services;

use App\Models\Commodity;
use App\Models\CommodityPriceHistory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CommodityPriceService
{
    public function updatePrice(
        Commodity $commodity,
        float $newPrice,
        ?string $recordedDate = null,
        ?int $userId = null,
        ?string $notes = null,
        ?string $marketSource = null
    ): Commodity {
        return DB::transaction(function () use ($commodity, $newPrice, $recordedDate, $userId, $notes, $marketSource) {
            $date = $recordedDate ? Carbon::parse($recordedDate)->toDateString() : now()->toDateString();
            $previousPrice = (float) $commodity->current_price;

            $diff = $newPrice - $previousPrice;
            $trend = match (true) {
                $diff > 0 => 'up',
                $diff < 0 => 'down',
                default   => 'stable',
            };

            $changePercent = $previousPrice > 0
                ? round(($diff / $previousPrice) * 100, 2)
                : 0.0;

            $commodity->update([
                'previous_price'  => $previousPrice,
                'current_price'   => $newPrice,
                'trend'           => $trend,
                'change_percent'  => $changePercent,
                'market_source'   => $marketSource ?: $commodity->market_source,
                'last_updated_at' => now(),
            ]);

            CommodityPriceHistory::updateOrCreate(
                [
                    'commodity_id'  => $commodity->id,
                    'recorded_date' => $date,
                ],
                [
                    'price'      => $newPrice,
                    'updated_by' => $userId,
                    'notes'      => $notes ?: 'Pembaruan harga harian',
                ]
            );

            return $commodity->fresh();
        });
    }

    public function getDashboardData(): array
    {
        $commodities = Commodity::with(['histories' => fn ($q) => $q->orderBy('recorded_date')->limit(14)])
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $chartSeries = $commodities->map(function (Commodity $c) {
            return [
                'id'     => $c->id,
                'name'   => $c->name,
                'unit'   => $c->unit,
                'labels' => $c->histories->map(fn ($h) => $h->recorded_date->format('d M'))->values(),
                'prices' => $c->histories->pluck('price')->values(),
            ];
        });

        return [
            'commodities'  => $commodities,
            'up_count'     => $commodities->where('trend', 'up')->count(),
            'down_count'   => $commodities->where('trend', 'down')->count(),
            'stable_count' => $commodities->where('trend', 'stable')->count(),
            'chart_series' => $chartSeries,
        ];
    }
}