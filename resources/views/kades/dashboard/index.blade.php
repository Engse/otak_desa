@extends('layouts.app', ['title' => 'Ringkasan Eksekutif'])

@section('content')
@php
    $money = fn ($n) => $n >= 1_000_000_000 ? 'Rp '.rtrim(rtrim(number_format($n / 1_000_000_000, 2, ',', '.'), '0'), ',').' M' : 'Rp '.number_format($n / 1_000_000, 0, ',', '.').' jt';
    $levelStyle = ['warning' => 'border-amber-300 bg-amber-50 text-amber-900 dark:bg-amber-500/10 dark:text-amber-200', 'success' => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:bg-emerald-500/10 dark:text-emerald-200', 'info' => 'border-sky-200 bg-sky-50 text-sky-900 dark:bg-sky-500/10 dark:text-sky-200'];
    $ring = 2 * pi() * 52;
@endphp

{{-- Sapaan --}}
<div class="aurora rounded-3xl p-6 sm:p-8 mb-6 relative">
    <div class="blob w-64 h-64 -top-20 -right-10" style="background: rgba(34,211,238,.45)"></div>
    <div class="relative flex flex-wrap items-center justify-between gap-5">
        <div>
            <p class="kicker">{{ now()->translatedFormat('l, d F Y') }}</p>
            <h2 class="font-display text-2xl sm:text-3xl font-extrabold mt-1">Selamat datang, {{ auth()->user()->name }}</h2>
            <p class="text-gov-200 mt-1 text-sm">Ringkasan eksekutif Desa Penambangan. Seluruh angka berasal dari data sistem (demo).</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('staff.berita.create') }}" class="btn btn-glow !py-2.5"><i data-lucide="plus" class="w-4 h-4"></i> Buat Berita</a>
            @if($kpis['news_pending'])<a href="{{ route('staff.berita.index', ['status' => 'review']) }}" class="btn btn-ghost !py-2.5">{{ $kpis['news_pending'] }} berita menunggu review</a>@endif
        </div>
    </div>
</div>

{{-- KPI --}}
<div class="grid grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-4 mb-6">
    <x-ui.stat-card :value="number_format($kpis['population'], 0, ',', '.')" label="Jumlah penduduk" icon="users" color="#1d6fd6" :href="route('staff.database.penduduk.index')" />
    <x-ui.stat-card :value="number_format($kpis['families'], 0, ',', '.')" label="Kartu Keluarga" icon="home" color="#0e7490" :href="route('staff.database.keluarga.index')" />
    <x-ui.stat-card :value="$kpis['letters_total']" label="Total pelayanan" icon="file-text" color="#0fb4cf" :href="route('staff.pelayanan.index')" />
    <x-ui.stat-card :value="$kpis['letters_open']" label="Pelayanan belum selesai" icon="hourglass" color="#f0b429" :href="route('staff.pelayanan.index', ['status' => 'open'])" />
    <x-ui.stat-card :value="$kpis['letters_overdue']" label="Pelayanan melewati SLA" icon="timer-off" color="#e11d48" :href="route('staff.pelayanan.index', ['sla' => 'overdue'])" />
    <x-ui.stat-card :value="$kpis['complaints_total']" label="Pengaduan masuk" icon="megaphone" color="#7c5cff" :href="route('staff.kantor.pengaduan.index')" />
    <x-ui.stat-card :value="$kpis['complaints_open']" label="Pengaduan belum selesai" icon="alert-circle" color="#fb7185" :href="route('staff.kantor.pengaduan.index', ['status' => 'unresolved'])" />
    <x-ui.stat-card :value="$kpis['programs']" label="Program desa" icon="hard-hat" color="#14b8a6" :href="route('staff.monitoring.pembangunan')" />
    <x-ui.stat-card :value="$kpis['avg_progress'].'%'" label="Rata-rata progres pembangunan" icon="trending-up" color="#2f8de0" :href="route('staff.monitoring.pembangunan')" />
    <x-ui.stat-card :value="$money($kpis['budget_planned'])" label="Total anggaran belanja" icon="wallet" color="#1858ad" :href="route('staff.monitoring.anggaran')" />
    <x-ui.stat-card :value="$money($kpis['budget_realized'])" label="Realisasi anggaran" icon="banknote" color="#059669" :href="route('staff.monitoring.anggaran')" />
    <x-ui.stat-card :value="$kpis['documents']" label="Dokumen terbit" icon="folder-open" color="#6366f1" :href="route('staff.knowledge.index')" />
    <x-ui.stat-card :value="$kpis['documents_incomplete']" label="Dokumen belum lengkap" icon="file-warning" color="#f97316" :href="route('staff.knowledge.index')" />
    <x-ui.stat-card :value="$budget['percent'].'%'" label="Persentase realisasi" icon="gauge" color="#0ea5e9" :href="route('staff.monitoring.anggaran')" />
