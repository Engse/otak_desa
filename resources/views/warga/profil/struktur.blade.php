{{--
    Perangkat Desa — halaman publik dengan card foto, kontak, visi-misi.
    $officials: VillageOfficial::active()->get()
    $profile  : VillageProfile::current()
--}}
@extends('layouts.warga', ['title' => 'Perangkat Desa', 'breadcrumbs' => [['Profil Desa', null]]])

@push('styles')
<style>
    .official-card {
        background: white;
        border: 1px solid rgb(var(--c-gov-100));
        border-radius: 1.25rem;
        overflow: hidden;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .official-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 40px rgb(var(--c-gov-700) / 0.12);
    }
    .card-photo {
        width: 96px; height: 96px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid rgb(var(--c-gov-200));
        box-shadow: 0 2px 12px rgb(0 0 0 / 0.1);
        background: rgb(var(--c-gov-50));
    }
    .card-photo-placeholder {
        width: 96px; height: 96px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgb(var(--c-gov-100)), rgb(var(--c-gov-200)));
        border: 3px solid rgb(var(--c-gov-200));
        display: flex; align-items: center; justify-content: center;
    }
    .badge-jabatan {
        display: inline-block;
        padding: 3px 12px;
        border-radius: 999px;
        background: rgb(var(--c-gov-700));
        color: white;
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.02em;
    }
    .info-chip {
        display: inline-flex; align-items: center; gap: 5px;
        font-size: 0.72rem;
        color: rgb(var(--c-gov-600));
        background: rgb(var(--c-gov-50));
        border: 1px solid rgb(var(--c-gov-100));
        border-radius: 999px;
        padding: 3px 10px;
    }
    /* Aurora header */
    .page-hero {
        background: linear-gradient(135deg, rgb(var(--c-gov-800)), rgb(var(--c-gov-700)) 60%, #1e3a5f);
        position: relative; overflow: hidden;
    }
    .page-hero::before {
        content: '';
        position: absolute; inset: 0;
        background: radial-gradient(circle at 80% 50%, rgb(75 224 245 / 0.12) 0%, transparent 55%),
                    radial-gradient(circle at 15% 80%, rgb(var(--c-gov-400) / 0.08) 0%, transparent 45%);
        pointer-events: none;
    }
    /* Kades card — lebih menonjol */
    .kades-card {
        background: linear-gradient(135deg, rgb(var(--c-gov-800)), #1e3a5f);
        color: white;
        border-radius: 1.5rem;
        overflow: hidden;
        position: relative;
    }
    .kades-card::before {
        content: '';
        position: absolute; inset: 0;
        background: radial-gradient(circle at 85% 20%, rgb(75 224 245 / 0.15) 0%, transparent 50%);
        pointer-events: none;
    }
    .accordion-content {
        max-height: 0; overflow: hidden;
        transition: max-height 0.35s ease, padding 0.2s ease;
    }
    .accordion-content.open { max-height: 600px; }
</style>
@endpush

@section('content')

{{-- ── HERO ── --}}
<div class="page-hero px-6 py-14 text-center relative">
    <div class="relative z-10 max-w-2xl mx-auto">
        <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-white/80 text-xs font-medium mb-4 tracking-wide">
            Pemerintahan Desa
        </span>
        <h1 class="font-display text-3xl sm:text-4xl font-bold text-white leading-tight">
            Perangkat Desa Penambangan
        </h1>
        <p class="text-gov-200 mt-3 text-sm leading-relaxed">
            Kecamatan Balongbendo, Kabupaten Sidoarjo.<br>
            Melayani masyarakat dengan amanah dan profesional.
        </p>
    </div>
</div>

<section class="max-w-6xl mx-auto px-4 sm:px-6 py-14">

    @forelse($officials as $official)

    {{-- Kepala Desa → card besar di atas --}}
    @if(str_contains(mb_strtolower($official->position), 'kepala desa') && $loop->first)
        <div class="kades-card shadow-2xl mb-14 p-8 sm:p-10">
            <div class="relative z-10 flex flex-col sm:flex-row gap-8 items-center sm:items-start">

                {{-- Foto --}}
                <div class="flex-shrink-0 text-center">
                    @if($official->photo_url)
                        <img src="{{ $official->photo_url }}" alt="{{ $official->full_name }}"
                             class="w-36 h-36 rounded-full object-cover border-4 border-white/30 shadow-xl mx-auto">
                    @else
                        <div class="w-36 h-36 rounded-full bg-white/10 flex items-center justify-center border-4 border-white/20 mx-auto">
                            <i data-lucide="user" class="w-16 h-16 text-white/40"></i>
                        </div>
                    @endif
                    @if($official->is_active)
                        <span class="mt-3 inline-flex items-center gap-1.5 text-xs text-emerald-300">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>Aktif Menjabat
                        </span>
                    @endif
                </div>

                {{-- Konten --}}
                <div class="flex-1 text-center sm:text-left">
                    <p class="text-white/60 text-xs font-medium uppercase tracking-widest mb-1">{{ $official->position }}</p>
                    <h2 class="text-2xl sm:text-3xl font-display font-bold text-white leading-tight">
                        {{ $official->full_name }}
                    </h2>
                    @if($official->period)
                        <p class="text-white/60 text-sm mt-1 flex items-center gap-1.5 justify-center sm:justify-start">
                            <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                            Periode {{ $official->period }}
                        </p>
                    @endif

                    {{-- Kontak --}}
                    @if($official->phone || $official->email_official || $official->office_hours)
                    <div class="flex flex-wrap gap-2 mt-4 justify-center sm:justify-start">
                        @if($official->phone)
                            <a href="tel:{{ $official->phone }}" class="inline-flex items-center gap-1.5 text-xs text-white/80 bg-white/10 hover:bg-white/20 border border-white/20 rounded-full px-3 py-1.5 transition">
                                <i data-lucide="phone" class="w-3 h-3"></i> {{ $official->phone }}
                            </a>
                        @endif
                        @if($official->email_official)
                            <a href="mailto:{{ $official->email_official }}" class="inline-flex items-center gap-1.5 text-xs text-white/80 bg-white/10 hover:bg-white/20 border border-white/20 rounded-full px-3 py-1.5 transition">
                                <i data-lucide="mail" class="w-3 h-3"></i> {{ $official->email_official }}
                            </a>
                        @endif
                        @if($official->office_hours)
                            <span class="inline-flex items-center gap-1.5 text-xs text-white/80 bg-white/10 border border-white/20 rounded-full px-3 py-1.5">
                                <i data-lucide="clock" class="w-3 h-3"></i> {{ $official->office_hours }}
                            </span>
                        @endif
                    </div>
                    @endif

                    {{-- Visi & Misi --}}
                    @if($official->vision || $official->mission)
                    <div class="mt-5 pt-5 border-t border-white/15">
                        @if($official->vision)
                        <div class="mb-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-white/50 mb-1">Visi</p>
                            <p class="text-white/85 text-sm leading-relaxed italic">"{{ $official->vision }}"</p>
                        </div>
                        @endif
                        @if($official->mission)
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-white/50 mb-1">Misi</p>
                            <p class="text-white/80 text-sm leading-relaxed whitespace-pre-line">{{ $official->mission }}</p>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
        </div>

    @else
    {{-- ── GRID STAFF ── --}}
    @if($loop->iteration === 2 || ($loop->iteration === 1 && !str_contains(mb_strtolower($official->position), 'kepala desa')))
        <h2 class="font-display font-bold text-gov-900 text-xl mb-6 flex items-center gap-2">
            <i data-lucide="users" class="w-5 h-5 text-gov-500"></i>
            Staf Pemerintahan Desa
        </h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5" id="staff-grid">
    @endif

    {{-- Staff Card --}}
    <div class="official-card" x-data="{ open: false }">
        {{-- Top section --}}
        <div class="p-5 flex gap-4 items-start">
            {{-- Foto --}}
            <div class="flex-shrink-0">
                @if($official->photo_url)
                    <img src="{{ $official->photo_url }}" alt="{{ $official->full_name }}" class="card-photo">
                @else
                    <div class="card-photo-placeholder">
                        <i data-lucide="user" class="w-10 h-10 text-gov-400"></i>
                    </div>
                @endif
            </div>

            {{-- Info utama --}}
            <div class="flex-1 min-w-0">
                <span class="badge-jabatan block truncate mb-1.5">{{ $official->position }}</span>
                <h3 class="font-display font-bold text-gov-900 text-base leading-snug">{{ $official->full_name }}</h3>
                @if($official->period)
                    <p class="text-xs text-gov-500 mt-1 flex items-center gap-1">
                        <i data-lucide="calendar" class="w-3 h-3 flex-shrink-0"></i>
                        {{ $official->period }}
                    </p>
                @endif

                {{-- Kontak chips --}}
                <div class="flex flex-wrap gap-1.5 mt-2">
                    @if($official->phone)
                        <a href="tel:{{ $official->phone }}" class="info-chip">
                            <i data-lucide="phone" class="w-3 h-3"></i>{{ $official->phone }}
                        </a>
                    @endif
                    @if($official->office_hours)
                        <span class="info-chip">
                            <i data-lucide="clock" class="w-3 h-3"></i>{{ Str::limit($official->office_hours, 30) }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Expand trigger (jika ada visi/misi/bio) --}}
        @if($official->vision || $official->mission || $official->bio || $official->email_official)
        <div class="border-t border-gov-50">
            <button type="button" @click="open = !open"
                    class="w-full flex items-center justify-between px-5 py-2.5 text-xs text-gov-500 hover:text-gov-700 hover:bg-gov-50 transition">
                <span x-text="open ? 'Sembunyikan detail' : 'Lihat detail'"  class="font-medium"></span>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform" :class="open && 'rotate-180'"></i>
            </button>

            <div class="accordion-content" :class="open && 'open'">
                <div class="px-5 pb-5 space-y-3 border-t border-gov-50 pt-3">
                    @if($official->bio)
                        <p class="text-xs text-gov-600 leading-relaxed">{{ $official->bio }}</p>
                    @endif
                    @if($official->email_official)
                        <a href="mailto:{{ $official->email_official }}" class="info-chip">
                            <i data-lucide="mail" class="w-3 h-3"></i>{{ $official->email_official }}
                        </a>
                    @endif
                    @if($official->vision)
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gov-400 mb-1">Visi</p>
                            <p class="text-xs text-gov-700 italic leading-relaxed">"{{ $official->vision }}"</p>
                        </div>
                    @endif
                    @if($official->mission)
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-gov-400 mb-1">Misi</p>
                            <p class="text-xs text-gov-600 leading-relaxed whitespace-pre-line">{{ $official->mission }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>

    @if($loop->last)
        </div>{{-- tutup staff-grid --}}
    @endif

    @endif

    @empty
    <div class="text-center py-20">
        <div class="w-20 h-20 rounded-full bg-gov-50 flex items-center justify-center mx-auto mb-4">
            <i data-lucide="users" class="w-10 h-10 text-gov-300"></i>
        </div>
        <h3 class="text-gov-700 font-semibold">Data perangkat belum tersedia</h3>
        <p class="text-gov-400 text-sm mt-1">Staff dapat melengkapi profil melalui dashboard masing-masing.</p>
    </div>
    @endforelse

</section>
@endsection
