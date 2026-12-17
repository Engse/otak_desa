@extends('layouts.app')

@section('title', 'Buku Tabungan Bank Sampah - ' . $account->holder_name)

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('staff.lingkungan.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline mb-2">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Bank Sampah
        </a>
        <h1 class="text-2xl font-bold text-slate-900">{{ $account->holder_name }}</h1>
        <p class="text-sm text-slate-500">No. Rekening: <span class="font-mono font-semibold text-emerald-700">{{ $account->account_number }}</span> &bull; {{ $account->dusun }} RT {{ $account->rt ?? '-' }}/RW {{ $account->rw ?? '-' }}</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Sampah Disetor</span>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ number_format($account->total_weight_kg, 1, ',', '.') }} Kg</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Akumulasi Poin</span>
            <p class="text-2xl font-bold text-amber-600 mt-2">{{ number_format($account->points_balance) }} Poin</p>
        </div>
        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 text-white p-5 rounded-2xl shadow-sm">
            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-100">Saldo Tabungan</span>
            <p class="text-2xl font-extrabold mt-2">Rp {{ number_format($account->cash_balance, 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="font-bold text-slate-800">Mutasi Setoran Bank Sampah</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Kategori Sampah</th>
                        <th class="px-5 py-3">Berat</th>
                        <th class="px-5 py-3">Tarif/Kg</th>
                        <th class="px-5 py-3">Poin</th>
                        <th class="px-5 py-3 text-right">Nilai Tabungan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($account->deposits as $dep)
                        <tr>
                            <td class="px-5 py-3">{{ $dep->deposit_date->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-800">{{ $dep->category_label }}</div>
                                @if($dep->notes)
                                    <div class="text-xs text-slate-400">{{ $dep->notes }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-medium">{{ number_format($dep->weight_kg, 1, ',', '.') }} kg</td>
                            <td class="px-5 py-3 text-slate-500">Rp {{ number_format($dep->price_per_kg, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-amber-700 font-semibold">+{{ $dep->points_earned }} pts</td>
                            <td class="px-5 py-3 text-right font-bold text-emerald-700">+Rp {{ number_format($dep->total_value, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat setoran pada rekening ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection