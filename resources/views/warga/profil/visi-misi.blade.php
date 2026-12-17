{{--
    Visi & Misi desa. FIX AUDIT FASE 1: sebelumnya hardcode langsung di
    Blade (tidak bisa diedit staff/kades tanpa deploy ulang kode). Sekarang
    diambil dari VillageProfile (satu baris konfigurasi, lihat
    VillageProfileSeeder untuk isi awal + atribusi sumbernya) supaya staff/
    kades bisa memperbarui kontennya di kemudian hari tanpa sentuh kode.
    $profile - App\Models\VillageProfile (lihat WargaProfilController atau
    closure route public.profil.visi-misi di routes/web.php).
--}}
@extends('layouts.warga', ['title' => 'Visi & Misi Desa'])

@php($icons = ['waves', 'store', 'hard-hat', 'landmark', 'sparkles', 'shield-check'])

@section('content')
<section class="max-w-4xl mx-auto px-4 sm:px-6 py-16">
    <div class="text-center mb-10">
        <h1 class="font-display text-2xl font-bold text-gov-900">Visi &amp; Misi Desa</h1>
        <p class="text-sm text-gov-500 mt-2">Arah dan tujuan pembangunan desa untuk periode berjalan.</p>
    </div>

    <div class="bg-gov-700 text-white rounded-xl p-8 text-center mb-10">
        <i data-lucide="target" class="w-8 h-8 text-gold-400 mx-auto mb-3"></i>
        <h2 class="font-display font-semibold text-xs uppercase tracking-wide text-gold-400 mb-3">Visi</h2>
        <p class="text-lg font-medium leading-relaxed max-w-2xl mx-auto">
            "{{ $profile->vision ?? 'Belum tersedia - silakan lengkapi lewat menu Profil Desa di panel staff.' }}"
        </p>
    </div>

    <h2 class="font-display font-semibold text-base text-gov-900 mb-6 text-center">Misi</h2>
    <div class="grid sm:grid-cols-2 gap-5">
        @forelse(($profile->missions ?? []) as $i => $misi)
            <div class="flex items-start gap-4 bg-gov-50 rounded-xl p-6">
                <div class="w-10 h-10 rounded-lg bg-gov-700 text-white flex items-center justify-center flex-shrink-0">
                    <i data-lucide="{{ $icons[$i % count($icons)] }}" class="w-5 h-5"></i>
                </div>
                <p class="text-gov-700 leading-relaxed">{{ $misi }}</p>
            </div>
        @empty
            <div class="sm:col-span-2">
                <x-ui.empty-state icon="list-checks" title="Misi belum tersedia" />
            </div>
        @endforelse
    </div>

    @if($profile->source_note)
        <p class="text-xs text-gov-400 text-center mt-10 italic">{{ $profile->source_note }}</p>
    @endif
</section>
@endsection
