{{--
    Struktur Pemerintahan / Perangkat Desa - BARU (master prompt bagian R:
    nav "Profil Desa > Struktur Pemerintahan / Perangkat Desa").
    $officials - VillageOfficial::active(), $profile - VillageProfile::current().
--}}
@extends('layouts.warga', ['title' => 'Struktur Pemerintahan'])

@section('content')
<section class="max-w-5xl mx-auto px-4 sm:px-6 py-16">
    <div class="text-center mb-12">
        <h1 class="font-display text-3xl font-bold text-gov-900">Struktur Pemerintahan Desa</h1>
        <p class="text-gov-500 mt-2">Perangkat Desa Penambangan, Kecamatan Balongbendo, Kabupaten Sidoarjo.</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($officials as $official)
            <div class="bg-white border border-gov-100 rounded-2xl p-6 text-center">
                <div class="w-20 h-20 rounded-full bg-gov-100 mx-auto flex items-center justify-center">
                    <i data-lucide="user" class="w-8 h-8 text-gov-400"></i>
                </div>
                <h3 class="font-display font-bold text-gov-900 mt-4">{{ $official->name }}</h3>
                <p class="text-sm text-gold-600 font-medium">{{ $official->position }}</p>
            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3">
                <x-ui.empty-state icon="users" title="Struktur belum tersedia"
                    description="Data perangkat desa akan ditampilkan di sini setelah dilengkapi staff." />
            </div>
        @endforelse
    </div>

    @if($officials->isNotEmpty() && $officials->first()->source_url)
        <p class="text-xs text-gov-400 text-center mt-10 italic">
            Sumber: data publik resmi desa/kecamatan, per {{ $officials->first()->scraped_at?->translatedFormat('d F Y') }}.
            Mohon konfirmasi ke Kantor Desa bila ada perubahan personel.
        </p>
    @endif
</section>
@endsection
