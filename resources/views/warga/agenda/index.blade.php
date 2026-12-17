@extends('layouts.warga', ['title' => 'Agenda Kegiatan', 'breadcrumbs' => [['Berita', route('public.berita.index')]], 'seo' => ['title' => 'Agenda Kegiatan Desa', 'description' => 'Kalender rapat, musyawarah, posyandu, gotong royong, pelatihan, dan kegiatan Desa Penambangan.']])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="flex items-center justify-between gap-4 mb-6">
        <a href="{{ route('public.agenda', ['bulan' => $prev]) }}" class="btn btn-outline !px-4" aria-label="Bulan sebelumnya"><i data-lucide="chevron-left" class="w-4 h-4"></i></a>
        <h2 class="font-display text-2xl font-bold text-gov-800 text-center">{{ $month->translatedFormat('F Y') }}</h2>
        <a href="{{ route('public.agenda', ['bulan' => $next]) }}" class="btn btn-outline !px-4" aria-label="Bulan berikutnya"><i data-lucide="chevron-right" class="w-4 h-4"></i></a>
    </div>

    {{-- Kalender (tablet ke atas) --}}
    <div class="card overflow-hidden hidden md:block">
        <div class="grid grid-cols-7 bg-gov-800 text-white text-xs font-semibold tracking-wider text-center">
            @foreach(['SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB', 'MIN'] as $day)<div class="py-3">{{ $day }}</div>@endforeach
        </div>
        @foreach($weeks as $week)
            <div class="grid grid-cols-7 border-t border-gov-100">
                @foreach($week as $cell)
                    <div class="min-h-[6.5rem] p-2 border-l first:border-l-0 border-gov-100 {{ $cell['in_month'] ? 'bg-white' : 'bg-slate-50 text-slate-300' }} {{ $cell['date']->isToday() ? 'ring-2 ring-inset ring-accent-500' : '' }}">
                        <p class="text-xs font-semibold {{ $cell['date']->isToday() ? 'text-gov-600' : '' }}">{{ $cell['date']->format('j') }}</p>
                        @foreach($cell['events']->take(2) as $event)
                            <p class="mt-1 text-xs font-medium leading-tight rounded-md px-1.5 py-1 bg-gov-100 text-gov-800 truncate" title="{{ $event->title }}">{{ $event->start_at->format('H:i') }} {{ $event->title }}</p>
                        @endforeach
                        @if($cell['events']->count() > 2)<p class="text-xs font-medium text-slate-400 mt-1">+{{ $cell['events']->count() - 2 }} lagi</p>@endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <h2 class="font-display text-base font-semibold text-gov-800 mt-10 mb-4">Daftar kegiatan bulan ini</h2>
    <div class="space-y-3">
        @forelse($events as $event)
            <div class="card p-4 flex gap-4 items-center">
                <div class="w-16 flex-shrink-0 text-center rounded-lg text-white py-2 bg-gov-800">
                    <p class="text-xl font-display font-bold leading-none tabular-nums">{{ $event->start_at->format('d') }}</p>
                    <p class="text-xs font-medium tracking-wider uppercase mt-1">{{ $event->start_at->translatedFormat('D') }}</p>
                </div>
                <div class="min-w-0">
                    <p class="font-semibold text-gov-800">{{ $event->title }}</p>
                    <p class="text-xs text-slate-500 mt-1 flex flex-wrap gap-x-4 gap-y-1">
                        <span class="inline-flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i>{{ $event->start_at->format('H:i') }}{{ $event->end_at ? '–'.$event->end_at->format('H:i') : '' }} WIB</span>
                        @if($event->location)<span class="inline-flex items-center gap-1"><i data-lucide="map-pin" class="w-3 h-3"></i>{{ $event->location }}</span>@endif
                        @if($event->category)<span class="chip">{{ $event->category }}</span>@endif
                    </p>
                </div>
            </div>
        @empty
            <x-ui.empty-state icon="calendar-x" title="Tidak ada agenda" description="Belum ada agenda publik pada bulan ini." />
        @endforelse
    </div>
</div>
@endsection
