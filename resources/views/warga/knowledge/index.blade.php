@extends('layouts.warga', ['title' => $activeCategory ? 'Dokumen: '.$activeCategory->name : 'Dokumen Publik', 'breadcrumbs' => [['Dokumen', $activeCategory ? route('public.knowledge.index') : null]], 'seo' => ['title' => 'Dokumen Publik Desa', 'description' => 'RPJMDes, RKPDes, APBDes, peraturan desa, SOP, dan laporan Desa Penambangan yang dapat dicari dan diunduh.']])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <form method="GET" action="{{ route('public.knowledge.index') }}" class="card p-4 sm:p-5 flex flex-wrap gap-3 items-center">
        <div class="flex-1 min-w-[14rem] flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 focus-within:border-sky-500">
            <i data-lucide="search" class="w-4 h-4 text-gov-500"></i>
            <label for="q" class="sr-only">Cari dokumen</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="Cari judul atau deskripsi dokumen…" class="w-full outline-none text-sm bg-transparent">
        </div>
        <select name="category" aria-label="Kategori" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            <option value="">Semua kategori</option>
            @foreach($categories as $category)<option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>@endforeach
        </select>
        <select name="year" aria-label="Tahun" class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            <option value="">Semua tahun</option>
            @foreach($years as $year)<option value="{{ $year }}" @selected((string) request('year') === (string) $year)>{{ $year }}</option>@endforeach
        </select>
        <button class="btn btn-primary">Cari</button>
    </form>

    <div class="flex flex-wrap gap-2 mt-5">
        <a href="{{ route('public.knowledge.index') }}" class="chip {{ ! $activeCategory ? '!bg-gov-700 !text-white' : '' }}">Semua</a>
        @foreach($categories as $category)
            <a href="{{ route('public.knowledge.index', ['category' => $category->slug]) }}" class="chip {{ $activeCategory?->id === $category->id ? '!bg-gov-700 !text-white' : '' }}">{{ $category->name }}</a>
        @endforeach
    </div>

    @if($documents->isEmpty())
        <div class="mt-10"><x-ui.empty-state title="Dokumen tidak ditemukan" description="Coba kata kunci atau filter lain." /></div>
    @else
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-8">
            @foreach($documents as $i => $document)
                <a href="{{ route('public.knowledge.show', $document->slug) }}" class="card card-lift p-5 flex flex-col reveal" data-delay="{{ ($i % 3) + 1 }}">
                    <div class="flex items-center justify-between">
                        <span class="icon-chip"><i data-lucide="{{ $document->category->icon ?? 'file-text' }}" class="w-5 h-5"></i></span>
                        <span class="chip">{{ $document->category->name ?? 'Dokumen' }}</span>
                    </div>
                    <h2 class="font-display text-base font-semibold text-gov-800 mt-4 line-clamp-2">{{ $document->title }}</h2>
                    <p class="text-sm text-slate-500 mt-1 line-clamp-2 flex-1">{{ $document->description }}</p>
                    <p class="text-xs text-slate-400 mt-4 flex items-center gap-3"><span>{{ $document->period }}</span><span class="uppercase">{{ $document->file_type }}</span><span>{{ number_format($document->file_size / 1024, 0) }} KB</span></p>
                </a>
            @endforeach
        </div>
        <div class="mt-10">{{ $documents->links() }}</div>
    @endif
</div>
@endsection
