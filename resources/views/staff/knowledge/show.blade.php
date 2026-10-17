{{--
    Detail dokumen + ringkasan AI (Modul 1), dan daftar percakapan AI
    yang pernah mengutip dokumen ini (Modul 6, lewat ai_message_sources)
    - menunjukkan keterhubungan lintas modul.
    $document - model Document (with('category','summary','uploader'))
    $citedInConversations - koleksi AiMessageSource->with('message.conversation') yang document_id = $document->id
--}}
@extends('layouts.app', ['title' => $document->title])

@section('content')
<div class="max-w-3xl">
    <a href="{{ route('staff.knowledge.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 flex items-center gap-1 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Knowledge Desa
    </a>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-xs font-semibold text-blue-600 bg-blue-50 dark:bg-blue-900/30 dark:text-blue-300 px-2.5 py-1 rounded-full">{{ $document->category->name ?? '-' }}</span>
                    <x-ui.status-badge :status="$document->status" />
                </div>
                <h1 class="text-xl font-bold text-gray-800 dark:text-gray-100">{{ $document->title }}</h1>
                <p class="text-sm text-gray-400 mt-1">
                    Diunggah oleh {{ $document->uploader->name ?? '-' }}
                    @if($document->period) &middot; Periode {{ $document->period }} @endif
                    &middot; Akses <span class="capitalize">{{ $document->access_level }}</span>
                </p>
            </div>
            <a href="{{ route('staff.knowledge.edit', $document) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-600 text-sm font-medium text-gray-600 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                <i data-lucide="pencil" class="w-4 h-4"></i> Edit
            </a>
        </div>

        @if($document->description)
            <p class="text-gray-600 dark:text-gray-300 mt-4 leading-relaxed">{{ $document->description }}</p>
        @endif

        <div class="flex flex-wrap gap-3 mt-5">
            <a href="{{ route('staff.knowledge.file', $document) }}"
               class="inline-flex items-center gap-2 bg-gray-800 hover:bg-gray-900 dark:bg-gray-700 dark:hover:bg-gray-600 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition">
                <i data-lucide="download" class="w-4 h-4"></i> Unduh File Asli
            </a>
            @if(in_array($document->file_type, ['pdf', 'jpg', 'jpeg', 'png', 'txt']))
                <a href="{{ route('staff.knowledge.file', ['document' => $document, 'inline' => 1]) }}" target="_blank"
                   class="inline-flex items-center gap-2 border border-gray-200 dark:border-gray-600 text-sm font-medium px-4 py-2.5 rounded-lg hover:bg-gray-50 dark:hover:bg-white/5 transition">
                    <i data-lucide="eye" class="w-4 h-4"></i> Pratinjau
                </a>
            @endif
        </div>
        <dl class="mt-5 grid sm:grid-cols-4 gap-3 text-xs">
            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3"><dt class="text-slate-400">Versi</dt><dd class="font-bold text-base">v{{ $document->version }}</dd></div>
            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3"><dt class="text-slate-400">Status indeks AI</dt><dd class="font-bold text-base">{{ ['extracted' => 'Teks terbaca', 'ocr' => 'OCR', 'metadata_only' => 'Hanya metadata', 'failed' => 'Gagal', 'pending' => 'Menunggu'][$document->extraction_status] ?? $document->extraction_status }}</dd></div>
            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3"><dt class="text-slate-400">Potongan (chunk)</dt><dd class="font-bold text-base">{{ $document->chunks_count }}</dd></div>
            <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3"><dt class="text-slate-400">Tahun · Tag</dt><dd class="font-bold text-base">{{ $document->year ?: '-' }}</dd><dd class="text-slate-400 truncate">{{ collect($document->tags)->implode(', ') ?: '-' }}</dd></div>
        </dl>
    </div>

    {{-- Ringkasan AI --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6 mt-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2">
                <i data-lucide="sparkles" class="w-4 h-4 text-blue-500"></i> Ringkasan AI
            </h2>
            <form action="{{ route('staff.knowledge.summarize', $document) }}" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Buat Ulang
                </button>
            </form>
        </div>

        @if($document->summary)
            <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $document->summary->summary }}</p>
            @if(!empty($document->summary->key_points))
                <ul class="mt-3 space-y-1.5">
                    @foreach($document->summary->key_points as $point)
                        <li class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-300">
                            <i data-lucide="check" class="w-4 h-4 text-emerald-500 mt-0.5 flex-shrink-0"></i> {{ $point }}
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="text-xs text-gray-400 mt-4">Dibuat {{ $document->summary->created_at->diffForHumans() }} &middot; {{ $document->summary->model_used ?? 'AI' }}</p>
        @else
            <x-ui.empty-state icon="sparkles" title="Belum ada ringkasan"
                description='Klik "Buat Ulang" untuk membuat ringkasan otomatis dari isi dokumen ini.' />
        @endif
    </div>

    {{-- Dikutip dalam percakapan AI --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6 mt-5">
        <h2 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2 mb-4">
            <i data-lucide="link-2" class="w-4 h-4 text-gray-400"></i> Dikutip dalam Percakapan AI Desa
        </h2>
        <div class="space-y-3">
            @forelse($citedInConversations ?? [] as $source)
                <div class="text-sm bg-gray-50 dark:bg-gray-700/40 rounded-lg p-3.5">
                    <p class="text-gray-600 dark:text-gray-300 italic">&ldquo;{{ \Illuminate\Support\Str::limit($source->excerpt, 140) }}&rdquo;</p>
                    <p class="text-xs text-gray-400 mt-2">{{ $source->created_at->diffForHumans() }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-400">Dokumen ini belum pernah dijadikan sumber jawaban AI Desa.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
