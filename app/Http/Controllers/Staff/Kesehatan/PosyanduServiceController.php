<?php

namespace App\Http\Controllers\Staff\Kesehatan;

use App\Http\Controllers\Controller;
use App\Models\PosyanduService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosyanduServiceController extends Controller
{
    public const SERVICE_TYPES = [
        'balita' => 'Posyandu Balita & Imunisasi',
        'ibu_hamil' => 'Kelas Ibu Hamil',
        'lansia' => 'Posyandu Lansia',
        'umum' => 'Pelayanan Kesehatan Umum',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('service_type', ''));
        $period = trim((string) $request->query('period', ''));

        $services = PosyanduService::query()
            ->withCount(['childGrowthRecords', 'elderlyHealthRecords'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('location', 'like', "%{$q}%");
                });
            })
            ->when(array_key_exists($type, self::SERVICE_TYPES), fn ($query) => $query->where('service_type', $type))
            ->when($period === 'upcoming', fn ($query) => $query->whereDate('service_date', '>=', now()->toDateString()))
            ->when($period === 'past', fn ($query) => $query->whereDate('service_date', '<', now()->toDateString()))
            ->orderByDesc('service_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => PosyanduService::count(),
            'upcoming' => PosyanduService::whereDate('service_date', '>=', now()->toDateString())->count(),
            'this_month' => PosyanduService::whereYear('service_date', now()->year)
                ->whereMonth('service_date', now()->month)
                ->count(),
            'balita_count' => PosyanduService::where('service_type', 'balita')->count(),
        ];

        return view('staff.kesehatan.posyandu.index', [
            'services' => $services,
            'stats' => $stats,
            'serviceTypes' => self::SERVICE_TYPES,
            'filters' => [
                'q' => $q,
                'service_type' => $type,
                'period' => $period,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'service_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'in:balita,ibu_hamil,lansia,umum'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        PosyanduService::create($validated);

        return redirect()
            ->route('staff.kesehatan.posyandu.index')
            ->with('success', 'Jadwal & kegiatan Pelayanan Posyandu berhasil ditambahkan.');
    }

    public function update(Request $request, PosyanduService $posyanduService): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'service_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'in:balita,ibu_hamil,lansia,umum'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $posyanduService->update($validated);

        return redirect()
            ->route('staff.kesehatan.posyandu.index')
            ->with('success', 'Data Pelayanan Posyandu berhasil diperbarui.');
    }

    public function destroy(PosyanduService $posyanduService): RedirectResponse
    {
        $posyanduService->delete();

        return redirect()
            ->route('staff.kesehatan.posyandu.index')
            ->with('success', 'Data Pelayanan Posyandu berhasil dihapus.');
    }
}