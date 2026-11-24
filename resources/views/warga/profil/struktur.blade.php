{{--
    Struktur Pemerintahan / Perangkat Desa
    Menampilkan seluruh jajaran perangkat desa, foto resmi, kontak, periode jabatan, serta visi dan misi.
--}}
@extends('layouts.warga', [
    'title' => 'Struktur Pemerintahan',
    'breadcrumbs' => [['Profil', null], ['Struktur Pemerintahan', null]],
    'seo' => [
        'title' => 'Struktur Pemerintahan Desa Penambangan',
        'description' => 'Susunan organisasi dan jajaran perangkat Pemerintah Desa Penambangan, Kecamatan Balongbendo, Kabupaten Sidoarjo beserta kontak resmi dan periode jabatan.'
    ]
])

@section('content')
<section class="max-w-6xl mx-auto px-4 sm:px-6 py-14">
    <div class="text-center max-w-2xl mx-auto mb-12">
        <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-gov-600 bg-gov-50 border border-gov-200/60 px-3 py-1 rounded-full mb-3">
            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-sky-500"></i> Pemerintah Desa Penambangan
        </span>
        <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-gov-900 leading-tight">Struktur Pemerintahan Desa</h1>
        <p class="text-gov-600 text-sm sm:text-base mt-2.5">
            Aparatur dan jajaran perangkat desa yang siap melayani masyarakat dengan integritas, transparansi, dan dedikasi penuh.
        </p>
    </div>

    {{-- Grid Kartu Perangkat Desa --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
        @forelse($officials as $official)
            @php
                $isKades = str_contains(strtolower($official->position), 'kepala desa');
                $photo = $official->photo_url;
            @endphp
            <div class="bg-white border rounded-3xl p-6 text-center shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between group relative overflow-hidden {{ $isKades ? 'border-amber-300 sm:col-span-2 lg:col-span-3 bg-gradient-to-b from-amber-50/30 via-white to-white' : 'border-gov-100 hover:border-gov-300' }}">

                @if($isKades)
                    <div class="absolute top-0 right-0 bg-gradient-to-l from-amber-500 to-amber-400 text-white text-[11px] font-extrabold px-4 py-1 rounded-bl-2xl shadow-xs uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="award" class="w-3.5 h-3.5"></i> Kepala Desa
                    </div>
                @endif

                <div>
                    {{-- Avatar / Foto Profil --}}
                    <div class="relative mx-auto {{ $isKades ? 'w-28 h-28 sm:w-32 sm:h-32' : 'w-24 h-24' }}">
                        @if($photo)
                            <img src="{{ $photo }}" alt="{{ $official->name }}"
                                 onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';"
                                 class="{{ $isKades ? 'w-28 h-28 sm:w-32 sm:h-32' : 'w-24 h-24' }} rounded-full object-cover mx-auto shadow-md border-4 border-white group-hover:scale-105 transition-transform duration-300">
                            <div class="hidden {{ $isKades ? 'w-28 h-28 sm:w-32 sm:h-32 text-3xl' : 'w-24 h-24 text-xl' }} rounded-full mx-auto items-center justify-center text-white font-extrabold shadow-md border-4 border-white"
                                 style="background: linear-gradient(135deg, #1d6fd6, #22d3ee)">
                                {{ strtoupper(substr($official->name ?? 'PD', 0, 2)) }}
                            </div>
                        @else
                            <div class="{{ $isKades ? 'w-28 h-28 sm:w-32 sm:h-32 text-3xl' : 'w-24 h-24 text-xl' }} rounded-full mx-auto flex items-center justify-center text-white font-extrabold shadow-md border-4 border-white group-hover:scale-105 transition-transform duration-300"
                                 style="background: linear-gradient(135deg, #1d6fd6, #22d3ee)">
                                {{ strtoupper(substr($official->name ?? 'PD', 0, 2)) }}
                            </div>
                        @endif
                    </div>

                    {{-- Nama & Jabatan --}}
                    <h3 class="font-display font-bold text-gov-900 mt-4 leading-snug {{ $isKades ? 'text-xl sm:text-2xl' : 'text-lg' }}">
                        {{ $official->name }}
                    </h3>
                    <p class="text-sm font-semibold text-gold-600 mt-1">{{ $official->position }}</p>

                    {{-- Periode Jabatan --}}
                    @if($official->period)
                        <div class="mt-2.5">
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1 rounded-full bg-gov-50 text-gov-700 border border-gov-100">
                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-gold-500"></i>
                                <span>Periode {{ $official->period }}</span>
                            </span>
                        </div>
                    @endif

                    {{-- Info Kontak & Alamat --}}
                    @if($official->office_address || $official->email || $official->phone_number)
                        <div class="mt-4 pt-4 border-t border-gov-100 text-xs text-gov-600 space-y-2 text-left bg-gov-50/50 p-3.5 rounded-2xl">
                            @if($official->office_address)
                                <p class="flex items-start gap-2">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-gov-400 mt-0.5 flex-shrink-0"></i>
                                    <span class="truncate">{{ $official->office_address }}</span>
                                </p>
                            @endif
                            @if($official->email)
                                <p class="flex items-center gap-2">
                                    <i data-lucide="mail" class="w-3.5 h-3.5 text-gov-400 flex-shrink-0"></i>
                                    <a href="mailto:{{ $official->email }}" class="text-sky-600 hover:underline truncate">{{ $official->email }}</a>
                                </p>
                            @endif
                            @if($official->phone_number)
                                <p class="flex items-center gap-2">
                                    <i data-lucide="phone" class="w-3.5 h-3.5 text-gov-400 flex-shrink-0"></i>
                                    <a href="tel:{{ $official->phone_number }}" class="hover:text-gov-800 font-medium">{{ $official->phone_number }}</a>
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Bagian Visi & Misi (Bila Tersedia) --}}
                @if($official->vision || $official->missions)
                    <div class="mt-4 pt-3 border-t border-gov-100" x-data="{ openVm: false }">
                        <button type="button" @click="openVm = !openVm"
                                class="w-full py-2 px-3.5 rounded-xl text-xs font-semibold text-gov-700 bg-gov-50 hover:bg-gov-100 flex items-center justify-between transition">
                            <span class="flex items-center gap-1.5">
                                <i data-lucide="sparkles" class="w-3.5 h-3.5 text-gold-500"></i>
                                <span>Visi &amp; Misi</span>
                            </span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-gov-400 transition-transform duration-200" :class="openVm ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openVm" x-cloak x-transition
                             class="mt-2.5 p-3.5 bg-gov-50/80 border border-gov-100 rounded-xl text-left space-y-3 text-xs leading-relaxed">
                            @if($official->vision)
                                <div>
                                    <p class="font-bold text-[11px] text-gov-800 uppercase tracking-wider flex items-center gap-1">
                                        <i data-lucide="compass" class="w-3 h-3 text-sky-500"></i> Visi:
                                    </p>
                                    <p class="text-gov-700 italic mt-1 pl-4 border-l-2 border-sky-400 whitespace-pre-line">{{ $official->vision }}</p>
                                </div>
                            @endif
                            @if($official->missions)
                                <div>
                                    <p class="font-bold text-[11px] text-gov-800 uppercase tracking-wider flex items-center gap-1">
                                        <i data-lucide="list-checks" class="w-3 h-3 text-emerald-500"></i> Misi:
                                    </p>
                                    <div class="text-gov-700 mt-1 whitespace-pre-line pl-4 border-l-2 border-emerald-400">
                                        {{ $official->missions }}
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3">
                <x-ui.empty-state icon="users" title="Struktur belum tersedia"
                    description="Data perangkat desa akan ditampilkan di sini secara otomatis setelah staff mengisi profilnya." />
            </div>
        @endforelse
    </div>

    @if($officials->isNotEmpty() && $officials->first()->source_url)
        <p class="text-xs text-gov-400 text-center mt-12 italic">
            Sumber: Data resmi Pemerintah Desa Penambangan. Terakhir disinkronkan: {{ now()->translatedFormat('d F Y') }}.
        </p>
    @endif
</section>
@endsection
