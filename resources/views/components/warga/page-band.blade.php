{{-- Pita judul halaman dalam + breadcrumb (terinspirasi pita biru website referensi). --}}
@props(['title' => '', 'crumbs' => []])

<section class="aurora">
    <div class="blob w-72 h-72 -top-24 -left-10" style="background: rgba(34,211,238,.55)"></div>
    <div class="blob w-64 h-64 -bottom-24 right-10" style="background: rgba(124,92,255,.5); animation-delay: -6s"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14 relative">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-2 text-sm text-gov-200">
                <li><a href="{{ route('public.home') }}" class="inline-flex items-center gap-1 hover:text-white" aria-label="Beranda"><i data-lucide="home" class="w-4 h-4"></i></a></li>
                @foreach($crumbs as $crumb)
                    <li class="opacity-50" aria-hidden="true">/</li>
                    <li>
                        @if(!empty($crumb[1]))
                            <a href="{{ $crumb[1] }}" class="hover:text-white">{{ $crumb[0] }}</a>
                        @else
                            <span>{{ $crumb[0] }}</span>
                        @endif
                    </li>
                @endforeach
                <li class="opacity-50" aria-hidden="true">/</li>
                <li aria-current="page" class="text-white font-semibold truncate max-w-[60vw]">{{ $title }}</li>
            </ol>
        </nav>
        <h1 class="font-display text-3xl sm:text-4xl font-extrabold mt-4 leading-tight">{{ $title }}</h1>
        <span class="title-bar mt-4"></span>
    </div>
</section>
