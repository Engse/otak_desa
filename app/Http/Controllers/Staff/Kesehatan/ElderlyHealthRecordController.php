<?php

namespace App\Http\Controllers\Staff\Kesehatan;

use App\Http\Controllers\Controller;
use App\Models\ElderlyHealthRecord;
use App\Models\PosyanduService;
use App\Models\Resident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ElderlyHealthRecordController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $posyanduId = trim((string) $request->query('posyandu_service_id', ''));
        $risk = trim((string) $request->query('risk', ''));

        $records = ElderlyHealthRecord::query()
            ->with(['resident', 'posyanduService'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('complaints', 'like', "%{$q}%")
                        ->orWhereHas('resident', function ($res) use ($q) {
                            $res->where('name', 'like', "%{$q}%")
                                ->orWhere('demo_id', 'like', "%{$q}%");
                        });
                });
            })
            ->when(
                ctype_digit($posyanduId) && $posyanduId !== '',
                fn ($query) => $query->where('posyandu_service_id', (int) $posyanduId)
            )
            ->when($risk === 'high_sugar', fn ($query) => $query->where('blood_sugar', '>=', 140))
            ->when($risk === 'high_cholesterol', fn ($query) => $query->where('cholesterol', '>=', 200))
            ->when($risk === 'high_uric_acid', fn ($query) => $query->where('uric_acid', '>=', 7.0))
            ->orderByDesc('checkup_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $highBpCount = ElderlyHealthRecord::whereNotNull('blood_pressure')
            ->pluck('blood_pressure')
            ->filter(function (string $bp) {
                $parts = explode('/', $bp);
                $systolic = (int) ($parts[0] ?? 0);
                $diastolic = (int) ($parts[1] ?? 0);

                return $systolic >= 140 || $diastolic >= 90;
            })
            ->count();

        $stats = [
            'total' => ElderlyHealthRecord::count(),
            'high_bp' => $highBpCount,
            'high_sugar' => ElderlyHealthRecord::where('blood_sugar', '>=', 140)->count(),
            'high_cholesterol' => ElderlyHealthRecord::where('cholesterol', '>=', 200)->count(),
        ];

        $residents = Resident::active()
            ->orderBy('name')
            ->get(['id', 'name', 'demo_id', 'birth_date', 'dusun']);

        $posyanduServices = PosyanduService::orderByDesc('service_date')
            ->get(['id', 'title', 'service_date']);

        return view('staff.kesehatan.lansia.index', [
            'records' => $records,
            'stats' => $stats,
            'residents' => $residents,
            'posyanduServices' => $posyanduServices,
            'filters' => [
                'q' => $q,
                'posyandu_service_id' => $posyanduId,
                'risk' => $risk,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'resident_id' => ['required', 'exists:residents,id'],
            'posyandu_service_id' => ['nullable', 'exists:posyandu_services,id'],
            'checkup_date' => ['required', 'date'],
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'blood_sugar' => ['nullable', 'numeric', 'min:20', 'max:1000'],
            'cholesterol' => ['nullable', 'numeric', 'min:50', 'max:1000'],
            'uric_acid' => ['nullable', 'numeric', 'min:1', 'max:30'],
            'complaints' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        ElderlyHealthRecord::create($validated);

        return redirect()
            ->route('staff.kesehatan.lansia.index')
            ->with('success', 'Data pemeriksaan kesehatan lansia berhasil dicatat.');
    }

    public function update(Request $request, ElderlyHealthRecord $elderlyHealthRecord): RedirectResponse
    {
        $validated = $request->validate([
            'resident_id' => ['required', 'exists:residents,id'],
            'posyandu_service_id' => ['nullable', 'exists:posyandu_services,id'],
            'checkup_date' => ['required', 'date'],
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'blood_sugar' => ['nullable', 'numeric', 'min:20', 'max:1000'],
            'cholesterol' => ['nullable', 'numeric', 'min:50', 'max:1000'],
            'uric_acid' => ['nullable', 'numeric', 'min:1', 'max:30'],
            'complaints' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $elderlyHealthRecord->update($validated);

        return redirect()
            ->route('staff.kesehatan.lansia.index')
            ->with('success', 'Data kesehatan lansia berhasil diperbarui.');
    }

    public function destroy(ElderlyHealthRecord $elderlyHealthRecord): RedirectResponse
    {
        $elderlyHealthRecord->delete();

        return redirect()
            ->route('staff.kesehatan.lansia.index')
            ->with('success', 'Data kesehatan lansia berhasil dihapus.');
    }
}