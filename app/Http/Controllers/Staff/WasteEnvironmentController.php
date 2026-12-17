<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\EnvironmentalReport;
use App\Models\WasteBankAccount;
use App\Models\WasteDeposit;
use App\Models\WasteSchedule;
use App\Services\WasteEnvironmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WasteEnvironmentController extends Controller
{
    public function __construct(
        private readonly WasteEnvironmentService $wasteService
    ) {}

    public function index(): View
    {
        $stats = $this->wasteService->getOverviewStats();

        $accounts = WasteBankAccount::orderByDesc('total_weight_kg')->paginate(10, ['*'], 'nasabah_page');
        $recentDeposits = WasteDeposit::with(['account', 'recorder'])
            ->latest('deposit_date')
            ->latest('id')
            ->limit(10)
            ->get();
        $reports = EnvironmentalReport::with('handler')->latest()->paginate(10, ['*'], 'laporan_page');
        $schedules = WasteSchedule::orderBy('id')->get();

        return view('staff.lingkungan.index', [
            'stats'          => $stats,
            'accounts'       => $accounts,
            'allAccounts'    => WasteBankAccount::where('is_active', true)->orderBy('holder_name')->get(),
            'recentDeposits' => $recentDeposits,
            'reports'        => $reports,
            'schedules'      => $schedules,
            'categories'     => WasteDeposit::CATEGORIES,
            'reportStatuses' => EnvironmentalReport::STATUSES,
        ]);
    }

    public function showAccount(WasteBankAccount $account): View
    {
        $account->load(['deposits.recorder', 'family']);

        return view('staff.lingkungan.nasabah', [
            'account'    => $account,
            'categories' => WasteDeposit::CATEGORIES,
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holder_name' => ['required', 'string', 'max:150'],
            'dusun'       => ['required', 'string', 'max:100'],
            'rt'          => ['nullable', 'string', 'max:5'],
            'rw'          => ['nullable', 'string', 'max:5'],
            'phone'       => ['nullable', 'string', 'max:30'],
        ]);

        $validated['account_number'] = WasteBankAccount::nextAccountNumber();
        $validated['is_active'] = true;

        $account = WasteBankAccount::create($validated);

        return back()->with('success', "Rekening Bank Sampah {$account->account_number} ({$account->holder_name}) berhasil dibuat.");
    }

    public function storeDeposit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'waste_bank_account_id' => ['required', 'exists:waste_bank_accounts,id'],
            'deposit_date'          => ['required', 'date'],
            'waste_category'        => ['required', Rule::in(array_keys(WasteDeposit::CATEGORIES))],
            'weight_kg'             => ['required', 'numeric', 'min:0.1', 'max:5000'],
            'notes'                 => ['nullable', 'string', 'max:255'],
        ]);

        $account = WasteBankAccount::findOrFail($validated['waste_bank_account_id']);

        $deposit = $this->wasteService->recordDeposit(
            $account,
            $validated['waste_category'],
            (float) $validated['weight_kg'],
            $validated['deposit_date'],
            $request->user()?->id,
            $validated['notes'] ?? null
        );

        return back()->with(
            'success',
            "Setoran {$deposit->weight_kg} kg dicatat untuk {$account->holder_name} (+{$deposit->points_earned} poin / Rp " . number_format($deposit->total_value, 0, ',', '.') . ').'
        );
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'area_name'    => ['required', 'string', 'max:150'],
            'day_of_week'  => ['required', 'string', 'max:50'],
            'time_slot'    => ['required', 'string', 'max:60'],
            'waste_type'   => ['required', 'string', 'max:100'],
            'officer_name' => ['required', 'string', 'max:120'],
            'vehicle_info' => ['nullable', 'string', 'max:100'],
        ]);

        $validated['is_active'] = true;
        WasteSchedule::create($validated);

        return back()->with('success', 'Jadwal pengangkutan sampah baru berhasil ditambahkan.');
    }

    public function updateReportStatus(Request $request, EnvironmentalReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'status'      => ['required', Rule::in(array_keys(EnvironmentalReport::STATUSES))],
            'staff_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->update([
            'status'      => $validated['status'],
            'staff_notes' => $validated['staff_notes'] ?? $report->staff_notes,
            'handled_by' => $request->user()?->id,
            'resolved_at' => $validated['status'] === 'selesai' ? now() : $report->resolved_at,
        ]);

        return back()->with('success', "Status laporan {$report->report_number} diperbarui menjadi {$report->status_label}.");
    }
}