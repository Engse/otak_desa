@extends('layouts.warga', ['title' => $sectionLabel, 'seo' => ['title' => $sectionLabel, 'description' => 'Daftar halaman '.$sectionLabel.' Desa Penambangan.']])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($pages as $i => $page)
            <a href="{{ route('public.page', ['section' => $section, 'slug' => $page->slug]) }}" class="card card-lift p-6 reveal" data-delay="{{ ($i % 3) + 1 }}">
                <span class="icon-chip"><i data-lucide="{{ $sectionIcon }}" class="w-5 h-5"></i></span>
                <h2 class="font-display text-base font-semibold text-gov-800 mt-4">{{ $page->title }}</h2>
                <p class="text-sm text-slate-500 mt-1 line-clamp-3">{{ $page->summary }}</p>
                <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-gov-600">Selengkapnya <i data-lucide="arrow-right" class="w-4 h-4"></i></span>
            </a>
        @empty
            <div class="col-span-full"><x-ui.empty-state title="Belum ada halaman" description="Konten untuk bagian ini belum tersedia." /></div>
        @endforelse
    </div>
</div>
@endsection
