{{--
    Kartu dokumen untuk daftar Knowledge Desa - dipakai di
    staff/knowledge/index.blade.php maupun warga/knowledge/index.blade.php.
    Props: document (model Document, dengan relasi category & summary di-load)
--}}
@props(['document'])

<div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-5 hover:shadow-md transition-shadow flex flex-col h-full">
    <div class="flex items-start justify-between gap-3">
        <div class="w-10 h-10 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center flex-shrink-0">
            <i data-lucide="{{ $document->category->icon ?? 'file-text' }}" class="w-5 h-5 text-blue-600 dark:text-blue-400"></i>
        </div>
        <x-ui.status-badge :status="$document->status" />
    </div>

    <h3 class="font-semibold text-gray-800 dark:text-gray-100 mt-3 line-clamp-2">{{ $document->title }}</h3>
    <p class="text-xs text-gray-400 mt-1">
        {{ $document->category->name ?? '-' }}@if($document->period) &middot; {{ $document->period }} @endif
    </p>

    @if($document->summary)
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2 line-clamp-2">{{ $document->summary->summary }}</p>
    @endif

    <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-50 dark:border-gray-700 mt-auto">
        <span class="text-xs text-gray-400 flex items-center gap-1">
            <i data-lucide="eye" class="w-3.5 h-3.5"></i> {{ $document->views_count }}x dilihat
        </span>
        {{ $slot }}
    </div>
</div>
