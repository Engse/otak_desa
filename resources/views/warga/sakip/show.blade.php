@extends('layouts.warga', ['title' => 'SAKIP '.$year, 'breadcrumbs' => [['Dokumen', route('public.knowledge.index')]], 'seo' => ['title' => 'SAKIP '.$year.' — Kinerja & Anggaran Desa', 'description' => 'Program, target, realisasi, anggaran, progres pembangunan, dan laporan kinerja Desa Penambangan tahun '.$year.'.']])

@section('content')
@php
    $money = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $docTypes = ['perjanjian_kinerja' => 'Perjanjian Kinerja', 'laporan_kinerja' => 'Laporan Kinerja', 'rencana_kinerja' => 'Rencana Kinerja'];
    $performance = $reports->firstWhere('doc_type', 'laporan_kinerja');
    $statusLabels = ['planned' => 'Rencana', 'ongoing' => 'Berjalan', 'completed' => 'Selesai', 'delayed' => 'Terhambat'];
    $componentLabels = ['pendapatan' => 'Pendapatan', 'belanja' => 'Belanja', 'pembiayaan' => 'Pembiayaan'];
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="flex flex-wrap gap-2 mb-8" role="tablist" aria-label="Pilih tahun">
        @foreach($years as $y)
            <a href="{{ route('public.sakip', ['year' => $y]) }}" class="px-4 py-2 rounded-lg text-sm font-semibold transition tabular-nums {{ $y === $year ? 'bg-gov-700 text-white shadow-sm' : 'bg-gov-50 text-gov-700 hover:bg-gov-100' }}">{{ $y }}</a>
        @endforeach
    </div>

    <div class="grid sm:grid-cols-3 gap-4">
        <div class="card p-5"><p class="text-xs font-medium text-slate-500">Target kinerja</p><p class="font-display text-2xl font-bold text-gov-800 mt-1 tabular-nums">{{ $performance?->target_value !== null ? rtrim(rtrim(number_format($performance->target_value, 1), '0'), '.').'%' : '-' }}</p></div>
        <div class="card p-5"><p class="text-xs font-medium text-slate-500">Realisasi / capaian</p><p class="font-display text-2xl font-bold text-gov-800 mt-1 tabular-nums">{{ $performance?->realized_value !== null ? rtrim(rtrim(number_format($performance->realized_value, 1), '0'), '.').'%' : 'Belum ada' }}</p></div>
        <div class="card p-5"><p class="text-xs font-medium text-slate-500">Skor kinerja</p><p class="font-display text-2xl font-bold text-gov-800 mt-1 tabular-nums">{{ $performance?->performance_score !== null ? number_format($performance->performance_score, 1) : '-' }}</p></div>
    </div>

    <section class="mt-10" aria-labelledby="sakip-laporan">
        <h2 id="sakip-laporan" class="font-display text-base font-semibold text-gov-800 mb-4">Laporan &amp; Perjanjian Kinerja</h2>
        <div class="card divide-y divide-gov-100">
            @forelse($reports as $report)
                <div class="p-5 flex flex-wrap items-center justify-between gap-3">
                    <div><p class="font-semibold text-gov-800">{{ $report->title }}</p><p class="text-xs text-slate-500">{{ $docTypes[$report->doc_type] ?? $report->doc_type }} · {{ $report->summary }}</p></div>
                    @if($report->document)<a href="{{ route('public.knowledge.show', $report->document->slug) }}" class="btn btn-outline !py-2 text-sm"><i data-lucide="file-text" class="w-4 h-4"></i> Dokumen</a>@endif
                </div>
            @empty
                <p class="p-5 text-sm text-slate-500">Belum ada laporan untuk tahun ini.</p>
            @endforelse
        </div>
    </section>

    <section class="mt-10" aria-labelledby="sakip-program">
        <h2 id="sakip-program" class="font-display text-base font-semibold text-gov-800 mb-4">Program, Target &amp; Progres Pembangunan</h2>
        <div class="card overflow-hidden"><div class="table-scroll">
            <table class="w-full text-sm font-normal">
                <thead class="bg-gov-50 text-gov-800"><tr><th class="text-left px-4 py-3">Program</th><th class="text-left px-4 py-3">Status</th><th class="text-right px-4 py-3">Anggaran</th><th class="px-4 py-3 w-56">Progres (target 100%)</th></tr></thead>
                <tbody class="divide-y divide-gov-100">
                    @forelse($programs as $program)
                        @php $progress = (int) ($program->developmentProgresses->first()?->percentage ?? 0); @endphp
                        <tr><td class="px-4 py-3 font-semibold text-gov-800">{{ $program->name }}</td><td class="px-4 py-3"><span class="chip">{{ $statusLabels[$program->status] ?? $program->status }}</span></td><td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $money($program->budget_planned) }}</td>
                            <td class="px-4 py-3"><div class="progress"><span style="width: {{ $progress }}%"></span></div><p class="text-xs font-medium text-right text-slate-500 mt-1 tabular-nums">{{ $progress }}%</p></td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Tidak ada program pada tahun ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div></div>
    </section>

    <section class="mt-10" aria-labelledby="sakip-anggaran">
        <h2 id="sakip-anggaran" class="font-display text-base font-semibold text-gov-800 mb-4">Anggaran &amp; Realisasi (APBDes)</h2>
        @forelse($apbdes as $component => $items)
            @php $budgetSum = $items->sum('budget'); $realizedSum = $items->sum('realized'); @endphp
            <details class="card mb-4 group" {{ $component === 'belanja' ? 'open' : '' }}>
                <summary class="p-5 cursor-pointer flex flex-wrap items-center justify-between gap-3 list-none">
                    <span class="font-display text-base font-semibold text-gov-800">{{ $componentLabels[$component] ?? ucfirst($component) }}</span>
                    <span class="text-sm text-slate-500 tabular-nums">{{ $money($realizedSum) }} dari {{ $money($budgetSum) }} · <strong class="text-gov-700">{{ $budgetSum > 0 ? round($realizedSum / $budgetSum * 100, 1) : 0 }}%</strong></span>
                </summary>
                <div class="table-scroll border-t border-gov-100"><table class="w-full text-sm font-normal">
                    <thead class="bg-gov-50"><tr><th class="text-left px-4 py-2.5">Uraian</th><th class="text-right px-4 py-2.5">Anggaran</th><th class="text-right px-4 py-2.5">Realisasi</th><th class="text-right px-4 py-2.5">%</th></tr></thead>
                    <tbody class="divide-y divide-gov-100">@foreach($items as $item)<tr><td class="px-4 py-2.5">{{ $item->name }}<span class="block text-xs font-medium text-slate-400">{{ $item->category }}</span></td><td class="px-4 py-2.5 text-right whitespace-nowrap tabular-nums">{{ $money($item->budget) }}</td><td class="px-4 py-2.5 text-right whitespace-nowrap tabular-nums">{{ $money($item->realized) }}</td><td class="px-4 py-2.5 text-right font-semibold tabular-nums">{{ $item->percentage }}%</td></tr>@endforeach</tbody>
                </table></div>
            </details>
        @empty
            <p class="text-sm text-slate-500">Data APBDes untuk tahun {{ $year }} belum tersedia.</p>
        @endforelse
    </section>

    @if($documents->isNotEmpty())
        <section class="mt-10">
            <h2 class="font-display text-base font-semibold text-gov-800 mb-4">Dokumen {{ $year }}</h2>
            <div class="grid sm:grid-cols-2 gap-4">@foreach($documents as $document)<a href="{{ route('public.knowledge.show', $document->slug) }}" class="card card-lift p-4 flex items-center gap-3"><span class="icon-chip !w-10 !h-10"><i data-lucide="file-text" class="w-4 h-4"></i></span><span class="min-w-0"><span class="block font-semibold text-gov-800 truncate">{{ $document->title }}</span><span class="text-xs text-slate-500">{{ $document->category->name ?? '' }}</span></span></a>@endforeach</div>
        </section>
    @endif
</div>
@endsection
