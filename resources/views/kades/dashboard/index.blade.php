@extends('layouts.app', ['title' => 'Ringkasan Eksekutif'])

@section('content')
@php
    $money = fn ($n) => $n >= 1_000_000_000 ? 'Rp '.rtrim(rtrim(number_format($n / 1_000_000_000, 2, ',', '.'), '0'), ',').' M' : 'Rp '.number_format($n / 1_000_000, 0, ',', '.').' jt';
    $levelStyle = ['warning' => 'border-amber-300 bg-amber-50 text-amber-900 dark:bg-amber-500/10 dark:text-amber-200', 'success' => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:bg-emerald-500/10 dark:text-emerald-200', 'info' => 'border-sky-200 bg-sky-50 text-sky-900 dark:bg-sky-500/10 dark:text-sky-200'];
    $ring = 2 * pi() * 52;
@endphp

{{-- Sapaan Eksekutif dengan Foto Profil --}}
<div class="relative overflow-hidden rounded-xl p-6 sm:p-8 mb-6 text-white bg-[#0a2540] border border-slate-800">
    <div class="relative z-10 flex flex-wrap items-center justify-between gap-6">
        <div class="flex items-center gap-5">
            {{-- Foto Profil Kepala Desa --}}
            <div class="relative flex-shrink-0">
                @if(auth()->user()?->photo_url)
                    <img src="{{ auth()->user()->photo_url }}"
                         alt="{{ auth()->user()->name }}"
                         class="w-20 h-20 rounded-xl object-cover border border-white/25"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                    <div class="w-20 h-20 rounded-xl items-center justify-center text-white text-2xl font-bold bg-sky-700 border border-white/20 hidden"
                         style="display: none;">
                        {{ strtoupper(substr(auth()->user()->name ?? 'KD', 0, 2)) }}
                    </div>
                @else
                    <div class="w-20 h-20 rounded-xl flex items-center justify-center text-white text-2xl font-bold bg-sky-700 border border-white/20">
                        {{ strtoupper(substr(auth()->user()->name ?? 'KD', 0, 2)) }}
                    </div>
                @endif
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-[#0a2540] rounded-full" title="Aktif"></span>
            </div>

            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-white/10 text-sky-200 border border-white/15">
                        {{ auth()->user()->staffRole?->name ?? (auth()->user()->isKades() ? 'Kepala Desa' : 'Perangkat Desa') }}
                    </span>
                    <span class="text-xs font-medium text-slate-300">{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
                <h2 class="font-display text-2xl font-bold mt-1.5 text-white tracking-tight">Selamat datang, {{ auth()->user()->name }}</h2>
                <p class="text-slate-300 mt-1 text-sm font-normal max-w-xl">Ringkasan eksekutif Desa Penambangan. Pantau indikator kinerja, pelayanan warga, dan program pembangunan.</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('staff.akun.profil') }}" class="btn-s btn-s-outline text-white border-white/20 bg-white/10 hover:bg-white/20">
                <i data-lucide="user" class="w-4 h-4 text-sky-300"></i> Edit Profil
            </a>
            <a href="{{ route('staff.berita.create') }}" class="btn-s btn-s-primary">
                <i data-lucide="plus" class="w-4 h-4"></i> Buat Berita
            </a>
            @if($kpis['news_pending'])
                <a href="{{ route('staff.berita.index', ['status' => 'review']) }}" class="btn-s btn-s-outline text-amber-200 border-amber-400/30 bg-amber-500/10 hover:bg-amber-500/20 tabular-nums">
                    {{ $kpis['news_pending'] }} berita menunggu review
                </a>
            @endif
        </div>
    </div>
</div>

{{-- KPI --}}
<div class="grid grid-cols-2 lg:grid-cols-4 xl:grid-cols-6 gap-4 mb-6">
    <x-ui.stat-card :value="number_format($kpis['population'], 0, ',', '.')" label="Jumlah penduduk" icon="users" color="#1d6fd6" :href="route('staff.database.penduduk.index')" />
    <x-ui.stat-card :value="number_format($kpis['families'], 0, ',', '.')" label="Kartu Keluarga" icon="home" color="#0e7490" :href="route('staff.database.keluarga.index')" />
    <x-ui.stat-card :value="$kpis['letters_total']" label="Total pelayanan" icon="file-text" color="#0284c7" :href="route('staff.pelayanan.index')" />
    <x-ui.stat-card :value="$kpis['letters_open']" label="Pelayanan belum selesai" icon="hourglass" color="#d97706" :href="route('staff.pelayanan.index', ['status' => 'open'])" />
    <x-ui.stat-card :value="$kpis['letters_overdue']" label="Pelayanan melewati SLA" icon="timer-off" color="#e11d48" :href="route('staff.pelayanan.index', ['sla' => 'overdue'])" />
    <x-ui.stat-card :value="$kpis['complaints_total']" label="Pengaduan masuk" icon="megaphone" color="#0f766e" :href="route('staff.kantor.pengaduan.index')" />
    <x-ui.stat-card :value="$kpis['complaints_open']" label="Pengaduan belum selesai" icon="alert-circle" color="#dc2626" :href="route('staff.kantor.pengaduan.index', ['status' => 'unresolved'])" />
    <x-ui.stat-card :value="$kpis['programs']" label="Program desa" icon="hard-hat" color="#0d9488" :href="route('staff.monitoring.pembangunan')" />
    <x-ui.stat-card :value="$kpis['avg_progress'].'%'" label="Rata-rata progres pembangunan" icon="trending-up" color="#2563eb" :href="route('staff.monitoring.pembangunan')" />
    <x-ui.stat-card :value="$money($kpis['budget_planned'])" label="Total anggaran belanja" icon="wallet" color="#1858ad" :href="route('staff.monitoring.anggaran')" />
    <x-ui.stat-card :value="$money($kpis['budget_realized'])" label="Realisasi anggaran" icon="banknote" color="#059669" :href="route('staff.monitoring.anggaran')" />
    <x-ui.stat-card :value="$kpis['documents']" label="Dokumen terbit" icon="folder-open" color="#334155" :href="route('staff.knowledge.index')" />
    <x-ui.stat-card :value="$kpis['documents_incomplete']" label="Dokumen belum lengkap" icon="file-warning" color="#ea580c" :href="route('staff.knowledge.index')" />
    <x-ui.stat-card :value="$budget['percent'].'%'" label="Persentase realisasi" icon="gauge" color="#0284c7" :href="route('staff.monitoring.anggaran')" />
</div>

<div class="grid xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        {{-- AI Insight dari data terstruktur --}}
        <div class="panel p-6">
            <div class="flex items-center justify-between mb-4">
                <p class="font-display font-semibold text-base flex items-center gap-2"><span class="w-8 h-8 rounded-lg flex items-center justify-center text-white bg-[#0a2540]"><i data-lucide="sparkles" class="w-4 h-4"></i></span> AI Insight</p>
                <span class="text-xs font-medium text-slate-400">Dihitung dari data terstruktur · bahan pertimbangan</span>
            </div>
            <ul class="space-y-2.5">
                @foreach($insights as $insight)
                    <li class="flex items-start gap-3 rounded-lg border px-4 py-3 text-sm font-normal {{ $levelStyle[$insight['level']] ?? $levelStyle['info'] }}"><i data-lucide="{{ $insight['icon'] }}" class="w-4 h-4 mt-0.5 flex-shrink-0"></i><span>{{ $insight['text'] }}</span></li>
                @endforeach
            </ul>
        </div>

        <x-staff.ai-analysis :url="route('staff.data-science.analyze')" />

        {{-- Tren --}}
        <div class="panel p-6">
            <p class="font-display font-semibold text-base mb-4">Tren Pelayanan &amp; Pengaduan (6 bulan)</p>
            <div style="height: 260px"><canvas id="kadesTrend" role="img" aria-label="Grafik tren pelayanan dan pengaduan"></canvas></div>
        </div>

        {{-- Progres program --}}
        <div class="panel p-6">
            <div class="flex items-center justify-between mb-4"><p class="font-display font-semibold text-base">Progres Program Pembangunan</p><a href="{{ route('staff.monitoring.pembangunan') }}" class="text-sm text-sky-600 hover:underline">Detail</a></div>
            <div class="space-y-4">
                @foreach($programs as $program)
                    <div>
                        <div class="flex items-center justify-between text-sm gap-3"><span class="font-semibold truncate">{{ $program['name'] }}</span>
                            <span class="flex items-center gap-2 flex-shrink-0 tabular-nums">@if($program['late_risk'])<span class="px-2 py-0.5 rounded-md text-xs font-medium bg-amber-100 text-amber-800">risiko terlambat</span>@endif<span class="font-semibold">{{ $program['progress'] }}%</span></span></div>
                        <div class="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden mt-1.5"><div class="h-full rounded-full bg-[#1d6fd6]" style="width: {{ $program['progress'] }}%"></div></div>
                        <p class="text-xs font-medium text-slate-400 mt-1 tabular-nums">Anggaran {{ $money($program['planned']) }} · terealisasi {{ $program['realized_pct'] }}%</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="space-y-6">
        {{-- Realisasi anggaran --}}
        <div class="panel p-6 text-center">
            <p class="font-display font-semibold text-base text-left">APBDes {{ $budget['year'] }}</p>
            <div class="relative w-44 h-44 mx-auto mt-3">
                <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90" role="img" aria-label="Realisasi {{ $budget['percent'] }} persen">
                    <circle cx="60" cy="60" r="52" fill="none" stroke="#e2e8f0" stroke-width="11"/>
                    <circle cx="60" cy="60" r="52" fill="none" stroke="#1d6fd6" stroke-width="11" stroke-linecap="round" stroke-dasharray="{{ $ring }}" stroke-dashoffset="{{ $ring * (1 - min(100, $budget['percent']) / 100) }}"/>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center"><span class="font-display text-2xl font-bold tabular-nums">{{ $budget['percent'] }}%</span><span class="text-xs font-medium text-slate-400">terealisasi</span></div>
            </div>
            <p class="text-sm font-normal text-slate-500 tabular-nums">{{ $money($budget['realized']) }} dari {{ $money($budget['planned']) }}</p>
        </div>

        @if($pendingNews->isNotEmpty())
            <div class="panel p-6">
                <p class="font-display font-semibold text-base mb-3">Menunggu persetujuan Anda</p>
                @foreach($pendingNews as $item)
                    <a href="{{ route('staff.berita.edit', $item->id) }}" class="block rounded-lg border border-amber-200 bg-amber-50/60 dark:bg-white/5 dark:border-white/10 p-3 mb-2 hover:border-amber-400">
                        <p class="font-semibold text-sm line-clamp-1">{{ $item->title }}</p><p class="text-xs font-medium text-slate-500">{{ $item->author_label }} · {{ $item->updated_at->diffForHumans() }}</p>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="panel p-6">
            <div class="flex items-center justify-between mb-3"><p class="font-display font-semibold text-base">Berita Terbaru</p><a href="{{ route('staff.berita.index') }}" class="text-sm text-sky-600 hover:underline">Semua</a></div>
            <ul class="space-y-3">@foreach($latestNews as $item)<li><a href="{{ route('staff.berita.edit', $item->id) }}" class="block"><p class="text-sm font-semibold line-clamp-2 hover:text-sky-600">{{ $item->title }}</p><p class="text-xs font-medium text-slate-400">{{ $item->category_label }} · {{ optional($item->published_at)->translatedFormat('d M Y') }}</p></a></li>@endforeach</ul>
        </div>

        <div class="panel p-6">
            <div class="flex items-center justify-between mb-3"><p class="font-display font-semibold text-base">Agenda Mendatang</p><a href="{{ route('staff.kantor.kalender.index') }}" class="text-sm text-sky-600 hover:underline">Kelola</a></div>
            <ul class="space-y-3">
                @forelse($events as $event)
                    <li class="flex gap-3 items-center"><span class="w-12 text-center rounded-lg py-1.5 text-white flex-shrink-0 bg-[#0a2540] tabular-nums"><span class="block text-base font-bold leading-none">{{ $event->start_at->format('d') }}</span><span class="block text-xs font-medium uppercase tracking-wider mt-0.5">{{ $event->start_at->translatedFormat('M') }}</span></span><span class="min-w-0"><span class="block text-sm font-semibold truncate">{{ $event->title }}</span><span class="text-xs font-medium text-slate-400 tabular-nums">{{ $event->start_at->format('H:i') }} · {{ $event->location }}@unless($event->is_public) · internal @endunless</span></span><a href="{{ route('staff.kantor.kalender.edit', $event) }}" class="ml-auto p-1.5 rounded-lg text-slate-400 hover:text-sky-600 hover:bg-slate-50 flex-shrink-0" aria-label="Ubah jadwal {{ $event->title }}" title="Ubah jadwal"><i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i></a></li>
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
            { label: 'Permohonan layanan', data: data.letters, borderColor: '#1d6fd6', backgroundColor: 'rgba(29,111,214,.12)', fill: true, tension: .35, pointRadius: 4 },
            { label: 'Pengaduan', data: data.complaints, borderColor: '#0f766e', backgroundColor: 'rgba(15,118,110,.10)', fill: true, tension: .35, pointRadius: 4 },
        ] }, options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    })();
</script>
@endpush
