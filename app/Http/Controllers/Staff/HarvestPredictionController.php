<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AgriculturalLand;
use App\Models\HarvestRecord;
use App\Services\HarvestPredictionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HarvestPredictionController extends Controller
{
    public function __construct(
        private readonly HarvestPredictionService $predictionService
    ) {}

    public function index(Request $request): View
    {
        $forecast = $this->predictionService->getVillageHarvestForecast();

        // Parameter simulasi kalkulator (default atau dari query form)
        $simCommodity = (string) $request->query('commodity_name', 'Padi');
        $simArea      = (float) $request->query('area_hectares', 1.5);
        $simWeather   = (string) $request->query('weather_condition', 'Normal');
        $simStatus    = (string) $request->query('plant_status', 'sehat');

        $simulation = $this->predictionService->calculateEstimate(
            $simCommodity,
            max(0.01, $simArea),
            $simWeather,
            $simStatus
        );

        $activeLands = AgriculturalLand::where('plant_status', '!=', 'panen_selesai')
            ->orderBy('land_code')
            ->get();

        return view('staff.pertanian.prediksi', [
            'forecast'       => $forecast,
            'simulation'     => $simulation,
            'activeLands'    => $activeLands,
            'commodities'    => array_keys(HarvestPredictionService::DEFAULT_PRODUCTIVITY),
            'weatherOptions' => array_keys(HarvestPredictionService::WEATHER_FACTORS),
            'statusOptions'  => AgriculturalLand::STATUSES,
        ]);
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'agricultural_land_id' => ['nullable', 'exists:agricultural_lands,id'],
            'commodity_name'       => ['required', 'string', 'max:100'],
            'seed_variety'         => ['nullable', 'string', 'max:100'],
            'harvest_date'         => ['required', 'date'],
            'area_hectares'        => ['required', 'numeric', 'min:0.01'],
            'yield_ton'            => ['required', 'numeric', 'min:0.01'],
            'weather_condition'    => ['required', 'string', 'max:60'],
            'mark_land_completed'  => ['nullable', 'boolean'],
            'notes'                => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['productivity_ton_per_ha'] = round(
            (float) $validated['yield_ton'] / (float) $validated['area_hectares'],
            2
        );

        $record = HarvestRecord::create($validated);

        if (!empty($validated['agricultural_land_id']) && $request->boolean('mark_land_completed')) {
            AgriculturalLand::where('id', $validated['agricultural_land_id'])
                ->update(['plant_status' => 'panen_selesai']);
        }

        return redirect()
            ->route('staff.pertanian.prediksi')
            ->with('success', "Realisasi panen {$record->commodity_name} ({$record->yield_ton} Ton) berhasil dicatat.");
    }
}