@extends('layouts.warga', ['title' => 'Galeri Kegiatan', 'breadcrumbs' => [['Berita', route('public.berita.index')]], 'seo' => ['title' => 'Galeri Kegiatan Desa', 'description' => 'Foto kegiatan, pembangunan, pelayanan, sosial, dan budaya Desa Penambangan.']])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12" x-data="{ open: false, src: '', title: '' }" @keydown.escape.window="open = false">
    <div class="flex flex-wrap gap-2 mb-8">
        <a href="{{ route('public.galeri') }}" class="chip {{ ! $activeCategory ? '!bg-gov-700 !text-white' : '' }}">Semua</a>
        @foreach($categories as $slug => $label)
            <a href="{{ route('public.galeri', ['kategori' => $slug]) }}" class="chip {{ $activeCategory === $slug ? '!bg-gov-700 !text-white' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if($items->isEmpty())
        <x-ui.empty-state icon="image-off" title="Belum ada foto" description="Galeri pada kategori ini belum tersedia." />
    @else
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach($items as $i => $item)
                <button type="button" @click="open = true; src = '{{ $item->media->url }}'; title = {{ \Illuminate\Support\Js::from($item->title) }}" class="group relative rounded-2xl overflow-hidden aspect-[4/3] text-left reveal" data-delay="{{ ($i % 4) + 1 }}" aria-label="Perbesar foto {{ $item->title }}">
                    <img src="{{ $item->media->url }}" alt="{{ $item->media->alt_text ?: $item->title }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition duration-700">
                    <span class="absolute inset-0 bg-gradient-to-t from-black/70 via-transparent opacity-0 group-hover:opacity-100 transition"></span>
                    <span class="absolute inset-x-0 bottom-0 p-3 text-xs text-white translate-y-2 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition"><span class="font-semibold block">{{ $item->title }}</span><span class="opacity-80">{{ $categories[$item->category] ?? $item->category }}</span></span>
                </button>
            @endforeach
        </div>
        <div class="mt-10">{{ $items->links() }}</div>
    @endif

    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/85 backdrop-blur-sm" @click.self="open = false" role="dialog" aria-modal="true">
        <figure class="max-w-4xl w-full">
            <img :src="src" :alt="title" class="w-full rounded-2xl shadow-2xl">
            <figcaption class="text-center text-white mt-3 font-semibold" x-text="title"></figcaption>
        </figure>
        <button type="button" @click="open = false" class="absolute top-5 right-5 w-11 h-11 rounded-full bg-white/15 text-white hover:bg-white/30 flex items-center justify-center" aria-label="Tutup"><i data-lucide="x" class="w-5 h-5"></i></button>
    </div>
</div>
@endsection
