@extends('layouts.warga', [
    'title' => $page->title,
    'breadcrumbs' => [[$sectionLabel, route('public.page.section', $section)]],
    'seo' => ['title' => $page->title, 'description' => $page->summary],
])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid lg:grid-cols-12 gap-10">
    <article class="lg:col-span-8">
        @if($page->summary)<p class="text-lg text-slate-500">{{ $page->summary }}</p>@endif
        <div class="prose-desa mt-6">{!! $page->body !!}</div>

        @if($page->slug === 'permohonan-informasi')
            <a href="{{ route('public.pengaduan.create', ['kategori' => 'permohonan_informasi']) }}" class="btn btn-primary mt-8"><i data-lucide="send" class="w-4 h-4"></i> Ajukan Permohonan Informasi</a>
        @elseif($page->slug === 'keberatan-informasi')
            <a href="{{ route('public.pengaduan.create', ['kategori' => 'keberatan_informasi']) }}" class="btn btn-primary mt-8"><i data-lucide="send" class="w-4 h-4"></i> Ajukan Keberatan</a>
        @elseif($page->slug === 'whistle-blowing-system')
            <a href="{{ route('public.pengaduan.create', ['kategori' => 'whistleblowing']) }}" class="btn btn-primary mt-8"><i data-lucide="shield-alert" class="w-4 h-4"></i> Laporkan Melalui WBS</a>
        @elseif($page->slug === 'daftar-informasi-publik')
            <a href="{{ route('public.knowledge.index') }}" class="btn btn-primary mt-8"><i data-lucide="folder-open" class="w-4 h-4"></i> Buka Dokumen Publik</a>
        @endif
    </article>

    <aside class="lg:col-span-4">
        <nav class="card p-5" aria-label="Menu {{ $sectionLabel }}">
            <h2 class="sidebar-widget-title text-lg">{{ $sectionLabel }}</h2>
            <ul class="mt-3 divide-y divide-dashed divide-gov-100">
                @foreach($siblings as $sibling)
                    <li><a href="{{ route('public.page', ['section' => $sibling->section, 'slug' => $sibling->slug]) }}" class="block py-2.5 text-sm hover:text-gov-600 {{ $sibling->id === $page->id ? 'font-bold text-gov-700' : '' }}">{{ $sibling->title }}</a></li>
                @endforeach
            </ul>
        </nav>
    </aside>
</div>
@endsection
