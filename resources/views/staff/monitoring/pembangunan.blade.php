{{--
    Log progress pembangunan (Modul 5).
    $progresses - koleksi DevelopmentProgress (with('program','reporter')), terbaru dahulu.
--}}
@extends('layouts.app', ['title' => 'Monitoring Pembangunan'])

@section('content')

    <div class="flex gap-2 mb-6">
        <a href="{{ route('staff.monitoring.index') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">Ringkasan</a>
        <a href="{{ route('staff.monitoring.anggaran') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">Anggaran</a>
        <a href="{{ route('staff.monitoring.pembangunan') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-blue-600 text-white">Pembangunan</a>
    </div>

    <div class="space-y-4">
        @forelse($progresses ?? [] as $progress)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-5 flex gap-4">
                @if($progress->photo)
                    <img src="{{ asset('storage/' . $progress->photo) }}" class="w-20 h-20 rounded-lg object-cover flex-shrink-0">
                @else
                    <div class="w-20 h-20 rounded-lg bg-gray-50 dark:bg-gray-700 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="hammer" class="w-7 h-7 text-gray-300"></i>
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <h3 class="font-semibold text-gray-800 dark:text-gray-100">{{ $progress->title }}</h3>
                        <span class="text-sm font-bold text-emerald-600">{{ $progress->percentage }}%</span>
                    </div>
                    <p class="text-xs text-gray-400 mt-0.5">{{ $progress->program->name ?? '-' }} &middot; {{ $progress->reported_at->diffForHumans() }} oleh {{ $progress->reporter->name ?? '-' }}</p>
                    @if($progress->description)
                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-2">{{ $progress->description }}</p>
                    @endif
                </div>
            </div>
        @empty
            <x-ui.empty-state icon="hammer" title="Belum ada laporan progress pembangunan" />
        @endforelse
    </div>

@endsection
