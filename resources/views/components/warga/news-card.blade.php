{{-- Kartu berita. Props: news (App\Models\News), featured (bool). Tanpa foto -> latar gradien futuristik. --}}
@props(['news', 'featured' => false])

<a href="{{ route('public.berita.show', $news->slug) }}" class="card card-lift group flex flex-col overflow-hidden h-full {{ $featured ? 'md:flex-row' : '' }}">
    <div class="relative overflow-hidden {{ $featured ? 'md:w-1/2 aspect-[16/10] md:aspect-auto md:min-h-[260px]' : 'aspect-[16/10]' }}">
        @if($news->thumb_url)
            <img src="{{ $news->thumb_url }}" alt="{{ $news->image_alt ?: $news->title }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-700">
        @else
            <div class="absolute inset-0 flex items-center justify-center text-white/80" style="background: linear-gradient(135deg, var(--secondary), var(--primary) 70%, var(--accent));">
                <i data-lucide="newspaper" class="w-12 h-12"></i>
            </div>
        @endif
        <span class="absolute left-3 top-3 chip glass">{{ $news->category_label }}</span>
    </div>
    <div class="p-5 flex flex-col flex-1 {{ $featured ? 'md:w-1/2 md:p-8 justify-center' : '' }}">
        <p class="text-xs text-slate-500 flex items-center gap-3">
            <span class="inline-flex items-center gap-1"><i data-lucide="calendar" class="w-3.5 h-3.5"></i>{{ optional($news->published_at)->translatedFormat('d F Y') }}</span>
            <span class="inline-flex items-center gap-1"><i data-lucide="clock" class="w-3.5 h-3.5"></i>{{ $news->read_time }} mnt baca</span>
        </p>
        <h3 class="font-display font-bold text-gov-800 mt-2 group-hover:text-gov-600 transition {{ $featured ? 'text-2xl leading-snug' : 'text-lg leading-snug line-clamp-2' }}">{{ $news->title }}</h3>
        <p class="text-sm text-slate-600 mt-2 {{ $featured ? 'line-clamp-3' : 'line-clamp-3' }}">{{ $news->excerpt }}</p>
        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-gov-600">Baca selengkapnya <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition"></i></span>
    </div>
</a>
