@extends('layouts.app', ['title' => 'Data Science'])

@section('content')
@php
    $k = $data['kpis'];
    $money = fn ($n) => $n >= 1_000_000_000 ? 'Rp '.rtrim(rtrim(number_format($n / 1_000_000_000, 2, ',', '.'), '0'), ',').' M' : 'Rp '.number_format($n / 1_000_000, 0, ',', '.').' jt';
    $severity = ['critical' => 'border-rose-300 bg-rose-50 text-rose-900', 'warning' => 'border-amber-300 bg-amber-50 text-amber-900', 'info' => 'border-sky-200 bg-sky-50 text-sky-900'];
@endphp

<div class="mb-6">
    <h2 class="font-display text-2xl font-bold">Data Science &amp; Analitik Desa</h2>
    <p class="text-sm font-normal text-slate-500">EDA ringan, KPI, tren, deteksi anomali (z-score), dan prakiraan linear sederhana — dihitung dari data agregat. Prakiraan bersifat indikatif.</p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 gap-4 mb-6">
    <x-ui.stat-card :value="number_format($k['population'], 0, ',', '.')" label="Penduduk" icon="users" color="#1d6fd6" />
    <x-ui.stat-card :value="$k['letters_total']" label="Permohonan layanan" icon="file-text" color="#0284c7" />
    <x-ui.stat-card :value="$k['letters_completion_rate'].'%'" label="Tingkat selesai" icon="badge-check" color="#059669" />
    <x-ui.stat-card :value="$k['avg_processing_days'].' hr'" label="Rata-rata waktu proses" icon="timer" color="#d97706" />
    <x-ui.stat-card :value="$k['sla_breaches']" label="Melewati SLA" icon="alarm-clock" color="#ea580c" />
    <x-ui.stat-card :value="$k['complaints_resolution_rate'].'%'" label="Pengaduan tuntas" icon="message-circle-heart" color="#0f766e" />
    <x-ui.stat-card :value="$k['avg_program_progress'].'%'" label="Rata-rata progres program" icon="hard-hat" color="#2563eb" />
    <x-ui.stat-card :value="$k['budget_percent'].'%'" label="Realisasi belanja" icon="wallet" color="#0d9488" />
</div>

