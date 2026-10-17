{{--
    Rencana vs realisasi anggaran (Modul 5).
    $realizations - koleksi BudgetRealization (with('program')), pakai
    accessor getAchievementPercentAttribute() dari model.
--}}
@extends('layouts.app', ['title' => 'Monitoring Anggaran'])

@section('content')

    <div class="flex gap-2 mb-6">
        <a href="{{ route('staff.monitoring.index') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">Ringkasan</a>
        <a href="{{ route('staff.monitoring.anggaran') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-blue-600 text-white">Anggaran</a>
        <a href="{{ route('staff.monitoring.pembangunan') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">Pembangunan</a>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wide">
                <tr>
                    <th class="text-left px-5 py-3 font-semibold">Program</th>
                    <th class="text-left px-5 py-3 font-semibold">Periode</th>
                    <th class="text-left px-5 py-3 font-semibold">Jenis</th>
                    <th class="text-right px-5 py-3 font-semibold">Rencana</th>
                    <th class="text-right px-5 py-3 font-semibold">Realisasi</th>
                    <th class="text-right px-5 py-3 font-semibold">Capaian</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                @forelse($realizations ?? [] as $realization)
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-700/30">
                        <td class="px-5 py-3.5 font-medium text-gray-800 dark:text-gray-100">{{ $realization->program->name ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-gray-500 dark:text-gray-400">{{ $realization->period_year }}@if($realization->period_month)-{{ str_pad($realization->period_month, 2, '0', STR_PAD_LEFT) }}@endif</td>
                        <td class="px-5 py-3.5 capitalize text-gray-600 dark:text-gray-300">{{ $realization->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}</td>
                        <td class="px-5 py-3.5 text-right text-gray-600 dark:text-gray-300">Rp {{ number_format($realization->planned_amount, 0, ',', '.') }}</td>
                        <td class="px-5 py-3.5 text-right font-medium text-gray-800 dark:text-gray-100">Rp {{ number_format($realization->realized_amount, 0, ',', '.') }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <span class="text-xs font-semibold {{ $realization->achievement_percent >= 90 ? 'text-emerald-600' : ($realization->achievement_percent >= 50 ? 'text-amber-600' : 'text-red-600') }}">
                                {{ $realization->achievement_percent }}%
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-ui.empty-state icon="wallet" title="Belum ada data anggaran" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

@endsection
