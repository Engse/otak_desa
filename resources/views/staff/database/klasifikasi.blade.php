{{--
    Klasifikasi & Clustering Warga — Data Science (jobdesk).
    Semua data adalah agregat; tidak ada identitas individu (NIK/nama) di output segmentasi.
    $age, $vulnerable, $regional, $occupation, $education
--}}
@extends('layouts.app', ['title' => 'Klasifikasi Warga'])

@section('content')
@php
    $groupLabels = [
        'balita'       => 'Balita (0–5 th)',
        'usia_sekolah' => 'Usia Sekolah (6–17 th)',
        'remaja'       => 'Remaja (18–24 th)',
        'dewasa'       => 'Dewasa (25–59 th)',
        'lansia'       => 'Lansia (≥60 th)',
    ];
    $groupColors = ['balita' => '#06b6d4','usia_sekolah' => '#3b82f6','remaja' => '#8b5cf6','dewasa' => '#10b981','lansia' => '#f59e0b'];
    $th = 'text-left text-xs uppercase tracking-wide text-slate-500 py-2 pr-4';
@endphp

<x-ui.page-header title="Klasifikasi & Segmentasi Warga"
    description="Pengelompokan warga berdasarkan usia, kondisi sosial, dan wilayah — berbasis data yang ada di database desa. Semua output adalah agregat (tidak ada data identitas individu)."
    :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Klasifikasi Warga']]" />

@include('staff.database._nav')

