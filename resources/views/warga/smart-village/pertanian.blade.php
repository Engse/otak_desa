@extends('layouts.warga', [
    'title' => 'Pertanian & Proyeksi Pangan Desa',
    'breadcrumbs' => [['Smart Village', null]],
    'seo' => [
        'title' => 'Pertanian & Proyeksi Pangan Desa',
        'description' => 'Transparansi data lahan tanam aktif, estimasi masa panen komoditas lokal, proyeksi hasil panen, dan direktori Kelompok Tani (Poktan) Desa Penambangan.',
    ],
])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-8">
    {{-- Hero Header --}}
    <div class="bg-emerald-800 rounded-xl p-6 sm:p-8 text-white border border-emerald-700">
        <div class="flex items-start gap-4">
            <span class="w-11 h-11 rounded-lg bg-white/10 border border-white/15 flex items-center justify-center flex-shrink-0">
                <i data-lucide="sprout" class="w-5 h-5 text-emerald-100"></i>
            </span>
            <div>
                <h2 class="text-2xl font-bold">Informasi Pertanian &amp; Proyeksi Panen Desa</h2>
                <p class="text-emerald-100 text-sm font-normal mt-1.5 max-w-2xl">
                    Data lahan tanam aktif, perkiraan waktu panen, dan daftar kelompok tani Desa Penambangan.
                </p>
            </div>
        </div>
    </div>

    {{-- Statistik Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Lahan Aktif</span>
            <p class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">{{ number_format($stats['total_area_hectares'], 2, ',', '.') }} <span class="text-sm font-normal text-slate-500">Ha</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1 tabular-nums">{{ $stats['total_lands'] }} petak sawah &amp; kebun</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-500">Proyeksi Hasil Panen</span>
            <p class="text-2xl font-bold text-emerald-700 mt-2 tabular-nums">{{ number_format($forecast['total_projected_ton'], 2, ',', '.') }} <span class="text-sm font-normal text-slate-500">Ton</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Perkiraan total panen musim ini</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-500">Lahan Siap Panen</span>
            <p class="text-2xl font-bold text-amber-600 mt-2 tabular-nums">{{ $stats['ready_to_harvest_count'] }} <span class="text-sm font-normal text-slate-500">Petak</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Segera memasuki masa panen</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-500">Kelompok Tani</span>
            <p class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">{{ $stats['farmer_groups_count'] }} <span class="text-sm font-normal text-slate-500">Poktan</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1 tabular-nums">{{ $stats['total_farmers'] }} petani aktif</p>
        </div>
    </div>

    {{-- Grafik Proyeksi & Rekap Komoditas --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800">Proyeksi Panen 6 Bulan Ke Depan (Ton)</h2>
            <p class="text-xs font-medium text-slate-500 mt-0.5 mb-4">Perkiraan pasokan hasil panen warga per bulan.</p>
            <div class="relative h-64">
                <canvas id="publicHarvestChart" role="img" aria-label="Grafik Proyeksi Panen 6 Bulan Ke Depan"></canvas>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-semibold text-slate-800 mb-4">Perkiraan Hasil per Komoditas</h2>
            <div class="space-y-3">
                @forelse($forecast['by_commodity'] as $item)
                    <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-2">
                        <div>
                            <div class="text-sm font-semibold text-slate-800">{{ $item['commodity'] }}</div>
                            <div class="text-xs font-medium text-slate-500 tabular-nums">Luas tanam {{ number_format($item['total_area'], 2, ',', '.') }} Ha</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-semibold tabular-nums whitespace-nowrap">
                            {{ number_format($item['estimated_yield_ton'], 2, ',', '.') }} Ton
                        </span>
                    </div>
                @empty
                    <p class="text-sm font-normal text-slate-500">Belum ada estimasi produksi komoditas.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Jadwal Estimasi Panen Lahan Aktif --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-200/80">
            <h2 class="text-base font-semibold text-slate-800">Jadwal Perkiraan Panen</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm font-normal text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs font-medium uppercase">
                    <tr>
                        <th class="px-5 py-3">Komoditas &amp; Varietas</th>
                        <th class="px-5 py-3">Lokasi Dusun / Poktan</th>
                        <th class="px-5 py-3">Luas Lahan</th>
                        <th class="px-5 py-3">Perkiraan Panen</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($activeLands as $land)
                        <tr>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-800">{{ $land->commodity_name }}</div>
                                <div class="text-xs font-medium text-slate-500">Varietas: {{ $land->seed_variety ?: '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-800">{{ $land->dusun }}</div>
                                <div class="text-xs font-medium text-slate-500">{{ $land->farmerGroup?->name ?? 'Petani Mandiri' }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-medium tabular-nums">{{ number_format($land->area_hectares, 2, ',', '.') }} Ha</td>
                            <td class="px-5 py-3.5 font-medium text-emerald-700 tabular-nums">{{ $land->estimated_harvest_date?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ $land->status_label }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada lahan tanam aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Direktori Kelompok Tani --}}
    <div>
        <h2 class="text-base font-semibold text-slate-800 mb-3">Kelompok Tani (Poktan) Desa</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @forelse($farmerGroups as $fg)
                <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-medium">{{ $fg->dusun }}</span>
                        <span class="text-xs font-medium text-slate-500 tabular-nums">{{ $fg->member_count }} Anggota</span>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900">{{ $fg->name }}</h3>
                    <p class="text-xs font-medium text-slate-600 mt-1">Ketua: <strong class="font-semibold">{{ $fg->leader_name }}</strong></p>
                    @if($fg->notes)
                        <p class="text-xs font-normal text-slate-500 mt-2">{{ $fg->notes }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm font-normal text-slate-500 md:col-span-3">Belum ada data kelompok tani.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    (function () {
        function initHarvestChart() {
            if (!window.Chart) { return; }
            const ctx = document.getElementById('publicHarvestChart');
            if (!ctx) { return; }

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: {{ \Illuminate\Support\Js::from($forecast['monthly_chart']['labels']) }},
                    datasets: [{
                        label: 'Proyeksi Hasil Panen (Ton)',
                        data: {{ \Illuminate\Support\Js::from($forecast['monthly_chart']['values']) }},
                        backgroundColor: 'rgba(5, 150, 105, 0.85)',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initHarvestChart);
        } else {
            initHarvestChart();
        }
    })();
</script>
@endpush