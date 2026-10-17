{{--
    Detail arsip satu warga berdasarkan NIK (Modul 3). Controller
    sebaiknya mencatat ArchiveAccessLog setiap kali halaman ini dibuka,
    demi menjaga jejak audit privasi.
    $nik, $residentName - identitas warga
    $archives - koleksi ResidentArchive (with('letterType','archivedBy')) milik NIK ini
--}}
@extends('layouts.app', ['title' => 'Arsip: ' . ($residentName ?? \App\Support\ResidentOptions::mask($nik))])

@section('content')
<div class="max-w-3xl">
    <a href="{{ route('staff.arsip.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 flex items-center gap-1 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Arsip Masyarakat
    </a>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6 mb-5 flex items-center gap-4">
        <div class="w-14 h-14 rounded-full bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 font-bold text-lg flex-shrink-0">
            {{ strtoupper(substr($residentName ?? 'W', 0, 2)) }}
        </div>
        <div>
            <h1 class="font-bold text-gray-800 dark:text-gray-100">{{ $residentName ?? '-' }}</h1>
            <p class="text-sm text-gray-400 font-mono">{{ auth()->user()?->hasPermission('resident.sensitive') ? $nik : \App\Support\ResidentOptions::mask($nik) }}</p>
        </div>
        <span class="ml-auto inline-flex items-center gap-1.5 text-xs text-amber-600 bg-amber-50 dark:bg-amber-900/20 px-3 py-1.5 rounded-full">
            <i data-lucide="eye" class="w-3.5 h-3.5"></i> Akses tercatat
        </span>
    </div>

    <div class="space-y-3">
        @forelse($archives ?? [] as $archive)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-4 flex items-center gap-4">
                <div class="w-10 h-10 rounded-lg bg-gray-50 dark:bg-gray-700 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="file-text" class="w-5 h-5 text-gray-400"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-medium text-gray-800 dark:text-gray-100 truncate">{{ $archive->document_name }}</p>
                    <p class="text-xs text-gray-400">
                        {{ $archive->letterType->name ?? 'Arsip Umum' }} &middot;
                        Diarsipkan {{ $archive->archived_at->diffForHumans() }} oleh {{ $archive->archivedBy->name ?? '-' }}
                    </p>
                </div>
                <a href="{{ route('staff.arsip.download', $archive) }}"
                   class="text-xs font-semibold text-blue-600 hover:text-blue-800 flex items-center gap-1 flex-shrink-0">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh
                </a>
            </div>
        @empty
            <x-ui.empty-state icon="folder-open" title="Belum ada dokumen terarsip untuk warga ini" />
        @endforelse
    </div>
</div>
@endsection