<div class="grid xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        <div class="panel p-6">
            <p class="font-display font-semibold text-base">Tren Pelayanan &amp; Pengaduan + Prakiraan 3 Bulan</p>
            <p class="text-xs font-medium text-slate-400 mb-4">{{ $data['forecast']['method'] }}</p>
            <div style="height: 300px"><canvas id="dsTrend" role="img" aria-label="Tren dan prakiraan"></canvas></div>
        </div>
        <div class="grid md:grid-cols-2 gap-6">
            <div class="panel p-6"><p class="font-display text-base font-semibold">Tren Progres Pembangunan (rata-rata laporan)</p><div class="mt-3" style="height: 220px"><canvas id="dsDev" role="img" aria-label="Tren progres pembangunan"></canvas></div></div>
            <div class="panel p-6"><p class="font-display text-base font-semibold">Realisasi Belanja Bulanan {{ $data['budget']['summary']['year'] }} (juta Rp)</p><div class="mt-3" style="height: 220px"><canvas id="dsBudget" role="img" aria-label="Realisasi belanja bulanan"></canvas></div></div>
            <div class="panel p-6"><p class="font-display text-base font-semibold">Pengaduan per Kategori</p><div class="mt-3" style="height: 240px"><canvas id="dsComplaint" role="img" aria-label="Pengaduan per kategori"></canvas></div></div>
            <div class="panel p-6">
                <p class="font-display text-base font-semibold">Kelengkapan Dokumen {{ $data['completeness']['year'] }}</p>
                <p class="text-2xl font-display font-bold mt-2 tabular-nums">{{ $data['completeness']['score'] }}%</p>
                <p class="text-xs font-medium text-slate-400 tabular-nums">kategori dokumen yang sudah memiliki dokumen terbit · {{ $data['completeness']['active_alerts'] }} peringatan dokumen aktif</p>
                <ul class="mt-3 space-y-1.5 text-sm max-h-40 overflow-y-auto scroll-thin">@foreach($data['completeness']['rows'] as $row)<li class="flex items-center justify-between"><span>{{ $row['name'] }}</span><span class="px-2 py-0.5 rounded-md text-xs font-semibold tabular-nums {{ $row['count'] ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $row['count'] ?: 'belum ada' }}</span></li>@endforeach</ul>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="panel p-6">
            <p class="font-display font-semibold text-base mb-3">Deteksi Anomali</p>
            @forelse($data['anomalies'] as $anomaly)
                <div class="rounded-lg border px-4 py-3 mb-2.5 text-sm {{ $severity[$anomaly['severity']] ?? $severity['info'] }}"><p class="font-semibold text-xs uppercase tracking-wider opacity-80">{{ $anomaly['area'] }} · {{ $anomaly['title'] }}</p><p class="mt-0.5">{{ $anomaly['detail'] }}</p></div>
            @empty
                <p class="text-sm text-slate-400">Tidak ada anomali terdeteksi pada data saat ini.</p>
            @endforelse
        </div>
        <div class="panel p-6">
            <p class="font-display font-semibold text-base mb-3">Insight Terstruktur</p>
            <ul class="space-y-2 text-sm">@foreach($insights as $insight)<li class="flex gap-2"><i data-lucide="{{ $insight['icon'] }}" class="w-4 h-4 mt-0.5 text-sky-500 flex-shrink-0"></i><span>{{ $insight['text'] }}</span></li>@endforeach</ul>
        </div>
        <x-staff.ai-analysis :url="route('staff.data-science.analyze')" />
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        if (!window.Chart) { return; }
        const d = {{ \Illuminate\Support\Js::from([
            'labels' => $data['labels'], 'letters' => $data['letters'], 'complaints' => $data['complaints'], 'forecast' => $data['forecast'],
            'dev' => $data['development'], 'budget' => $data['budget']['monthly_million'], 'budgetLabels' => $data['budget']['labels'],
            'categories' => collect($data['complaint_categories'])->mapWithKeys(fn ($v, $k) => [(\App\Http\Controllers\ComplaintController::CATEGORIES[$k] ?? $k) => $v])->all(),
        ]) }};
        Chart.defaults.font.family = 'Inter, sans-serif';
        const pad = (arr, n) => arr.concat(Array(n).fill(null));
        const all = d.labels.concat(d.forecast.labels);
        const lastIdx = d.labels.length - 1;
        const bridge = (history, forecast) => { const out = Array(history.length - 1).fill(null); out.push(history[history.length - 1]); return out.concat(forecast); };

        new Chart(document.getElementById('dsTrend'), { type: 'line', data: { labels: all, datasets: [
            { label: 'Layanan', data: pad(d.letters, 3), borderColor: '#1d6fd6', backgroundColor: 'rgba(29,111,214,.12)', fill: true, tension: .35, pointRadius: 4 },
            { label: 'Prakiraan layanan', data: bridge(d.letters, d.forecast.letters), borderColor: '#1d6fd6', borderDash: [6, 6], pointStyle: 'rectRot', tension: .35, fill: false },
            { label: 'Pengaduan', data: pad(d.complaints, 3), borderColor: '#0f766e', tension: .35, pointRadius: 4, fill: false },
            { label: 'Prakiraan pengaduan', data: bridge(d.complaints, d.forecast.complaints), borderColor: '#0f766e', borderDash: [6, 6], pointStyle: 'rectRot', tension: .35, fill: false },
        ] }, options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });

        new Chart(document.getElementById('dsDev'), { type: 'line', data: { labels: d.dev.labels, datasets: [{ data: d.dev.avg, borderColor: '#0d9488', backgroundColor: 'rgba(13,148,136,.12)', fill: true, tension: .35, spanGaps: true, pointRadius: 4 }] }, options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } } });
        new Chart(document.getElementById('dsBudget'), { type: 'bar', data: { labels: d.budgetLabels, datasets: [{ data: d.budget, backgroundColor: '#0284c7', borderRadius: 6 }] }, options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } } });
        new Chart(document.getElementById('dsComplaint'), { type: 'bar', data: { labels: Object.keys(d.categories), datasets: [{ data: Object.values(d.categories), backgroundColor: '#0f766e', borderRadius: 6 }] }, options: { maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } } });
    })();
</script>
@endpush