{{-- ── Kartu KPI Utama ─────────────────────────────────────────────── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-ui.stat-card :value="number_format($age['total'])" label="Total warga aktif" icon="users" color="#1d6fd6" />
    <x-ui.stat-card :value="$vulnerable['lansia']" label="Lansia (≥60 th)" icon="heart-handshake" color="#f59e0b"
        :hint="$vulnerable['pct_lansia'].'% dari total'" />
    <x-ui.stat-card :value="$vulnerable['rentan']" label="Kelompok rentan" icon="shield-alert" color="#ef4444"
        hint="Tidak bekerja + pend. rendah (15+)" />
    <x-ui.stat-card :value="$age['no_birthdate']" label="Tanpa data usia" icon="calendar-off" color="#94a3b8"
        hint="Tgl. lahir belum diisi" />
</div>

<div class="grid xl:grid-cols-3 gap-6">

    {{-- ── Kolom Kiri: Charts ────────────────────────────────────────── --}}
    <div class="xl:col-span-2 space-y-6">

        {{-- Distribusi Kelompok Usia --}}
        <div class="panel p-6">
            <p class="font-display font-bold text-lg mb-1">Distribusi Kelompok Usia</p>
            <p class="text-xs text-slate-400 mb-4">Klasifikasi otomatis berdasarkan tanggal lahir. Warga tanpa data usia tidak termasuk.</p>
            <div class="grid md:grid-cols-2 gap-6 items-center">
                <div style="height:260px"><canvas id="chartAge" role="img" aria-label="Distribusi kelompok usia"></canvas></div>
                <div class="space-y-2">
                    @foreach($age['groups'] as $key => $count)
                        @php $pct = $age['total'] > 0 ? round($count / $age['total'] * 100, 1) : 0; @endphp
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span>{{ $groupLabels[$key] ?? $key }}</span>
                                <span class="font-semibold">{{ number_format($count) }} <span class="text-slate-400 font-normal">({{ $pct }}%)</span></span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-2 rounded-full transition-all" style="width:{{ $pct }}%; background-color:{{ $groupColors[$key] ?? '#6b7280' }}"></div>
                            </div>
                        </div>
                    @endforeach
                    <div class="mt-3 pt-3 border-t border-slate-100 dark:border-white/10 grid grid-cols-2 gap-2 text-xs text-slate-500">
                        <span>👨 Laki-laki: <strong class="text-slate-700 dark:text-slate-200">{{ number_format(array_sum($age['by_gender']['L'])) }}</strong></span>
                        <span>👩 Perempuan: <strong class="text-slate-700 dark:text-slate-200">{{ number_format(array_sum($age['by_gender']['P'])) }}</strong></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Segmentasi per Dusun --}}
        <div class="panel p-6">
            <p class="font-display font-bold text-lg mb-1">Segmentasi per Dusun</p>
            <p class="text-xs text-slate-400 mb-4">Jumlah warga, breakdown gender, rata-rata usia, dan jumlah lansia per dusun.</p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <caption class="sr-only">Segmentasi warga per dusun</caption>
                    <thead><tr>
                        <th class="{{ $th }}">Dusun</th>
                        <th class="{{ $th }} text-right">Total</th>
                        <th class="{{ $th }} text-right">Laki-laki</th>
                        <th class="{{ $th }} text-right">Perempuan</th>
                        <th class="{{ $th }} text-right">Lansia</th>
                        <th class="{{ $th }} text-right">Rata-rata Usia</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse($regional['by_dusun'] as $dusun => $data)
                            @php $pctLansia = $data['total'] > 0 ? round($data['lansia'] / $data['total'] * 100) : 0; @endphp
                            <tr>
                                <td class="py-2 pr-4 font-semibold">{{ $dusun }}</td>
                                <td class="py-2 pr-4 text-right font-bold">{{ number_format($data['total']) }}</td>
                                <td class="py-2 pr-4 text-right text-sky-700">{{ number_format($data['L']) }}</td>
                                <td class="py-2 pr-4 text-right text-pink-600">{{ number_format($data['P']) }}</td>
                                <td class="py-2 pr-4 text-right">
                                    <span class="{{ $pctLansia >= 15 ? 'text-amber-700 font-semibold' : 'text-slate-500' }}">
                                        {{ number_format($data['lansia']) }} <span class="text-xs">({{ $pctLansia }}%)</span>
                                    </span>
                                </td>
                                <td class="py-2 text-right text-slate-500">{{ $data['avg_age'] !== null ? $data['avg_age'].' th' : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400">Belum ada data dusun.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Segmentasi per RW --}}
        <div class="panel p-6">
            <p class="font-display font-bold text-lg mb-1">Segmentasi per RW</p>
            <p class="text-xs text-slate-400 mb-4">Jumlah warga dan rata-rata usia per RW.</p>
            <div style="height:220px"><canvas id="chartRw" role="img" aria-label="Jumlah warga per RW"></canvas></div>
        </div>

    </div>

    {{-- ── Kolom Kanan: Kelompok Rentan + Pekerjaan + Pendidikan ──────── --}}
    <div class="space-y-6">

        {{-- Kelompok Rentan per Dusun --}}
        <div class="panel p-6">
            <p class="font-display font-bold text-lg mb-1">Kelompok Rentan per Dusun</p>
            <p class="text-xs text-slate-400 mb-3">Lansia + warga 15+ tidak bekerja & berpendidikan rendah.</p>
            @if(empty($vulnerable['by_dusun']))
                <x-ui.empty-state icon="check-circle-2" title="Tidak ada data dusun" />
            @else
                <div class="space-y-3">
                    @foreach($vulnerable['by_dusun'] as $dusun => $data)
                        @php
                            $pct = $data['total'] > 0 ? round(($data['lansia'] + $data['rentan']) / $data['total'] * 100) : 0;
                            $risk = $pct >= 20 ? 'bg-rose-500' : ($pct >= 10 ? 'bg-amber-400' : 'bg-emerald-400');
                        @endphp
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="font-semibold">{{ $dusun }}</span>
                                <span class="text-slate-500">{{ $data['lansia'] + $data['rentan'] }} / {{ $data['total'] }} <span class="text-xs">({{ $pct }}%)</span></span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                <div class="h-2 rounded-full {{ $risk }}" style="width:{{ min($pct, 100) }}%"></div>
                            </div>
                            <div class="flex gap-4 text-xs text-slate-400 mt-1">
                                <span>🧓 Lansia: {{ $data['lansia'] }}</span>
                                <span>⚠️ Rentan: {{ $data['rentan'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Top 10 Pekerjaan --}}
        <div class="panel p-6">
            <p class="font-display font-bold mb-3">Top Pekerjaan</p>
            <div style="height:240px"><canvas id="chartOcc" role="img" aria-label="Distribusi pekerjaan"></canvas></div>
        </div>

        {{-- Distribusi Pendidikan --}}
        <div class="panel p-6">
            <p class="font-display font-bold mb-3">Distribusi Pendidikan</p>
            @if(empty($education))
                <x-ui.empty-state icon="book-open" title="Belum ada data pendidikan" />
            @else
                <ul class="space-y-2">
                    @php $maxEdu = max(array_values($education)); @endphp
                    @foreach($education as $edu => $count)
                        @php $w = $maxEdu > 0 ? round($count / $maxEdu * 100) : 0; @endphp
                        <li>
                            <div class="flex justify-between text-xs mb-0.5">
                                <span>{{ $edu }}</span>
                                <span class="font-semibold">{{ number_format($count) }}</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-100 dark:bg-white/10">
                                <div class="h-1.5 rounded-full bg-sky-500" style="width:{{ $w }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    if (!window.Chart) return;
    Chart.defaults.font.family = 'Inter, sans-serif';

    const ageData = @json(array_values($age['groups']));
    const ageLabels = @json(array_values($groupLabels));
    const ageColors = @json(array_values($groupColors));

    new Chart(document.getElementById('chartAge'), {
        type: 'doughnut',
        data: { labels: ageLabels, datasets: [{ data: ageData, backgroundColor: ageColors, borderWidth: 2, hoverOffset: 6 }] },
        options: { maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } } }
    });

    const rwLabels = @json(array_keys($regional['by_rw']));
    const rwData   = @json(array_map(fn($d) => $d['total'], $regional['by_rw']));
    const rwAvgAge = @json(array_map(fn($d) => $d['avg_age'], $regional['by_rw']));

    new Chart(document.getElementById('chartRw'), {
        type: 'bar',
        data: {
            labels: rwLabels,
            datasets: [
                { label: 'Jumlah Warga', data: rwData, backgroundColor: '#3b82f6', borderRadius: 6 },
                { label: 'Rata-rata Usia', data: rwAvgAge, type: 'line', borderColor: '#f59e0b', backgroundColor: 'transparent', tension: .3, yAxisID: 'y2', pointRadius: 4 }
            ]
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
                y2: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, ticks: { callback: v => v+' th' } }
            }
        }
    });

    const occLabels = @json(array_keys($occupation));
    const occData   = @json(array_values($occupation));

    new Chart(document.getElementById('chartOcc'), {
        type: 'bar',
        data: { labels: occLabels, datasets: [{ data: occData, backgroundColor: '#8b5cf6', borderRadius: 4 }] },
        options: {
            maintainAspectRatio: false, indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
})();
</script>
@endpush