</div>

<div class="grid xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        {{-- AI Insight dari data terstruktur --}}
        <div class="panel p-6">
            <div class="flex items-center justify-between mb-4">
                <p class="font-display font-bold text-lg flex items-center gap-2"><span class="w-8 h-8 rounded-xl flex items-center justify-center text-white" style="background: linear-gradient(135deg,#7c5cff,#22d3ee)"><i data-lucide="sparkles" class="w-4 h-4"></i></span> AI Insight</p>
                <span class="text-[11px] text-slate-400">Dihitung dari data terstruktur · bahan pertimbangan</span>
            </div>
            <ul class="space-y-2.5">
                @foreach($insights as $insight)
                    <li class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {{ $levelStyle[$insight['level']] ?? $levelStyle['info'] }}"><i data-lucide="{{ $insight['icon'] }}" class="w-4 h-4 mt-0.5 flex-shrink-0"></i><span>{{ $insight['text'] }}</span></li>
                @endforeach
            </ul>
        </div>

        <x-staff.ai-analysis :url="route('staff.data-science.analyze')" />

        {{-- Tren --}}
        <div class="panel p-6">
            <p class="font-display font-bold text-lg mb-4">Tren Pelayanan &amp; Pengaduan (6 bulan)</p>
            <div style="height: 260px"><canvas id="kadesTrend" role="img" aria-label="Grafik tren pelayanan dan pengaduan"></canvas></div>
        </div>

        {{-- Progres program --}}
        <div class="panel p-6">
            <div class="flex items-center justify-between mb-4"><p class="font-display font-bold text-lg">Progres Program Pembangunan</p><a href="{{ route('staff.monitoring.pembangunan') }}" class="text-sm text-sky-600 hover:underline">Detail</a></div>
            <div class="space-y-4">
                @foreach($programs as $program)
                    <div>
                        <div class="flex items-center justify-between text-sm gap-3"><span class="font-semibold truncate">{{ $program['name'] }}</span>
                            <span class="flex items-center gap-2 flex-shrink-0">@if($program['late_risk'])<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">risiko terlambat</span>@endif<span class="font-bold">{{ $program['progress'] }}%</span></span></div>
                        <div class="h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden mt-1.5"><div class="h-full rounded-full" style="width: {{ $program['progress'] }}%; background: linear-gradient(90deg,#1d6fd6,#22d3ee)"></div></div>
                        <p class="text-[11px] text-slate-400 mt-1">Anggaran {{ $money($program['planned']) }} · terealisasi {{ $program['realized_pct'] }}%</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="space-y-6">
        {{-- Realisasi anggaran --}}
        <div class="panel p-6 text-center">
            <p class="font-display font-bold text-lg text-left">APBDes {{ $budget['year'] }}</p>
            <div class="relative w-44 h-44 mx-auto mt-3">
                <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90" role="img" aria-label="Realisasi {{ $budget['percent'] }} persen">
                    <circle cx="60" cy="60" r="52" fill="none" stroke="#e6eef7" stroke-width="11"/>
                    <circle cx="60" cy="60" r="52" fill="none" stroke="url(#kg)" stroke-width="11" stroke-linecap="round" stroke-dasharray="{{ $ring }}" stroke-dashoffset="{{ $ring * (1 - min(100, $budget['percent']) / 100) }}"/>
                    <defs><linearGradient id="kg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1d6fd6"/><stop offset="1" stop-color="#22d3ee"/></linearGradient></defs>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center"><span class="font-display text-4xl font-extrabold">{{ $budget['percent'] }}%</span><span class="text-xs text-slate-400">terealisasi</span></div>
            </div>
            <p class="text-sm text-slate-500">{{ $money($budget['realized']) }} dari {{ $money($budget['planned']) }}</p>
        </div>

        @if($pendingNews->isNotEmpty())
            <div class="panel p-6">
                <p class="font-display font-bold text-lg mb-3">Menunggu persetujuan Anda</p>
                @foreach($pendingNews as $item)
                    <a href="{{ route('staff.berita.edit', $item->id) }}" class="block rounded-xl border border-amber-200 bg-amber-50/60 dark:bg-white/5 dark:border-white/10 p-3 mb-2 hover:border-amber-400">
                        <p class="font-semibold text-sm line-clamp-1">{{ $item->title }}</p><p class="text-xs text-slate-500">{{ $item->author_label }} · {{ $item->updated_at->diffForHumans() }}</p>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="panel p-6">
            <div class="flex items-center justify-between mb-3"><p class="font-display font-bold text-lg">Berita Terbaru</p><a href="{{ route('staff.berita.index') }}" class="text-sm text-sky-600 hover:underline">Semua</a></div>
            <ul class="space-y-3">@foreach($latestNews as $item)<li><a href="{{ route('staff.berita.edit', $item->id) }}" class="block"><p class="text-sm font-semibold line-clamp-2 hover:text-sky-600">{{ $item->title }}</p><p class="text-xs text-slate-400">{{ $item->category_label }} · {{ optional($item->published_at)->translatedFormat('d M Y') }}</p></a></li>@endforeach</ul>
        </div>

        <div class="panel p-6">
            <div class="flex items-center justify-between mb-3"><p class="font-display font-bold text-lg">Agenda Mendatang</p><a href="{{ route('staff.kantor.kalender.index') }}" class="text-sm text-sky-600 hover:underline">Kelola</a></div>
            <ul class="space-y-3">
                @forelse($events as $event)
                    <li class="flex gap-3 items-center"><span class="w-12 text-center rounded-xl py-1.5 text-white flex-shrink-0" style="background: linear-gradient(160deg,#0a2540,#1d6fd6)"><span class="block text-lg font-extrabold leading-none">{{ $event->start_at->format('d') }}</span><span class="block text-[9px] uppercase tracking-widest">{{ $event->start_at->translatedFormat('M') }}</span></span><span class="min-w-0"><span class="block text-sm font-semibold truncate">{{ $event->title }}</span><span class="text-xs text-slate-400">{{ $event->start_at->format('H:i') }} · {{ $event->location }}@unless($event->is_public) · internal @endunless</span></span><a href="{{ route('staff.kantor.kalender.edit', $event) }}" class="ml-auto p-1.5 rounded-lg text-slate-400 hover:text-sky-600 hover:bg-slate-50 flex-shrink-0" aria-label="Ubah jadwal {{ $event->title }}" title="Ubah jadwal"><i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i></a></li>
                @empty
                    <li class="text-sm text-slate-400">Tidak ada agenda mendatang.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const canvas = document.getElementById('kadesTrend'); if (!canvas || !window.Chart) { return; }
        const data = {{ \Illuminate\Support\Js::from($chart) }};
        Chart.defaults.font.family = 'Inter, sans-serif';
        new Chart(canvas, { type: 'line', data: { labels: data.labels, datasets: [
            { label: 'Permohonan layanan', data: data.letters, borderColor: '#1d6fd6', backgroundColor: 'rgba(29,111,214,.15)', fill: true, tension: .35, pointRadius: 4 },
            { label: 'Pengaduan', data: data.complaints, borderColor: '#7c5cff', backgroundColor: 'rgba(124,92,255,.12)', fill: true, tension: .35, pointRadius: 4 },
        ] }, options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    })();
</script>
@endpush
