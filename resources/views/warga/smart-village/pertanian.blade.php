@extends('layouts.warga', [
    'title' => 'Pertanian & Proyeksi Pangan Desa',
    'breadcrumbs' => [['Smart Village', null]],
    'seo' => [
        'title' => 'Pertanian & Proyeksi Pangan Desa',
        'description' => 'Transparansi data lahan tanam aktif, estimasi masa panen komoditas lokal, proyeksi hasil panen, dan direktori Kelompok Tani (Poktan) Desa Penambangan.',
    ],
])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
    {{-- Hero Header --}}
    <div class="bg-gradient-to-r from-emerald-700 via-emerald-600 to-teal-700 rounded-3xl p-8 text-white shadow-lg">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold uppercase tracking-wider mb-3">
            <i data-lucide="sprout" class="w-3.5 h-3.5"></i> Smart Village &bull; Ketahanan Pangan
        </span>
        <h2 class="text-2xl sm:text-3xl font-extrabold">Informasi Pertanian &amp; Proyeksi Panen Desa</h2>
        <p class="text-emerald-100 text-sm sm:text-base mt-2 max-w-2xl">
            Transparansi data lahan tanam aktif, estimasi masa panen komoditas lokal, serta direktori Kelompok Tani (Poktan) Desa Penambangan.
        </p>
    </div>

    {{-- Statistik Utama --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase text-slate-400">Total Lahan Aktif</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-2">{{ number_format($stats['total_area_hectares'], 2, ',', '.') }} <span class="text-sm font-normal text-slate-500">Ha</span></p>
            <p class="text-xs text-slate-500 mt-1">Tersebar di {{ $stats['total_lands'] }} petak sawah/kebun</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase text-slate-400">Proyeksi Hasil Panen</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-2">{{ number_format($forecast['total_projected_ton'], 2, ',', '.') }} <span class="text-sm font-normal text-slate-500">Ton</span></p>
            <p class="text-xs text-slate-500 mt-1">Estimasi akumulasi musim berjalan</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase text-slate-400">Lahan Siap Panen</span>
            <p class="text-2xl font-extrabold text-amber-600 mt-2">{{ $stats['ready_to_harvest_count'] }} <span class="text-sm font-normal text-slate-500">Petak</span></p>
            <p class="text-xs text-slate-500 mt-1">Siap pasok kebutuhan pasar desa</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase text-slate-400">Kelompok Tani</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-2">{{ $stats['farmer_groups_count'] }} <span class="text-sm font-normal text-slate-500">Poktan</span></p>
            <p class="text-xs text-slate-500 mt-1">{{ $stats['total_farmers'] }} petani aktif tergabung</p>
        </div>
    </div>

    {{-- Grafik Proyeksi & Rekap Komoditas --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
            <h2 class="font-bold text-slate-800">Grafik Proyeksi Panen 6 Bulan Ke Depan (Ton)</h2>
            <p class="text-xs text-slate-500 mb-4">Membantu warga dan pelaku usaha memantau ketersediaan pasokan pangan desa</p>
            <div class="relative h-64">
                <canvas id="publicHarvestChart" role="img" aria-label="Grafik Proyeksi Panen 6 Bulan Ke Depan"></canvas>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
            <h2 class="font-bold text-slate-800 mb-4">Estimasi Produksi Komoditas</h2>
            <div class="space-y-3">
                @forelse($forecast['by_commodity'] as $item)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                        <div>
                            <div class="font-bold text-slate-800">{{ $item['commodity'] }}</div>
                            <div class="text-xs text-slate-500">Luas tanam {{ number_format($item['total_area'], 2, ',', '.') }} Ha</div>
                        </div>
                        <span class="px-3 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-extrabold">
                            {{ number_format($item['estimated_yield_ton'], 2, ',', '.') }} Ton
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada estimasi produksi komoditas.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Jadwal Estimasi Panen Lahan Aktif --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="font-bold text-slate-800">Jadwal Estimasi Panen Lahan Desa</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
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
                                <div class="font-bold text-slate-800">{{ $land->commodity_name }}</div>
                                <div class="text-xs text-slate-400">Varietas: {{ $land->seed_variety ?: '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-800">{{ $land->dusun }}</div>
                                <div class="text-xs text-slate-500">{{ $land->farmerGroup?->name ?? 'Petani Mandiri' }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-medium">{{ number_format($land->area_hectares, 2, ',', '.') }} Ha</td>
                            <td class="px-5 py-3.5 font-semibold text-emerald-700">{{ $land->estimated_harvest_date?->translatedFormat('d M Y') ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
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
        <h2 class="text-lg font-bold text-slate-800 mb-3">Direktori Kelompok Tani (Poktan) Desa</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @forelse($farmerGroups as $fg)
                <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-xs font-semibold">{{ $fg->dusun }}</span>
                        <span class="text-xs text-slate-400">{{ $fg->member_count }} Anggota</span>
                    </div>
                    <h3 class="font-bold text-slate-900">{{ $fg->name }}</h3>
                    <p class="text-xs text-slate-600 mt-1">Ketua: <strong>{{ $fg->leader_name }}</strong></p>
                    @if($fg->notes)
                        <p class="text-xs text-slate-500 mt-2">{{ $fg->notes }}</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500 md:col-span-3">Belum ada data kelompok tani.</p>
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