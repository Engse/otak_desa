<?php

namespace App\Http\Controllers\Staff\Kesehatan;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\Resident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicalRecordController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $visitFrom = trim((string) $request->query('visit_from', ''));
        $visitTo = trim((string) $request->query('visit_to', ''));

        $records = MedicalRecord::query()
            ->with(['resident'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('chief_complaint', 'like', "%{$q}%")
                        ->orWhere('diagnosis', 'like', "%{$q}%")
                        ->orWhere('examiner_name', 'like', "%{$q}%")
                        ->orWhereHas('resident', function ($res) use ($q) {
                            $res->where('name', 'like', "%{$q}%")
                                ->orWhere('demo_id', 'like', "%{$q}%");
                        });
                });
            })
            ->when(
                preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitFrom) === 1,
                fn ($query) => $query->whereDate('visit_date', '>=', $visitFrom)
            )
            ->when(
                preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitTo) === 1,
                fn ($query) => $query->whereDate('visit_date', '<=', $visitTo)
            )
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => MedicalRecord::count(),
            'this_month' => MedicalRecord::whereYear('visit_date', now()->year)
                ->whereMonth('visit_date', now()->month)
                ->count(),
            'unique_patients' => MedicalRecord::distinct('resident_id')->count('resident_id'),
            'today' => MedicalRecord::whereDate('visit_date', now()->toDateString())->count(),
        ];

        $residents = Resident::active()
            ->orderBy('name')
            ->get(['id', 'name', 'demo_id', 'birth_date', 'dusun']);

        return view('staff.kesehatan.rekam-medis.index', [
            'records' => $records,
            'stats' => $stats,
            'residents' => $residents,
            'filters' => [
                'q' => $q,
                'visit_from' => $visitFrom,
                'visit_to' => $visitTo,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'resident_id' => ['required', 'exists:residents,id'],
            'visit_date' => ['required', 'date'],
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'vital_signs' => ['nullable', 'string', 'max:255'],
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment' => ['nullable', 'string', 'max:2000'],
            'prescription' => ['nullable', 'string', 'max:2000'],
            'examiner_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        MedicalRecord::create($validated);

        return redirect()
            ->route('staff.kesehatan.rekam-medis.index')
            ->with('success', 'Data rekam medis warga berhasil disimpan.');
    }

    public function update(Request $request, MedicalRecord $medicalRecord): RedirectResponse
    {
        $validated = $request->validate([
            'resident_id' => ['required', 'exists:residents,id'],
            'visit_date' => ['required', 'date'],
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'vital_signs' => ['nullable', 'string', 'max:255'],
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment' => ['nullable', 'string', 'max:2000'],
            'prescription' => ['nullable', 'string', 'max:2000'],
            'examiner_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $medicalRecord->update($validated);

        return redirect()
            ->route('staff.kesehatan.rekam-medis.index')
            ->with('success', 'Data rekam medis warga berhasil diperbarui.');
    }

    public function destroy(MedicalRecord $medicalRecord): RedirectResponse
    {
        $medicalRecord->delete();

        return redirect()
            ->route('staff.kesehatan.rekam-medis.index')
            ->with('success', 'Data rekam medis warga berhasil dihapus.');
    }
}