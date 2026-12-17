@extends('layouts.warga', ['title' => $data['title'], 'breadcrumbs' => [['Data Statistik', null]], 'seo' => ['title' => $data['title'], 'description' => $data['description']]])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid lg:grid-cols-12 gap-10">
    <div class="lg:col-span-9 min-w-0">
        <p class="text-slate-500">{{ $data['description'] }}</p>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-6">
            @foreach($data['cards'] as $i => $card)
                <div class="card p-5 reveal" data-delay="{{ ($i % 3) + 1 }}"><p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p><p class="font-display text-2xl font-bold text-gov-800 mt-1 tabular-nums">{{ $card['value'] }}</p></div>
            @endforeach
        </div>

        <div class="grid md:grid-cols-2 gap-5 mt-6" id="chart-grid">
            @foreach($data['charts'] as $i => $chart)
                <div class="card p-5 {{ in_array($chart['type'], ['line', 'stacked']) || count($chart['labels']) > 8 ? 'md:col-span-2' : '' }}">
                    <h2 class="font-display text-base font-semibold text-gov-800">{{ $chart['title'] }}</h2>
                    <div class="relative mt-4" style="height: {{ (!empty($chart['horizontal']) ? max(240, count($chart['labels']) * 34) : 280) }}px"><canvas id="chart-{{ $i }}" role="img" aria-label="{{ $chart['title'] }}"></canvas></div>
                </div>
            @endforeach
        </div>

        <div class="card mt-6 overflow-hidden">
            <div class="table-scroll">
                <table class="w-full text-sm font-normal">
                    <thead class="bg-gov-50 text-gov-800"><tr>@foreach($data['table']['headers'] as $header)<th class="text-left font-semibold px-4 py-3 whitespace-nowrap">{{ $header }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-gov-100">
                        @forelse($data['table']['rows'] as $row)
                            <tr class="hover:bg-gov-50/50">@foreach($row as $cell)<td class="px-4 py-2.5 whitespace-nowrap tabular-nums">{{ is_numeric($cell) ? number_format($cell, 0, ',', '.') : $cell }}</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($data['table']['headers']) }}" class="px-4 py-8 text-center text-slate-400">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <p class="text-xs text-slate-400 mt-4">Seluruh data pada halaman ini adalah agregat dan data demo. Tidak ada data pribadi yang ditampilkan.</p>
    </div>

    <aside class="lg:col-span-3">
        <nav class="card p-5 sticky top-36" aria-label="Jenis statistik">
            <h2 class="sidebar-widget-title text-lg">Data Statistik</h2>
            <ul class="mt-3 space-y-1">
                @foreach($kinds as $key => $label)
                    <li>
                        <a href="{{ route('public.statistik', ['kind' => $key]) }}"
                           class="block rounded-lg px-3 py-2 text-sm transition {{ $kind === $key ? 'bg-gov-700 text-white font-semibold' : 'hover:bg-gov-50 text-slate-600' }}"
                           @if($kind === $key) aria-current="page" @endif>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </aside>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    (function () {
        if (!window.Chart) { return; }
        const charts = {{ \Illuminate\Support\Js::from($data['charts']) }};
        const palette = ['#1d6fd6', '#0284c7', '#0f766e', '#d97706', '#475569', '#059669', '#3b82f6', '#0e7490', '#e11d48', '#64748b'];
        Chart.defaults.font.family = 'Inter, sans-serif';
        Chart.defaults.color = '#475569';

        charts.forEach(function (chart, i) {
            const canvas = document.getElementById('chart-' + i);
            if (!canvas) { return; }
            let config;
            if (chart.type === 'doughnut') {
                config = { type: 'doughnut', data: { labels: chart.labels, datasets: [{ data: chart.data, backgroundColor: palette, borderWidth: 0 }] }, options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } } };
            } else if (chart.type === 'line') {
                config = { type: 'line', data: { labels: chart.labels, datasets: [{ data: chart.data, borderColor: '#1d6fd6', backgroundColor: 'rgba(29,111,214,.12)', fill: true, tension: .35, pointRadius: 4, pointBackgroundColor: '#1d6fd6' }] }, options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } };
            } else if (chart.type === 'stacked') {
                config = { type: 'bar', data: { labels: chart.labels, datasets: chart.series.map(function (s, k) { return { label: s.label, data: s.data, backgroundColor: palette[k], borderRadius: 6 }; }) }, options: { maintainAspectRatio: false, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } } } };
            } else {
                config = { type: 'bar', data: { labels: chart.labels, datasets: [{ data: chart.data, backgroundColor: chart.labels.map(function (_, k) { return palette[k % palette.length]; }), borderRadius: 8 }] }, options: { maintainAspectRatio: false, indexAxis: chart.horizontal ? 'y' : 'x', plugins: { legend: { display: false } }, scales: { [chart.horizontal ? 'x' : 'y']: { beginAtZero: true } } } };
            }
            new Chart(canvas, config);
        });
    })();
</script>
@endpush
