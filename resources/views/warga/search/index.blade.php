@extends('layouts.warga', ['title' => 'Pencarian', 'seo' => ['title' => $term !== '' ? 'Cari: '.$term : 'Pencarian', 'robots' => 'noindex,follow', 'description' => 'Pencarian berita, dokumen, layanan, informasi, dan program Desa Penambangan.']])

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-12">
    <form action="{{ route('public.search') }}" method="GET" class="card p-5 sm:p-6">
        <label for="q-page" class="kicker">Cari di portal desa</label>
        <div class="mt-2 flex items-center gap-3 rounded-lg border border-gov-100 px-4 py-3 focus-within:border-gov-500">
            <i data-lucide="search" class="w-5 h-5 text-gov-500"></i>
            <input id="q-page" name="q" value="{{ $term }}" type="search" placeholder="Berita, dokumen, layanan, program…" class="w-full outline-none bg-transparent" required minlength="2">
        </div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex gap-5 text-sm">
                <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="keyword" @checked($mode === 'keyword')> Kata kunci</label>
                <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="ai" @checked($mode === 'ai')> <span class="inline-flex items-center gap-1"><i data-lucide="sparkles" class="w-3.5 h-3.5 text-gov-500"></i> Pencarian AI (semantik)</span></label>
            </div>
            <button class="btn btn-primary">Cari</button>
        </div>
    </form>

    @if($term !== '')
        <p class="mt-6 text-sm text-slate-500"><strong class="text-gov-800">{{ $total }}</strong> hasil untuk "{{ $term }}" @if($mode === 'ai')<span class="chip ml-1"><i data-lucide="sparkles" class="w-3 h-3"></i> semantik</span>@endif</p>

        @if($results['documents']->isNotEmpty())
            <h2 class="font-display text-base font-semibold text-gov-800 mt-8 mb-3">Dokumen</h2>
            <div class="space-y-3">
                @foreach($results['documents'] as $hit)
                    <a href="{{ route('public.knowledge.show', $hit['document']->slug) }}" class="card card-lift p-4 block">
                        <p class="font-semibold text-gov-800">{{ $hit['document']->title }} <span class="chip ml-2">{{ $hit['document']->category->name ?? '' }}</span>@if($hit['score'])<span class="text-xs font-medium text-slate-400 ml-2 tabular-nums">relevansi {{ $hit['score'] }}</span>@endif</p>
                        <p class="text-sm text-slate-500 mt-1">@if($hit['page'])<span class="font-semibold">hlm. {{ $hit['page'] }}:</span> @endif{{ $hit['excerpt'] }}</p>
                    </a>
                @endforeach
            </div>
        @endif

        @if($results['news']->isNotEmpty())
            <h2 class="font-display text-base font-semibold text-gov-800 mt-8 mb-3">Berita</h2>
            <div class="grid sm:grid-cols-2 gap-4">@foreach($results['news'] as $item)<x-warga.news-card :news="$item" />@endforeach</div>
        @endif

        @if($results['services']->isNotEmpty())
            <h2 class="font-display text-base font-semibold text-gov-800 mt-8 mb-3">Layanan</h2>
            <div class="grid sm:grid-cols-2 gap-4">@foreach($results['services'] as $service)<a href="{{ route('public.layanan.ajukan', ['jenis' => $service->code]) }}" class="card card-lift p-4"><p class="font-semibold text-gov-800">{{ $service->name }}</p><p class="text-sm text-slate-500">Estimasi {{ $service->processing_days }} hari kerja</p></a>@endforeach</div>
        @endif

        @if($results['pages']->isNotEmpty())
            <h2 class="font-display text-base font-semibold text-gov-800 mt-8 mb-3">Informasi</h2>
            <div class="space-y-3">@foreach($results['pages'] as $page)<a href="{{ route('public.page', ['section' => $page->section, 'slug' => $page->slug]) }}" class="card card-lift p-4 block"><p class="font-semibold text-gov-800">{{ $page->title }}</p><p class="text-sm text-slate-500">{{ $page->summary }}</p></a>@endforeach</div>
        @endif

        @if($results['programs']->isNotEmpty())
            <h2 class="font-display text-base font-semibold text-gov-800 mt-8 mb-3">Program</h2>
            <div class="grid sm:grid-cols-2 gap-4">@foreach($results['programs'] as $program)<a href="{{ route('public.statistik', ['kind' => 'pembangunan']) }}" class="card card-lift p-4"><p class="font-semibold text-gov-800">{{ $program->name }}</p><p class="text-sm text-slate-500">Rp {{ number_format($program->budget_planned, 0, ',', '.') }}</p></a>@endforeach</div>
        @endif

        @if($total === 0)
            <div class="mt-10"><x-ui.empty-state icon="search-x" title="Tidak ada hasil" description="Coba kata kunci lain atau gunakan Pencarian AI, atau tanyakan langsung ke AI Desa." /></div>
        @endif
    @endif
</div>
@endsection
