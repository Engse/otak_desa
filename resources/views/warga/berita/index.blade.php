@extends('layouts.warga', [
    'title' => $activeCategory ? 'Berita: '.$activeCategory->name : 'Berita Desa',
    'breadcrumbs' => [['Berita', $activeCategory ? route('public.berita.index') : null]],
    'seo' => ['title' => $activeCategory ? 'Berita '.$activeCategory->name : 'Berita Desa Penambangan', 'description' => 'Kabar terbaru, kegiatan, pengumuman, dan pembangunan Desa Penambangan.'],
])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid lg:grid-cols-12 gap-10">
    <div class="lg:col-span-8">
        @if($term !== '' || $tag)
            <p class="mb-6 text-sm text-slate-500">
                @if($term !== '')Hasil pencarian untuk <strong class="text-gov-800">"{{ $term }}"</strong>.@endif
                @if($tag)Berita dengan tag <strong class="text-gov-800">#{{ $tag }}</strong>.@endif
                <a href="{{ route('public.berita.index') }}" class="text-gov-600 hover:underline ml-1">Reset</a>
            </p>
        @endif

        @if($news->isEmpty())
            <x-ui.empty-state title="Belum ada berita" description="Berita yang cocok belum tersedia. Coba kata kunci atau kategori lain." />
        @else
            @if($news->currentPage() === 1 && $term === '' && ! $tag && ! $activeCategory)
                <div class="mb-6 reveal"><x-warga.news-card :news="$news->first()" :featured="true" /></div>
                <div class="grid sm:grid-cols-2 gap-6">
                    @foreach($news->slice(1) as $i => $item)
                        <div class="reveal" data-delay="{{ ($i % 2) + 1 }}"><x-warga.news-card :news="$item" /></div>
                    @endforeach
                </div>
            @else
                <div class="grid sm:grid-cols-2 gap-6">
                    @foreach($news as $i => $item)
                        <div class="reveal" data-delay="{{ ($i % 2) + 1 }}"><x-warga.news-card :news="$item" /></div>
                    @endforeach
                </div>
            @endif
            <div class="mt-10">{{ $news->links() }}</div>
        @endif
    </div>

    <aside class="lg:col-span-4 space-y-6" aria-label="Sidebar berita">
        <form action="{{ route('public.berita.index') }}" method="GET" class="card p-5">
            <label for="cari-berita" class="sidebar-widget-title text-lg">Cari Berita</label>
            @if($activeCategory)<input type="hidden" name="kategori" value="{{ $activeCategory->slug }}">@endif
            <div class="mt-3 flex items-center gap-2 rounded-xl border border-gov-100 px-3 py-2 focus-within:border-gov-500">
                <i data-lucide="search" class="w-4 h-4 text-gov-500"></i>
                <input id="cari-berita" type="search" name="q" value="{{ $term }}" placeholder="Ketik kata kunci…" class="w-full outline-none text-sm bg-transparent">
            </div>
        </form>

        <div class="card p-5">
            <h2 class="sidebar-widget-title text-lg">Kategori</h2>
            <ul class="mt-3 divide-y divide-dashed divide-gov-100">
                <li><a href="{{ route('public.berita.index') }}" class="flex justify-between py-2.5 text-sm hover:text-gov-600 {{ ! $activeCategory ? 'font-bold text-gov-700' : '' }}">Semua Berita</a></li>
                @foreach($categories as $category)
                    <li><a href="{{ route('public.berita.index', ['kategori' => $category->slug]) }}" class="flex justify-between py-2.5 text-sm hover:text-gov-600 {{ $activeCategory?->id === $category->id ? 'font-bold text-gov-700' : '' }}"><span>{{ $category->name }}</span><span class="text-slate-400">({{ $category->news_count }})</span></a></li>
                @endforeach
            </ul>
        </div>

        <a href="{{ route('public.agenda') }}" class="card card-lift p-5 flex items-center gap-4"><span class="icon-chip"><i data-lucide="calendar-days" class="w-5 h-5"></i></span><span><span class="block font-semibold text-gov-800">Agenda Kegiatan</span><span class="text-xs text-slate-500">Lihat kalender kegiatan desa</span></span></a>
    </aside>
</div>
@endsection
