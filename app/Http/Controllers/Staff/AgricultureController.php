<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AgriculturalLand;
use App\Models\AgriculturalLog;
use App\Models\FarmerGroup;
use App\Services\AgricultureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AgricultureController extends Controller
{
    public function __construct(
        private readonly AgricultureService $agricultureService
    ) {}

    public function index(Request $request): View
    {
        $stats = $this->agricultureService->getOverviewStats();

        $query = AgriculturalLand::with('farmerGroup')->latest();

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('land_code', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('commodity_name', 'like', "%{$search}%")
                  ->orWhere('dusun', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('plant_status', $status);
        }

        if ($dusun = $request->query('dusun')) {
            $query->where('dusun', $dusun);
        }

        $lands = $query->paginate(10)->withQueryString();
        $farmerGroups = FarmerGroup::withCount('lands')->orderBy('name')->get();

        return view('staff.pertanian.index', [
            'stats'        => $stats,
            'lands'        => $lands,
            'farmerGroups' => $farmerGroups,
            'statuses'     => AgriculturalLand::STATUSES,
            'nextLandCode' => AgriculturalLand::nextLandCode(),
        ]);
    }

    public function storeLand(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'farmer_group_id'        => ['nullable', 'exists:farmer_groups,id'],
            'owner_name'             => ['required', 'string', 'max:150'],
            'dusun'                  => ['required', 'string', 'max:100'],
            'area_hectares'          => ['required', 'numeric', 'min:0.01', 'max:500'],
            'commodity_name'         => ['required', 'string', 'max:100'],
            'seed_variety'           => ['nullable', 'string', 'max:100'],
            'planting_date'          => ['required', 'date'],
            'estimated_harvest_date' => ['required', 'date', 'after_or_equal:planting_date'],
            'plant_status'           => ['required', Rule::in(array_keys(AgriculturalLand::STATUSES))],
            'irrigation_type'        => ['required', 'string', 'max:60'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['land_code'] = AgriculturalLand::nextLandCode();

        $land = AgriculturalLand::create($validated);

        return redirect()
            ->route('staff.pertanian.index')
            ->with('success', "Data lahan {$land->land_code} ({$land->commodity_name}) berhasil ditambahkan.");
    }

    public function show(AgriculturalLand $land): View
    {
        $land->load(['farmerGroup', 'logs.recorder', 'harvestRecords']);

        return view('staff.pertanian.show', [
            'land'          => $land,
            'statuses'      => AgriculturalLand::STATUSES,
            'activityTypes' => AgriculturalLog::ACTIVITY_TYPES,
        ]);
    }

    public function updateStatus(Request $request, AgriculturalLand $land): RedirectResponse
    {
        $validated = $request->validate([
            'plant_status'           => ['required', Rule::in(array_keys(AgriculturalLand::STATUSES))],
            'estimated_harvest_date' => ['nullable', 'date'],
            'notes'                  => ['nullable', 'string', 'max:1000'],
        ]);

        $land->update($validated);

        return back()->with('success', 'Status kondisi tanaman berhasil diperbarui.');
    }

    public function storeLog(Request $request, AgriculturalLand $land): RedirectResponse
    {
        $validated = $request->validate([
            'activity_type' => ['required', Rule::in(array_keys(AgriculturalLog::ACTIVITY_TYPES))],
            'activity_date' => ['required', 'date'],
            'material_used' => ['nullable', 'string', 'max:255'],
            'cost'          => ['nullable', 'numeric', 'min:0'],
            'notes'         => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['agricultural_land_id'] = $land->id;
        $validated['recorded_by'] = $request->user()?->id;

        AgriculturalLog::create($validated);

        return back()->with('success', 'Log aktivitas pertanian berhasil dicatat.');
    }

    public function storeFarmerGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:150'],
            'leader_name'  => ['required', 'string', 'max:150'],
            'dusun'        => ['required', 'string', 'max:100'],
            'member_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'phone'        => ['nullable', 'string', 'max:30'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ]);

        FarmerGroup::create($validated);

        return back()->with('success', 'Kelompok Tani baru berhasil ditambahkan.');
    }
}