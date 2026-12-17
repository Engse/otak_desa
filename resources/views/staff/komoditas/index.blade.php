@extends('layouts.app')

@section('title', 'Harga Komoditas Pasar Desa')

@section('content')
<div class="space-y-6" x-data="{ openAddModal: false }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pantauan Harga Komoditas Desa</h1>
            <p class="text-sm text-slate-500 mt-1">Pembaruan harga harian komoditas pangan, palawija, dan hortikultura di Pasar Desa Penambangan.</p>
        </div>
        <button type="button" @click="openAddModal = true"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm transition self-start sm:self-auto">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Komoditas</span>
        </button>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Komoditas</span>
            <p class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">{{ $commodities->count() }} <span class="text-sm font-normal text-slate-500">Item</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Terpantau aktif di pasar desa</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wider text-rose-600">Harga Naik</span>
            <p class="text-2xl font-bold text-rose-600 mt-2 tabular-nums">{{ $upCount }} <span class="text-sm font-normal text-slate-500">Komoditas</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Dibanding pembaruan sebelumnya</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wider text-emerald-700">Harga Turun</span>
            <p class="text-2xl font-bold text-emerald-600 mt-2 tabular-nums">{{ $downCount }} <span class="text-sm font-normal text-slate-500">Komoditas</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Lebih terjangkau bagi warga</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Harga Stabil</span>
            <p class="text-2xl font-bold text-slate-800 mt-2 tabular-nums">{{ $stableCount }} <span class="text-sm font-normal text-slate-500">Komoditas</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Tidak mengalami perubahan harga</p>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-semibold text-slate-800">Grafik Pergerakan Harga (14 Hari Terakhir)</h2>
                <p class="text-xs font-medium text-slate-500">Pilih komoditas untuk melihat riwayat fluktuasi harga pasar desa</p>
            </div>
            <select id="commodityChartSelector"
                    class="px-3.5 py-2 text-sm rounded-lg border border-slate-200 bg-slate-50 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                @foreach($commodities as $c)
                    <option value="{{ $c->id }}">{{ $c->name }} (per {{ $c->unit }})</option>
                @endforeach
            </select>
        </div>
        <div class="h-64">
            <canvas id="commodityTrendChart"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="text-base font-semibold text-slate-800">Daftar Harga &amp; Pembaruan Harian</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm font-normal text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs font-medium uppercase">
                    <tr>
                        <th class="px-5 py-3.5">Komoditas</th>
                        <th class="px-5 py-3.5">Harga Saat Ini</th>
                        <th class="px-5 py-3.5">Perubahan</th>
                        <th class="px-5 py-3.5">Update Terakhir</th>
                        <th class="px-5 py-3.5">Perbarui Harga Baru</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($commodities as $commodity)
                        @php
                            $trendBadge = match($commodity->trend) {
                                'up' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'down' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                            $trendIcon = match($commodity->trend) {
                                'up' => 'trending-up',
                                'down' => 'trending-down',
                                default => 'minus',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-4">
                                <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-xs font-medium mb-1">{{ $commodity->category }}</span>
                                <div class="font-semibold text-slate-800">{{ $commodity->name }}</div>
                                <div class="text-xs font-medium text-slate-400">Sumber: {{ $commodity->market_source }}</div>
                            </td>
                            <td class="px-5 py-4 tabular-nums">
                                <div class="text-base font-bold text-slate-900">
                                    Rp {{ number_format($commodity->current_price, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-slate-500">/ {{ $commodity->unit }}</span>
                                </div>
                                @if($commodity->previous_price)
                                    <div class="text-xs font-medium text-slate-400">Sebelumnya: Rp {{ number_format($commodity->previous_price, 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium border tabular-nums {{ $trendBadge }}">
                                    <i data-lucide="{{ $trendIcon }}" class="w-3.5 h-3.5"></i>
                                    <span>{{ $commodity->trend_label }} ({{ $commodity->change_percent > 0 ? '+' : '' }}{{ $commodity->change_percent }}%)</span>
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs font-medium text-slate-500 tabular-nums">
                                {{ $commodity->last_updated_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                            </td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('staff.komoditas.harga.update', $commodity) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="current_price" step="100" min="100"
                                           value="{{ (int) $commodity->current_price }}" required
                                           class="w-32 px-3 py-1.5 text-sm rounded-lg border border-slate-200 font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                                    <input type="date" name="recorded_date" value="{{ now()->toDateString() }}" required
                                           class="px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 text-slate-600">
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data komoditas terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="openAddModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="openAddModal = false" class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-800">Tambah Komoditas Baru</h3>
                <button type="button" @click="openAddModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form method="POST" action="{{ route('staff.komoditas.store') }}" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Komoditas *</label>
                    <input type="text" name="name" required placeholder="Mis: Telur Ayam Ras / Kedelai Lokal" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori *</label>
                        <select name="category" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                            @foreach($categories as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Satuan *</label>
                        <input type="text" name="unit" value="kg" required placeholder="kg / ikat / liter" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Harga Awal (Rp) *</label>
                    <input type="number" name="current_price" step="100" min="100" required placeholder="15000" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Sumber Pasar / Pengepul *</label>
                    <input type="text" name="market_source" value="Pasar Desa Penambangan" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openAddModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Simpan Komoditas</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const seriesList = @json($chartSeries);
    const selector = document.getElementById('commodityChartSelector');
    const canvas = document.getElementById('commodityTrendChart');
    if (!canvas || !seriesList.length) return;

    let chartInstance = null;

    function renderCommodityChart(commodityId) {
        const item = seriesList.find(s => String(s.id) === String(commodityId)) || seriesList[0];
        if (chartInstance) chartInstance.destroy();

        chartInstance = new Chart(canvas, {
            type: 'line',
            data: {
                labels: item.labels,
                datasets: [{
                    label: 'Harga ' + item.name + ' (Rp/' + item.unit + ')',
                    data: item.prices,
                    borderColor: '#059669',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    borderWidth: 2.5,
                    tension: 0.35,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: '#059669'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + Number(value).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    }

    renderCommodityChart(selector.value);
    selector.addEventListener('change', function(e) {
        renderCommodityChart(e.target.value);
    });
});
</script>
@endsection