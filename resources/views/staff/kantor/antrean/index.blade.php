{{--
    Sistem antrean pelayanan (Modul 4). $queues - koleksi ServiceQueue
    hari ini (with('counter','letterType')), diurutkan berdasarkan
    queue_number. $currentlyServing - antrean dengan status 'serving'.
--}}
@extends('layouts.app', ['title' => 'Antrean Pelayanan'])

@section('content')

    <div class="grid sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-gradient-to-br from-blue-600 to-blue-700 text-white rounded-lg p-6 text-center">
            <p class="text-xs uppercase tracking-wide text-blue-100">Sedang Dilayani</p>
            <p class="text-4xl font-bold mt-2">{{ $currentlyServing->queue_number ?? '-' }}</p>
            <p class="text-xs text-blue-100 mt-1">{{ $currentlyServing->resident_name ?? 'Belum ada' }}</p>
        </div>
        <x-ui.stat-card :value="($queues ?? collect())->where('status', 'waiting')->count()" label="Menunggu" icon="clock" color="#f39c12" />
        <x-ui.stat-card :value="($queues ?? collect())->where('status', 'served')->count()" label="Sudah Dilayani" icon="check-circle-2" color="#00a65a" />
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="font-semibold text-gray-700 dark:text-gray-200">Antrean Hari Ini</h3>
            <form action="{{ route('staff.kantor.antrean.call-next') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                    <i data-lucide="megaphone" class="w-4 h-4"></i> Panggil Berikutnya
                </button>
            </form>
        </div>

        <div class="divide-y divide-gray-50 dark:divide-gray-700">
            @forelse($queues ?? [] as $queue)
                <div class="flex items-center gap-4 px-5 py-4">
                    <div class="w-12 h-12 rounded-lg bg-gray-50 dark:bg-gray-700 flex items-center justify-center font-bold text-gray-700 dark:text-gray-200 flex-shrink-0">
                        {{ $queue->queue_number }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-gray-800 dark:text-gray-100 truncate">{{ $queue->resident_name }}</p>
                        <p class="text-xs text-gray-400">{{ $queue->letterType->name ?? 'Layanan Umum' }} &middot; {{ $queue->counter->name ?? '-' }}</p>
                    </div>
                    <x-ui.status-badge :status="$queue->status" />
                    @if(in_array($queue->status, ['waiting', 'called']))
                        <form action="{{ route('staff.kantor.antrean.update-status', $queue) }}" method="POST" class="flex gap-1 flex-shrink-0">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="served">
                            <button type="submit" class="p-2 text-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 rounded-lg" title="Selesai"><i data-lucide="check" class="w-4 h-4"></i></button>
                        </form>
                    @endif
                </div>
            @empty
                <x-ui.empty-state icon="clock" title="Belum ada antrean hari ini" />
            @endforelse
        </div>
    </div>

@endsection
