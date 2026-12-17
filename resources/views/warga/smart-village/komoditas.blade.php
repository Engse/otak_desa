@extends('layouts.warga', [
    'title' => 'Harga Komoditas Pasar Desa',
    'breadcrumbs' => [['Smart Village', null]],
    'seo' => [
        'title' => 'Harga Komoditas Pasar Desa',
        'description' => 'Pantau harga acuan harian beras, gabah, palawija, sayuran, dan hortikultura langsung dari Pasar Desa Penambangan.',
    ],
])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-8" x-data="{ activeCat: 'ALL' }">
        {{-- Hero Header --}}
        <div class="bg-[#0a2540] rounded-xl p-6 sm:p-8 text-white border border-slate-800">
            <div class="flex items-start gap-4">
                <span class="w-11 h-11 rounded-lg bg-white/10 border border-white/15 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="tag" class="w-5 h-5 text-sky-200"></i>
                </span>
                <div>
                    <h2 class="text-2xl font-bold">Info Harga Komoditas Pasar Desa</h2>
                    <p class="text-slate-200 text-sm font-normal mt-1.5 max-w-2xl">
                        Daftar harga acuan harian beras, gabah, palawija, dan sayuran di Pasar Desa Penambangan.
                    </p>
                </div>
            </div>
        </div>

        {{-- Filter Kategori --}}
        @php
            $uniqueCategories = $commodities->pluck('category')->unique();
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="activeCat = 'ALL'"
                    :class="activeCat === 'ALL' ? 'bg-gov-700 text-white' :
                        'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                    class="px-4 py-2 rounded-lg text-xs font-medium transition tabular-nums">
                    Semua Komoditas ({{ $commodities->count() }})
                </button>
                @foreach ($uniqueCategories as $cat)
                    <button type="button" @click="activeCat = {{ \Illuminate\Support\Js::from($cat) }}"
                        :class="activeCat === {{ \Illuminate\Support\Js::from($cat) }} ? 'bg-gov-700 text-white' :
                            'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'"
                        class="px-4 py-2 rounded-lg text-xs font-medium transition">
                        {{ $cat }}
                    </button>
                @endforeach
            </div>
            <div class="flex items-center gap-3 text-xs font-medium text-slate-500 tabular-nums">
                <span class="inline-flex items-center gap-1 text-rose-600">&uarr; {{ $upCount }} Naik</span>
                <span class="inline-flex items-center gap-1 text-emerald-600">&darr; {{ $downCount }} Turun</span>
                <span class="inline-flex items-center gap-1 text-slate-600">&bull; {{ $stableCount }} Stabil</span>
            </div>
        </div>

        {{-- Kartu Harga Komoditas --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($commodities as $c)
                @php
                    $badge = match ($c->trend) {
                        'up' => 'bg-rose-50 text-rose-700 border-rose-200',
                        'down' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        default => 'bg-slate-100 text-slate-600 border-slate-200',
                    };
                @endphp
                <div x-show="activeCat === 'ALL' || activeCat === {{ \Illuminate\Support\Js::from($c->category) }}"
                    class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span
                                class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-600 text-xs font-medium">{{ $c->category }}</span>
                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-medium border tabular-nums {{ $badge }}">
                                {{ $c->trend_label }}
                                {{ $c->change_percent != 0 ? '(' . ($c->change_percent > 0 ? '+' : '') . $c->change_percent . '%)' : '' }}
                            </span>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">{{ $c->name }}</h3>
                        <p class="text-2xl font-bold text-emerald-700 mt-2 tabular-nums">
                            Rp {{ number_format($c->current_price, 0, ',', '.') }}
                            <span class="text-xs font-medium text-slate-500">/ {{ $c->unit }}</span>
                        </p>
                    </div>
                    <div
                        class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs font-medium text-slate-500">
                        <span>{{ $c->market_source }}</span>
                        <span class="tabular-nums">{{ $c->last_updated_at?->translatedFormat('d M Y') }}</span>
                    </div>
                </div>
            @empty
                <div class="sm:col-span-2 lg:col-span-3">
                    <x-ui.empty-state title="Belum ada data komoditas" description="Data harga komoditas pasar desa akan tampil di sini." />
                </div>
            @endforelse
        </div>

        {{-- Grafik Tren Harga --}}
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Riwayat Harga Pasar Desa</h2>
                    <p class="text-xs font-medium text-slate-500 mt-0.5">Pilih komoditas untuk melihat perubahan harga harian.</p>
                </div>
                <select id="publicCommoditySelector" aria-label="Pilih komoditas"
                    class="px-3.5 py-2 text-sm rounded-lg border border-slate-200 bg-slate-50 font-medium text-slate-700">
                    @foreach ($commodities as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} (per {{ $c->unit }})</option>
                    @endforeach
                </select>
            </div>
            <div class="relative h-64">
                <canvas id="publicCommodityChart" role="img" aria-label="Grafik Riwayat Harga Pasar Desa"></canvas>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script>
        (function() {
            function initCommodityChart() {
                if (!window.Chart) { return; }
                const seriesList = {{ \Illuminate\Support\Js::from($chartSeries) }};
                const selector = document.getElementById('publicCommoditySelector');
                const canvas = document.getElementById('publicCommodityChart');
                if (!canvas || !selector || !seriesList.length) { return; }

                let chartInstance = null;

                function drawChart(id) {
                    const item = seriesList.find(s => String(s.id) === String(id)) || seriesList[0];
                    if (!item) { return; }
                    if (chartInstance) { chartInstance.destroy(); }

                    chartInstance = new Chart(canvas, {
                        type: 'line',
                        data: {
                            labels: item.labels,
                            datasets: [{
                                label: `${item.name} (Rp/${item.unit})`,
                                data: item.prices,
                                borderColor: '#059669',
                                backgroundColor: 'rgba(16, 185, 129, 0.12)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointRadius: 4
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    ticks: {
                                        callback: v => 'Rp ' + Number(v).toLocaleString('id-ID')
                                    }
                                }
                            }
                        }
                    });
                }

                drawChart(selector.value);
                selector.addEventListener('change', e => drawChart(e.target.value));
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initCommodityChart);
            } else {
                initCommodityChart();
            }
        })();
    </script>
@endpush
