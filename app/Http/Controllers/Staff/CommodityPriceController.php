<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Commodity;
use App\Models\CommodityPriceHistory;
use App\Services\CommodityPriceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommodityPriceController extends Controller
{
    public function __construct(
        private readonly CommodityPriceService $priceService
    ) {}

    public function index(): View
    {
        $dashboard = $this->priceService->getDashboardData();

        return view('staff.komoditas.index', [
            'commodities' => $dashboard['commodities'],
            'upCount'     => $dashboard['up_count'],
            'downCount'   => $dashboard['down_count'],
            'stableCount' => $dashboard['stable_count'],
            'chartSeries' => $dashboard['chart_series'],
            'categories'  => Commodity::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'category'      => ['required', Rule::in(array_keys(Commodity::CATEGORIES))],
            'unit'          => ['required', 'string', 'max:30'],
            'current_price' => ['required', 'numeric', 'min:100'],
            'market_source' => ['required', 'string', 'max:150'],
        ]);

        $slug = Str::slug($validated['name']);
        if (Commodity::where('slug', $slug)->exists()) {
            $slug .= '-' . now()->format('His');
        }

        $commodity = Commodity::create([
            'name'            => $validated['name'],
            'slug'            => $slug,
            'category'        => $validated['category'],
            'unit'            => $validated['unit'],
            'current_price'   => $validated['current_price'],
            'previous_price'  => $validated['current_price'],
            'trend'           => 'stable',
            'change_percent'  => 0,
            'market_source'   => $validated['market_source'],
            'last_updated_at' => now(),
        ]);

        CommodityPriceHistory::create([
            'commodity_id'  => $commodity->id,
            'price'         => $commodity->current_price,
            'recorded_date' => now()->toDateString(),
            'updated_by'    => $request->user()?->id,
            'notes'         => 'Harga awal komoditas terdaftar',
        ]);

        return back()->with('success', "Komoditas {$commodity->name} berhasil ditambahkan.");
    }

    public function updatePrice(Request $request, Commodity $commodity): RedirectResponse
    {
        $validated = $request->validate([
            'current_price' => ['required', 'numeric', 'min:100'],
            'recorded_date' => ['required', 'date'],
            'market_source' => ['nullable', 'string', 'max:150'],
            'notes'         => ['nullable', 'string', 'max:255'],
        ]);

        $this->priceService->updatePrice(
            $commodity,
            (float) $validated['current_price'],
            $validated['recorded_date'],
            $request->user()?->id,
            $validated['notes'] ?? null,
            $validated['market_source'] ?? null
        );

        return back()->with('success', "Harga {$commodity->name} berhasil diperbarui menjadi Rp " . number_format((float) $validated['current_price'], 0, ',', '.'));
    }
}