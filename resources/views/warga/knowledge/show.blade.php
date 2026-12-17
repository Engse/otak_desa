@extends('layouts.warga', ['title' => $document->title, 'breadcrumbs' => [['Dokumen', route('public.knowledge.index')], [$document->category->name ?? 'Dokumen', route('public.knowledge.index', ['category' => $document->category->slug ?? null])]], 'seo' => ['title' => $document->title, 'description' => $document->description]])

@section('content')
@php $canPreview = in_array($document->file_type, ['pdf', 'jpg', 'jpeg', 'png', 'txt'], true); @endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 grid lg:grid-cols-12 gap-10">
    <div class="lg:col-span-8 space-y-8">
        <div class="card p-6 sm:p-8">
            <div class="flex flex-wrap gap-2"><span class="chip">{{ $document->category->name ?? 'Dokumen' }}</span>@foreach((array) $document->tags as $tag)<span class="chip !bg-slate-100 !text-slate-600">#{{ $tag }}</span>@endforeach</div>
            <p class="mt-4 text-slate-600 leading-relaxed">{{ $document->description }}</p>
            @if($document->summary)
                <div class="mt-6 rounded-xl bg-gov-50 border border-gov-100 p-4 text-sm"><p class="font-semibold text-gov-800 flex items-center gap-2"><i data-lucide="sparkles" class="w-4 h-4"></i> Ringkasan otomatis</p><p class="mt-1 text-slate-600">{{ $document->summary->summary }}</p><p class="text-xs font-medium text-slate-400 mt-2">Dibuat oleh {{ $document->summary->model_used }}; periksa kembali pada dokumen asli.</p></div>
            @endif
            <div class="flex flex-wrap gap-3 mt-6">
                <a href="{{ route('public.knowledge.file', $document->slug) }}" class="btn btn-primary"><i data-lucide="download" class="w-4 h-4"></i> Unduh ({{ strtoupper($document->file_type) }})</a>
                <a href="{{ route('public.ai-desa.chat', ['q' => 'Jelaskan isi dokumen '.$document->title]) }}" class="btn btn-outline"><i data-lucide="sparkles" class="w-4 h-4"></i> Tanya AI tentang dokumen ini</a>
            </div>
        </div>

        @if($canPreview)
            <div class="card overflow-hidden">
                <p class="px-5 py-3 text-sm font-semibold text-gov-800 border-b border-gov-100">Pratinjau</p>
                <iframe src="{{ route('public.knowledge.file', ['document' => $document->slug, 'inline' => 1]) }}" title="Pratinjau {{ $document->title }}" class="w-full h-[32rem] bg-slate-50"></iframe>
            </div>
        @endif
    </div>

    <aside class="lg:col-span-4 space-y-6">
        <dl class="card p-5 text-sm divide-y divide-dashed divide-gov-100">
            @foreach([['Kategori', $document->category->name ?? '-'], ['Periode', $document->period ?: '-'], ['Tahun', $document->year ?: '-'], ['Versi', 'v'.$document->version], ['Jenis berkas', strtoupper($document->file_type)], ['Ukuran', number_format($document->file_size / 1024, 0).' KB'], ['Diterbitkan', optional($document->published_at)->translatedFormat('d F Y') ?? '-'], ['Dilihat', number_format($document->views_count, 0, ',', '.').' kali']] as [$label, $value])
                <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">{{ $label }}</dt><dd class="font-semibold text-gov-800 text-right">{{ $value }}</dd></div>
            @endforeach
        </dl>
        @if($related->isNotEmpty())
            <div class="card p-5"><h2 class="sidebar-widget-title text-lg">Dokumen terkait</h2>
                <ul class="mt-3 space-y-3">@foreach($related as $item)<li><a href="{{ route('public.knowledge.show', $item->slug) }}" class="text-sm font-semibold text-gov-700 hover:underline">{{ $item->title }}</a></li>@endforeach</ul>
            </div>
        @endif
    </aside>
</div>
@endsection
