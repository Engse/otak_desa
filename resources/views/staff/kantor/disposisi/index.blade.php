{{--
    Daftar disposisi/penugasan antar perangkat desa (Modul 4).
    $dispositions - paginator Disposition (with('fromUser','toUser','related'))
    $tab - 'diterima' atau 'dikirim' (default diterima, untuk user login)
--}}
@extends('layouts.app', ['title' => 'Disposisi Tugas'])

@section('content')

    <div class="flex items-center justify-between mb-5 flex-wrap gap-3">
        <div class="flex gap-2">
            <a href="{{ route('staff.kantor.disposisi.index', ['tab' => 'diterima']) }}"
               class="text-sm font-semibold px-4 py-2 rounded-lg {{ ($tab ?? 'diterima') === 'diterima' ? 'bg-blue-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700' }}">
                Diterima
            </a>
            <a href="{{ route('staff.kantor.disposisi.index', ['tab' => 'dikirim']) }}"
               class="text-sm font-semibold px-4 py-2 rounded-lg {{ ($tab ?? 'diterima') === 'dikirim' ? 'bg-blue-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700' }}">
                Dikirim
            </a>
        </div>
        <a href="{{ route('staff.kantor.disposisi.create') }}" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <i data-lucide="plus" class="w-4 h-4"></i> Buat Disposisi
        </a>
    </div>

    <div class="space-y-3">
        @forelse($dispositions ?? [] as $disposition)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                <div class="flex items-start justify-between gap-3 flex-wrap">
                    <div>
                        <p class="text-xs font-mono text-gray-400">{{ $disposition->disposition_number }}</p>
                        <h3 class="font-semibold text-gray-800 dark:text-gray-100 mt-1">{{ $disposition->subject }}</h3>
                        <p class="text-xs text-gray-400 mt-1">
                            Dari <strong>{{ $disposition->fromUser->name ?? '-' }}</strong>
                            ke <strong>{{ $disposition->toUser->name ?? '-' }}</strong>
                            @if($disposition->due_date) &middot; Tenggat {{ $disposition->due_date->translatedFormat('d M Y') }} @endif
                        </p>
                    </div>
                    <x-ui.status-badge :status="$disposition->status" />
                </div>
                @if($disposition->instruction)
                    <p class="text-sm text-gray-600 dark:text-gray-300 mt-3">{{ $disposition->instruction }}</p>
                @endif
                @if($disposition->related)
                    <p class="text-xs text-gray-400 mt-3 flex items-center gap-1.5">
                        <i data-lucide="link-2" class="w-3.5 h-3.5"></i>
                        Terkait: {{ class_basename($disposition->related_type) }} —
                        {{ $disposition->related->subject ?? $disposition->related->request_number ?? '#' . $disposition->related_id }}
                    </p>
                @endif
                @if(($tab ?? 'diterima') === 'diterima' && $disposition->status !== 'done')
                    <form action="{{ route('staff.kantor.disposisi.update-status', $disposition) }}" method="POST" class="mt-3 flex gap-2">
                        @csrf
                        @method('PATCH')
                        @if($disposition->status === 'pending')
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" class="text-xs font-semibold text-amber-600 hover:text-amber-800 bg-amber-50 dark:bg-amber-900/20 px-3 py-1.5 rounded-lg">Mulai Kerjakan</button>
                        @else
                            <input type="hidden" name="status" value="done">
                            <button type="submit" class="text-xs font-semibold text-emerald-600 hover:text-emerald-800 bg-emerald-50 dark:bg-emerald-900/20 px-3 py-1.5 rounded-lg">Tandai Selesai</button>
                        @endif
                    </form>
                @endif
            </div>
        @empty
            <x-ui.empty-state icon="send" title="Belum ada disposisi" />
        @endforelse
    </div>

@endsection
