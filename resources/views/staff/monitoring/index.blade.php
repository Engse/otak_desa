{{--
    Ringkasan monitoring program desa (Modul 5).
    $programs - koleksi VillageProgram (with('pic')), memakai accessor
    getTotalRealizedAttribute() & getLatestProgressAttribute() dari model.
--}}
@extends('layouts.app', ['title' => 'Monitoring Program Desa'])

@section('content')

    <div class="flex gap-2 mb-6">
        <a href="{{ route('staff.monitoring.index') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-blue-600 text-white">Ringkasan</a>
        <a href="{{ route('staff.monitoring.anggaran') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">Anggaran</a>
        <a href="{{ route('staff.monitoring.pembangunan') }}" class="text-sm font-semibold px-4 py-2 rounded-lg bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700">Pembangunan</a>
    </div>

    <div class="space-y-4">
        @forelse($programs ?? [] as $program)
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                <div class="flex items-start justify-between flex-wrap gap-3">
                    <div>
                        <h3 class="font-semibold text-gray-800 dark:text-gray-100">{{ $program->name }}</h3>
                        <p class="text-xs text-gray-400 mt-1 capitalize">{{ str_replace('_', ' ', $program->category) }} &middot; PIC: {{ $program->pic->name ?? '-' }}</p>
                    </div>
                    <x-ui.status-badge :status="$program->status" />
                </div>

                <div class="grid sm:grid-cols-2 gap-5 mt-4">
                    <div>
                        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mb-1.5">
                            <span>Progress Pembangunan</span>
                            <span class="font-semibold">{{ $program->latest_progress }}%</span>
                        </div>
                        <div class="w-full h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $program->latest_progress }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mb-1.5">
                            <span>Realisasi Anggaran</span>
                            <span class="font-semibold">Rp {{ number_format($program->total_realized, 0, ',', '.') }}</span>
                        </div>
                        <div class="w-full h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                            @php $pct = $program->budget_planned > 0 ? min(100, ($program->total_realized / $program->budget_planned) * 100) : 0; @endphp
                            <div class="h-full bg-blue-500 rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <x-ui.empty-state icon="bar-chart-3" title="Belum ada program desa"
                description="Program desa yang ditambahkan akan muncul di sini beserta progress dan realisasi anggarannya." />
        @endforelse
    </div>

@endsection
