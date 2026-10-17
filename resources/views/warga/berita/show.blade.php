@php
    $isPreview = $preview ?? false;
    $imageUrl = $news->image_url ? url($news->image_url) : null;
    $shareUrl = urlencode(route('public.berita.show', $news->slug));
    $shareText = urlencode($news->title);
@endphp
@extends('layouts.warga', [
    'title' => $news->title,
    'breadcrumbs' => [['Berita', route('public.berita.index')], [$news->category_label, $news->newsCategory ? route('public.berita.index', ['kategori' => $news->newsCategory->slug]) : null]],
    'seo' => [
        'title' => $news->seo_title ?: $news->title,
        'description' => $news->meta_description ?: $news->excerpt,
        'image' => $imageUrl,
        'type' => 'article',
        'robots' => $isPreview ? 'noindex,nofollow' : 'index,follow',
        'jsonld' => [
            '@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $news->title,
            'datePublished' => optional($news->published_at)->toIso8601String(), 'dateModified' => optional($news->updated_at)->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $news->author_label],
            'publisher' => ['@type' => 'Organization', 'name' => config('portal.name')],
            'image' => $imageUrl ? [$imageUrl] : [], 'description' => $news->excerpt,
        ],
    ],
])

@section('content')
@if($isPreview)
    <div class="bg-amber-100 text-amber-900 text-sm text-center py-2 font-semibold">Mode pratinjau — status berita: {{ $news->status_label }}. Halaman ini belum tentu tampil untuk warga.</div>
@endif

<article class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid lg:grid-cols-12 gap-10" itemscope itemtype="https://schema.org/NewsArticle">
    <div class="lg:col-span-8 min-w-0">
        <div class="flex flex-wrap items-center gap-3 text-sm text-slate-500">
            <span class="chip">{{ $news->category_label }}</span>
            <span class="inline-flex items-center gap-1"><i data-lucide="calendar" class="w-4 h-4"></i><time datetime="{{ optional($news->published_at)->toIso8601String() }}" itemprop="datePublished">{{ optional($news->published_at)->translatedFormat('d F Y') ?? 'Belum terbit' }}</time></span>
            <span class="inline-flex items-center gap-1"><i data-lucide="user" class="w-4 h-4"></i>{{ $news->author_label }}</span>
            <span class="inline-flex items-center gap-1"><i data-lucide="eye" class="w-4 h-4"></i>{{ number_format($news->views_count, 0, ',', '.') }} dibaca</span>
            <span class="inline-flex items-center gap-1"><i data-lucide="clock" class="w-4 h-4"></i>{{ $news->read_time }} menit baca</span>
        </div>

        <h2 class="font-display text-3xl sm:text-4xl font-extrabold text-gov-800 leading-tight mt-5" itemprop="headline">{{ $news->title }}</h2>

        @if($news->image_url)
            <figure class="mt-8">
                <img src="{{ $news->image_url }}" alt="{{ $news->image_alt ?: $news->title }}" class="w-full rounded-3xl shadow-2xl" itemprop="image">
                @if($news->image_caption)<figcaption class="text-sm text-slate-500 mt-2 text-center">{{ $news->image_caption }}</figcaption>@endif
            </figure>
        @endif

        <div class="prose-desa mt-8" itemprop="articleBody">{!! $news->content !!}</div>

        @if(!empty($news->gallery))
            <h3 class="font-display text-xl font-bold text-gov-800 mt-12 mb-4">Galeri</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($news->gallery as $photo)
                    <img src="{{ asset('storage/'.ltrim($photo['path'], '/')) }}" alt="{{ $photo['alt'] ?? $news->title }}" loading="lazy" class="rounded-2xl aspect-[4/3] object-cover w-full">
                @endforeach
            </div>
        @endif

        @if($news->tags->isNotEmpty())
            <div class="mt-10 flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold text-gov-800 mr-1">Tag:</span>
                @foreach($news->tags as $tag)
                    <a href="{{ route('public.berita.index', ['tag' => $tag->slug]) }}" class="chip hover:bg-gov-100">#{{ $tag->name }}</a>
                @endforeach
            </div>
        @endif

        <div class="mt-8 card p-5 flex flex-wrap items-center gap-3" x-data="{ copied: false }">
            <span class="text-sm font-semibold text-gov-800 mr-2">Bagikan:</span>
            <a class="btn btn-outline !py-2 !px-4 text-sm" href="https://wa.me/?text={{ $shareText }}%20{{ $shareUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>
            <a class="btn btn-outline !py-2 !px-4 text-sm" href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer">Facebook</a>
            <a class="btn btn-outline !py-2 !px-4 text-sm" href="https://twitter.com/intent/tweet?text={{ $shareText }}&url={{ $shareUrl }}" target="_blank" rel="noopener noreferrer">X</a>
            <button type="button" class="btn btn-outline !py-2 !px-4 text-sm" @click="navigator.clipboard.writeText('{{ route('public.berita.show', $news->slug) }}'); copied = true; setTimeout(() => copied = false, 1800)">
                <span x-show="!copied">Salin tautan</span><span x-show="copied" x-cloak>Tersalin ✓</span>
            </button>
        </div>

        @if($related->isNotEmpty())
            <section class="mt-14" aria-label="Berita terkait">
                <h3 class="font-display text-2xl font-extrabold text-gov-800 mb-6">Berita terkait</h3>
                <div class="grid sm:grid-cols-3 gap-5">
                    @foreach($related as $item)<x-warga.news-card :news="$item" />@endforeach
                </div>
            </section>
        @endif
    </div>

    <aside class="lg:col-span-4 space-y-6">
        <div class="card p-5">
            <h2 class="sidebar-widget-title text-lg">Kategori</h2>
            <ul class="mt-3 divide-y divide-dashed divide-gov-100">
                @foreach($categoryCounts as $category)
                    <li><a href="{{ route('public.berita.index', ['kategori' => $category->slug]) }}" class="flex justify-between py-2.5 text-sm hover:text-gov-600"><span>{{ $category->name }}</span><span class="text-slate-400">({{ $category->news_count }})</span></a></li>
                @endforeach
            </ul>
        </div>
        <p class="text-xs text-slate-400">{{ $news->source_label }}</p>
    </aside>
</article>
@endsection
