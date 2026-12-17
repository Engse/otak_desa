{{--
    Kalender kegiatan desa: daftar bulanan. Setiap kegiatan dapat DIUBAH / DIJADWAL ULANG dan DIHAPUS oleh staf & Kades
    (hapus lewat dialog konfirmasi). Perubahan langsung berlaku di Agenda publik, dashboard, dan pencarian.
    $events (VillageEvent + creator/updater), $monthLabel, $month, $year, $prev*/$next*, $isCurrentMonth
--}}
@extends('layouts.app', ['title' => 'Kalender Kegiatan'])

@section('content')
    <x-ui.page-header title="Kalender Kegiatan" description="Jadwal kegiatan desa. Ubah atau hapus kegiatan bila ada perubahan jadwal."
        :breadcrumbs="[['Kantor'], ['Kalender Kegiatan']]">
        <x-slot:actions>
            <a href="{{ route('staff.kantor.kalender.create') }}" class="btn-s btn-s-primary"><i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i> Tambah Kegiatan</a>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="flex flex-wrap items-center gap-3 mb-5">
        <a href="{{ route('staff.kantor.kalender.index', ['month' => $prevMonth, 'year' => $prevYear]) }}" class="p-2 rounded-lg border border-slate-200 dark:border-white/10 hover:bg-white dark:hover:bg-white/10" aria-label="Bulan sebelumnya"><i data-lucide="chevron-left" class="w-4 h-4" aria-hidden="true"></i></a>
        <h3 class="font-semibold text-slate-700 dark:text-slate-200 w-44 text-center" aria-live="polite">{{ $monthLabel }}</h3>
        <a href="{{ route('staff.kantor.kalender.index', ['month' => $nextMonth, 'year' => $nextYear]) }}" class="p-2 rounded-lg border border-slate-200 dark:border-white/10 hover:bg-white dark:hover:bg-white/10" aria-label="Bulan berikutnya"><i data-lucide="chevron-right" class="w-4 h-4" aria-hidden="true"></i></a>
        @unless($isCurrentMonth)
            <a href="{{ route('staff.kantor.kalender.index') }}" class="text-sm font-semibold text-sky-700 hover:underline">Bulan ini</a>
        @endunless
        <p class="text-sm text-slate-500 ml-auto" role="status">{{ $events->count() }} kegiatan</p>
    </div>

    <div class="panel divide-y divide-slate-100 dark:divide-white/10">
        @forelse($events as $event)
            <article class="flex flex-wrap sm:flex-nowrap items-center gap-4 px-5 py-4 {{ $event->has_passed ? 'opacity-70' : '' }}">
                <div class="w-14 h-14 rounded-lg bg-slate-50 dark:bg-white/5 flex flex-col items-center justify-center flex-shrink-0 tabular-nums" aria-hidden="true">
                    <span class="text-lg font-bold text-slate-700 dark:text-slate-200 leading-none">{{ $event->start_at->format('d') }}</span>
                    <span class="text-xs font-medium uppercase text-slate-400">{{ $event->start_at->translatedFormat('M') }}</span>
                </div>

                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $event->title }}</p>
                    <p class="text-xs text-slate-500">
                        <span class="sr-only">{{ $event->start_at->translatedFormat('l, d F Y') }}, </span>{{ $event->start_at->format('H:i') }}@if($event->end_at)–{{ $event->end_at->isSameDay($event->start_at) ? $event->end_at->format('H:i') : $event->end_at->translatedFormat('d M H:i') }}@endif WIB
                        &middot; {{ $event->location ?: 'Lokasi belum ditentukan' }}
                    </p>
                    @if($event->updater)
                        <p class="text-xs font-medium text-slate-400 mt-0.5">Diubah oleh {{ $event->updater->name }} · {{ $event->updated_at->diffForHumans() }}</p>
                    @endif
                </div>

                <div class="flex items-center gap-2 flex-shrink-0">
                    @if($event->category)<span class="text-xs font-medium text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-white/10 px-2.5 py-1 rounded-full">{{ $event->category }}</span>@endif
                    @if($event->is_public)
                        <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 dark:bg-emerald-900/20 px-2.5 py-1 rounded-full">Publik</span>
                    @else
                        <span class="text-xs font-semibold text-slate-500 bg-slate-100 dark:bg-white/10 px-2.5 py-1 rounded-full">Internal</span>
                    @endif
                    @if($event->has_passed)<span class="text-xs text-slate-400">Selesai</span>@endif
                </div>

                <div class="flex items-center gap-1.5 flex-shrink-0">
                    <a href="{{ route('staff.kantor.kalender.edit', $event) }}" class="btn-s btn-s-outline" aria-label="Ubah kegiatan {{ $event->title }}">
                        <i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i> Ubah
                    </a>
                    <x-ui.confirm-form :action="route('staff.kantor.kalender.destroy', $event)" method="DELETE" label="Hapus" icon="trash-2" danger
                        title="Hapus kegiatan?" :message="'“'.$event->title.'” ('.$event->start_at->translatedFormat('d M Y H:i').') akan dihapus dari kalender'.($event->is_public ? ' dan dari Agenda publik warga' : '').'. Tindakan ini tidak dapat dibatalkan.'"
                        confirmLabel="Ya, hapus" />
                </div>
            </article>
        @empty
            <x-ui.empty-state icon="calendar" title="Belum ada kegiatan bulan ini" description="Tambahkan kegiatan, atau pindah ke bulan lain.">
                <x-slot:action><a href="{{ route('staff.kantor.kalender.create') }}" class="btn-s btn-s-primary">Tambah Kegiatan</a></x-slot:action>
            </x-ui.empty-state>
        @endforelse
    </div>
@endsection
