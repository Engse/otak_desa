<?php

namespace App\Http\Controllers\Staff\Kesehatan;

use App\Http\Controllers\Controller;
use App\Models\ChildGrowthRecord;
use App\Models\PosyanduService;
use App\Models\Resident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChildGrowthRecordController extends Controller
{
    public const NUTRITION_STATUSES = [
        'normal' => 'Normal (Gizi Baik)',
        'risiko_stunting' => 'Risiko Stunting',
        'stunting' => 'Stunting',
        'gizi_kurang' => 'Gizi Kurang',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('nutrition_status', ''));
        $posyanduId = trim((string) $request->query('posyandu_service_id', ''));

        $records = ChildGrowthRecord::query()
            ->with(['resident', 'posyanduService'])
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('resident', function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('demo_id', 'like', "%{$q}%");
                });
            })
            ->when(
                array_key_exists($status, self::NUTRITION_STATUSES),
                fn ($query) => $query->where('nutrition_status', $status)
            )
            ->when(
                ctype_digit($posyanduId) && $posyanduId !== '',
                fn ($query) => $query->where('posyandu_service_id', (int) $posyanduId)
            )
            ->orderByDesc('checkup_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => ChildGrowthRecord::count(),
            'normal' => ChildGrowthRecord::where('nutrition_status', 'normal')->count(),
            'risiko_stunting' => ChildGrowthRecord::where('nutrition_status', 'risiko_stunting')->count(),
            'stunting' => ChildGrowthRecord::where('nutrition_status', 'stunting')->count(),
            'gizi_kurang' => ChildGrowthRecord::where('nutrition_status', 'gizi_kurang')->count(),
        ];

        $residents = Resident::active()
            ->orderBy('name')
            ->get(['id', 'name', 'demo_id', 'birth_date', 'dusun']);

        $posyanduServices = PosyanduService::orderByDesc('service_date')
            ->get(['id', 'title', 'service_date']);

        return view('staff.kesehatan.tumbuh-kembang.index', [
            'records' => $records,
            'stats' => $stats,
            'nutritionStatuses' => self::NUTRITION_STATUSES,
            'residents' => $residents,
            'posyanduServices' => $posyanduServices,
            'filters' => [
                'q' => $q,
                'nutrition_status' => $status,
                'posyandu_service_id' => $posyanduId,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'resident_id' => ['required', 'exists:residents,id'],
            'posyandu_service_id' => ['nullable', 'exists:posyandu_services,id'],
            'checkup_date' => ['required', 'date'],
            'age_months' => ['required', 'integer', 'min:0', 'max:72'],
            'weight_kg' => ['required', 'numeric', 'min:1', 'max:50'],
            'height_cm' => ['required', 'numeric', 'min:30', 'max:150'],
            'head_circumference_cm' => ['nullable', 'numeric', 'min:20', 'max:70'],
            'upper_arm_circumference_cm' => ['nullable', 'numeric', 'min:5', 'max:40'],
            'nutrition_status' => ['required', 'in:normal,risiko_stunting,stunting,gizi_kurang'],
            'immunization_given' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        ChildGrowthRecord::create($validated);

        return redirect()
            ->route('staff.kesehatan.tumbuh-kembang.index')
            ->with('success', 'Data pemeriksaan tumbuh kembang anak berhasil dicatat.');
    }

    public function update(Request $request, ChildGrowthRecord $childGrowthRecord): RedirectResponse
    {
        $validated = $request->validate([
            'resident_id' => ['required', 'exists:residents,id'],
            'posyandu_service_id' => ['nullable', 'exists:posyandu_services,id'],
            'checkup_date' => ['required', 'date'],
            'age_months' => ['required', 'integer', 'min:0', 'max:72'],
            'weight_kg' => ['required', 'numeric', 'min:1', 'max:50'],
            'height_cm' => ['required', 'numeric', 'min:30', 'max:150'],
            'head_circumference_cm' => ['nullable', 'numeric', 'min:20', 'max:70'],
            'upper_arm_circumference_cm' => ['nullable', 'numeric', 'min:5', 'max:40'],
            'nutrition_status' => ['required', 'in:normal,risiko_stunting,stunting,gizi_kurang'],
            'immunization_given' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $childGrowthRecord->update($validated);

        return redirect()
            ->route('staff.kesehatan.tumbuh-kembang.index')
            ->with('success', 'Data tumbuh kembang anak berhasil diperbarui.');
    }

    public function destroy(ChildGrowthRecord $childGrowthRecord): RedirectResponse
    {
        $childGrowthRecord->delete();

        return redirect()
            ->route('staff.kesehatan.tumbuh-kembang.index')
            ->with('success', 'Data tumbuh kembang anak berhasil dihapus.');
    }
}