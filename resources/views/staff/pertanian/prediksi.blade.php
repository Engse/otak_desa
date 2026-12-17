@extends('layouts.app')

@section('title', 'Prediksi Hasil Panen Desa')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Prediksi & Proyeksi Hasil Panen</h1>
            <p class="text-sm text-slate-500 mt-1">Estimasi produksi pangan desa berbasis data historis panen, luas lahan aktif, dan kondisi lapangan.</p>
        </div>
        <a href="{{ route('staff.pertanian.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Data Lahan</span>
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    {{-- Ringkasan Total Proyeksi --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-emerald-800 text-white p-6 rounded-xl shadow-sm border border-emerald-700">
            <span class="text-xs font-medium uppercase tracking-wider text-emerald-100">Total Proyeksi Panen Aktif</span>
            <p class="text-2xl font-bold mt-2 tabular-nums">{{ number_format($forecast['total_projected_ton'], 2, ',', '.') }} <span class="text-base font-medium">Ton</span></p>
            <p class="text-xs font-medium text-emerald-100 mt-1">Akumulasi seluruh petak lahan yang sedang ditanam</p>
        </div>

        <div class="md:col-span-2 bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <h3 class="text-xs font-medium uppercase tracking-wider text-slate-500 mb-3">Proyeksi Produksi per Komoditas</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($forecast['by_commodity'] as $item)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-100">
                        <div class="text-xs font-medium text-slate-500">{{ $item['commodity'] }}</div>
                        <div class="text-base font-semibold text-slate-900 mt-0.5 tabular-nums">{{ number_format($item['estimated_yield_ton'], 2, ',', '.') }} Ton</div>
                        <div class="text-xs font-medium text-slate-400 tabular-nums">Luas {{ number_format($item['total_area'], 2, ',', '.') }} Ha</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Grafik Proyeksi 6 Bulan & Kalkulator Simulasi --}}
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
        <div class="lg:col-span-3 bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800 mb-1">Grafik Proyeksi Panen 6 Bulan Ke Depan</h2>
            <p class="text-xs font-medium text-slate-500 mb-4">Berdasarkan jadwal estimasi panen masing-masing petak lahan aktif (Ton)</p>
            <div class="h-64">
                <canvas id="harvestForecastChart"></canvas>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800 mb-1">Kalkulator Simulasi Agronomi</h2>
            <p class="text-xs font-medium text-slate-500 mb-4">Hitung estimasi panen berdasarkan luas, cuaca &amp; kesehatan tanaman</p>

            <form method="GET" action="{{ route('staff.pertanian.prediksi') }}" class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Komoditas</label>
                        <select name="commodity_name" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                            @foreach($commodities as $comm)
                                <option value="{{ $comm }}" @selected($simulation['commodity_name'] === $comm)>{{ $comm }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Luas (Ha)</label>
                        <input type="number" step="0.01" min="0.01" name="area_hectares" value="{{ $simulation['area_hectares'] }}"
                               class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kondisi Cuaca</label>
                        <select name="weather_condition" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                            @foreach($weatherOptions as $w)
                                <option value="{{ $w }}" @selected($simulation['weather_condition'] === $w)>{{ $w }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status Tanaman</label>
                        <select name="plant_status" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                            @foreach($statusOptions as $k => $v)
                                @if($k !== 'panen_selesai')
                                    <option value="{{ $k }}" @selected($simulation['plant_status'] === $k)>{{ $v }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="w-full py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-700">Hitung Ulang Estimasi</button>
            </form>

            <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 tabular-nums">
                <div class="text-xs font-medium text-emerald-700">Hasil Estimasi Panen ({{ $simulation['source'] }})</div>
                <div class="text-2xl font-bold text-emerald-900 mt-1">
                    {{ number_format($simulation['estimated_yield_ton'], 2, ',', '.') }} Ton
                    <span class="text-xs font-normal text-emerald-700">({{ number_format($simulation['estimated_yield_kg'], 0, ',', '.') }} kg)</span>
                </div>
                <div class="text-xs font-medium text-emerald-800 mt-1">
                    Rentang: <strong>{{ number_format($simulation['min_yield_ton'], 2, ',', '.') }} &ndash; {{ number_format($simulation['max_yield_ton'], 2, ',', '.') }} Ton</strong>
                    &bull; Produktivitas {{ number_format($simulation['adjusted_productivity'], 2, ',', '.') }} Ton/Ha
                </div>
            </div>
        </div>
    </div>

    {{-- Form Catat Realisasi Panen Aktual --}}
    @if(auth()->user()?->hasPermission('agriculture.manage'))
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800 mb-1">Catat Realisasi Panen Aktual</h2>
            <p class="text-xs font-medium text-slate-500 mb-4">Data panen aktual otomatis memperbarui rata-rata produktivitas historis untuk prediksi berikutnya.</p>
            <form method="POST" action="{{ route('staff.pertanian.panen.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Petak Lahan (Opsional)</label>
                    <select name="agricultural_land_id" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                        <option value="">-- Umum / Non-Kode --</option>
                        @foreach($activeLands as $l)
                            <option value="{{ $l->id }}">{{ $l->land_code }} - {{ $l->commodity_name }} ({{ $l->owner_name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Komoditas *</label>
                    <input type="text" name="commodity_name" value="Padi" required class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Panen *</label>
                    <input type="date" name="harvest_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Cuaca Musim Tanam *</label>
                    <select name="weather_condition" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                        @foreach($weatherOptions as $w)
                            <option value="{{ $w }}">{{ $w }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Luas Dipanen (Ha) *</label>
                    <input type="number" step="0.01" min="0.01" name="area_hectares" required placeholder="1.80" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Total Hasil Panen (Ton) *</label>
                    <input type="number" step="0.01" min="0.01" name="yield_ton" required placeholder="12.24" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div class="sm:col-span-2 flex items-end justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 pb-2">
                        <input type="checkbox" name="mark_land_completed" value="1" class="rounded border-slate-300 text-emerald-600">
                        <span>Tandai status lahan menjadi <strong>Panen Selesai</strong></span>
                    </label>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shrink-0">Simpan Realisasi</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Tabel Riwayat Panen Historis --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="text-base font-semibold text-slate-800">Riwayat Realisasi Panen Desa</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm font-normal text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs font-medium uppercase">
                    <tr>
                        <th class="px-5 py-3">Tanggal Panen</th>
                        <th class="px-5 py-3">Komoditas</th>
                        <th class="px-5 py-3">Luas (Ha)</th>
                        <th class="px-5 py-3">Total Hasil</th>
                        <th class="px-5 py-3">Produktivitas</th>
                        <th class="px-5 py-3">Cuaca</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($forecast['recent_records'] as $rec)
                        <tr>
                            <td class="px-5 py-3 tabular-nums">{{ $rec->harvest_date->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-800">{{ $rec->commodity_name }} <span class="text-xs font-normal text-slate-400">{{ $rec->seed_variety }}</span></td>
                            <td class="px-5 py-3 tabular-nums">{{ number_format($rec->area_hectares, 2, ',', '.') }} Ha</td>
                            <td class="px-5 py-3 font-semibold text-emerald-700 tabular-nums">{{ number_format($rec->yield_ton, 2, ',', '.') }} Ton</td>
                            <td class="px-5 py-3 tabular-nums">{{ number_format($rec->productivity_ton_per_ha, 2, ',', '.') }} Ton/Ha</td>
                            <td class="px-5 py-3 text-slate-500">{{ $rec->weather_condition }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('harvestForecastChart');
    if (!ctx) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($forecast['monthly_chart']['labels']),
            datasets: [{
                label: 'Proyeksi Hasil Panen (Ton)',
                data: @json($forecast['monthly_chart']['values']),
                backgroundColor: 'rgba(5, 150, 105, 0.85)',
                borderRadius: 8,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Ton' } }
            }
        }
    });
});
</script>
@endsection