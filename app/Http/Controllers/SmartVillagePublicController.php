<?php

namespace App\Http\Controllers;

use App\Models\AgriculturalLand;
use App\Models\EnvironmentalReport;
use App\Models\FarmerGroup;
use App\Models\WasteBankAccount;
use App\Models\WasteDeposit;
use App\Services\AgricultureService;
use App\Services\CommodityPriceService;
use App\Services\HarvestPredictionService;
use App\Services\WasteEnvironmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SmartVillagePublicController extends Controller
{
    public function agriculture(
        AgricultureService $agricultureService,
        HarvestPredictionService $predictionService
    ): View {
        $stats = $agricultureService->getOverviewStats();
        $forecast = $predictionService->getVillageHarvestForecast();

        $activeLands = AgriculturalLand::with('farmerGroup')
            ->where('plant_status', '!=', 'panen_selesai')
            ->orderBy('estimated_harvest_date')
            ->get();

        $farmerGroups = FarmerGroup::withCount('lands')->orderBy('name')->get();

        return view('warga.smart-village.pertanian', [
            'stats'        => $stats,
            'forecast'     => $forecast,
            'activeLands'  => $activeLands,
            'farmerGroups' => $farmerGroups,
        ]);
    }

    public function commodities(CommodityPriceService $priceService): View
    {
        $dashboard = $priceService->getDashboardData();

        return view('warga.smart-village.komoditas', [
            'commodities' => $dashboard['commodities'],
            'upCount'     => $dashboard['up_count'],
            'downCount'   => $dashboard['down_count'],
            'stableCount' => $dashboard['stable_count'],
            'chartSeries' => $dashboard['chart_series'],
        ]);
    }

    public function environment(Request $request, WasteEnvironmentService $wasteService): View
    {
        $stats = $wasteService->getOverviewStats();

        $searchedAccount = null;
        $accountQuery = trim((string) $request->query('no_rekening', ''));
        if ($accountQuery !== '') {
            $searchedAccount = WasteBankAccount::with(['deposits' => fn ($q) => $q->limit(8)])
                ->where('account_number', $accountQuery)
                ->orWhere('holder_name', 'like', "%{$accountQuery}%")
                ->first();
        }

        $recentReports = EnvironmentalReport::latest()->limit(6)->get();

        return view('warga.smart-village.lingkungan', [
            'stats'           => $stats,
            'categories'      => WasteDeposit::CATEGORIES,
            'issueTypes'      => EnvironmentalReport::ISSUE_TYPES,
            'recentReports'   => $recentReports,
            'accountQuery'    => $accountQuery,
            'searchedAccount' => $searchedAccount,
        ]);
    }

    public function storeEnvironmentReport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reporter_name'   => ['required', 'string', 'max:150'],
            'reporter_phone'  => ['nullable', 'string', 'max:30'],
            'dusun'           => ['required', 'string', 'max:100'],
            'location_detail' => ['required', 'string', 'max:255'],
            'issue_type'      => ['required', Rule::in(array_keys(EnvironmentalReport::ISSUE_TYPES))],
            'description'     => ['required', 'string', 'max:1500'],
            'photo'           => ['nullable', 'image', 'max:3072'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('environmental-reports', 'public');
        }

        $report = EnvironmentalReport::create([
            'report_number'   => EnvironmentalReport::nextReportNumber(),
            'reporter_name'   => $validated['reporter_name'],
            'reporter_phone'  => $validated['reporter_phone'] ?? null,
            'dusun'           => $validated['dusun'],
            'location_detail' => $validated['location_detail'],
            'issue_type'      => $validated['issue_type'],
            'description'     => $validated['description'],
            'photo_path'      => $photoPath,
            'status'          => 'dilaporkan',
        ]);

        return redirect()
            ->route('warga.lingkungan')
            ->with('success', "Terima kasih! Laporan lingkungan Anda tercatat dengan nomor tiket {$report->report_number}.");
    }
}