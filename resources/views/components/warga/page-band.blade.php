{{-- Pita judul halaman dalam + breadcrumb (terinspirasi pita biru website referensi). --}}
@props(['title' => '', 'crumbs' => []])

<section class="aurora">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 sm:py-10 relative">
        <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-2 text-xs font-medium text-gov-200">
                <li><a href="{{ route('public.home') }}" class="inline-flex items-center gap-1 hover:text-white" aria-label="Beranda"><i data-lucide="home" class="w-3.5 h-3.5"></i></a></li>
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
        <h1 class="font-display text-2xl font-bold mt-3 leading-tight">{{ $title }}</h1>
        <span class="title-bar mt-3"></span>
    </div>
</section>
