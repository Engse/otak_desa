<?php

namespace App\Services;

use App\Models\EnvironmentalReport;
use App\Models\WasteBankAccount;
use App\Models\WasteDeposit;
use App\Models\WasteSchedule;
use Illuminate\Support\Facades\DB;

class WasteEnvironmentService
{
    /**
     * Catat setoran sampah baru dan otomatis tambah berat, poin, serta saldo rekening nasabah.
     */
    public function recordDeposit(
        WasteBankAccount $account,
        string $category,
        float $weightKg,
        string $depositDate,
        ?int $recordedBy = null,
        ?string $notes = null
    ): WasteDeposit {
        return DB::transaction(function () use ($account, $category, $weightKg, $depositDate, $recordedBy, $notes) {
            $meta = WasteDeposit::CATEGORIES[$category] ?? ['rate' => 1000, 'points_per_kg' => 5];

            $pricePerKg   = (float) $meta['rate'];
            $totalValue   = round($weightKg * $pricePerKg, 2);
            $pointsEarned = (int) round($weightKg * $meta['points_per_kg']);

            $deposit = WasteDeposit::create([
                'waste_bank_account_id' => $account->id,
                'deposit_date'          => $depositDate,
                'waste_category'        => $category,
                'weight_kg'             => $weightKg,
                'price_per_kg'          => $pricePerKg,
                'total_value'           => $totalValue,
                'points_earned'         => $pointsEarned,
                'recorded_by'           => $recordedBy,
                'notes'                 => $notes,
            ]);

            $account->increment('total_weight_kg', $weightKg);
            $account->increment('points_balance', $pointsEarned);
            $account->increment('cash_balance', $totalValue);

            return $deposit;
        });
    }

    /**
     * Ringkasan statistik Bank Sampah & Dampak Lingkungan Desa.
     */
    public function getOverviewStats(): array
    {
        $totalWeightKg = (float) WasteDeposit::sum('weight_kg');
        $totalCashPaid = (float) WasteDeposit::sum('total_value');
        $activeMembers = WasteBankAccount::where('is_active', true)->count();

        // Estimasi pengurangan emisi CO2 (~1.45 kg CO2e per kg sampah terpilah/daur ulang)
        $estimatedCo2SavedKg = round($totalWeightKg * 1.45, 1);

        $byCategory = collect(WasteDeposit::CATEGORIES)->map(function (array $meta, string $key) {
            $weight = (float) WasteDeposit::where('waste_category', $key)->sum('weight_kg');

            return [
                'key'       => $key,
                'label'     => $meta['label'],
                'weight_kg' => round($weight, 2),
                'rate'      => $meta['rate'],
            ];
        })->values();

        return [
            'total_weight_kg'        => round($totalWeightKg, 2),
            'total_weight_ton'       => round($totalWeightKg / 1000, 3),
            'total_cash_paid'        => $totalCashPaid,
            'active_members'         => $activeMembers,
            'estimated_co2_saved_kg' => $estimatedCo2SavedKg,
            'by_category'            => $byCategory,
            'open_reports_count'     => EnvironmentalReport::whereIn('status', ['dilaporkan', 'diproses'])->count(),
            'resolved_reports_count' => EnvironmentalReport::where('status', 'selesai')->count(),
            'schedules'              => WasteSchedule::where('is_active', true)->get(),
        ];
    }
}