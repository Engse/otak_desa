{{--
    Riwayat/sejarah pembangunan desa (Modul 1: Knowledge Desa).
    $histories - koleksi VillageHistory, urut berdasarkan year/order_number.

    CATATAN AUDIT (fase merge): paragraf pembuka di bawah ini sudah ada
    sejak Project A dan berisi klaim spesifik ("berbatasan Kabupaten
    Mojokerto", "Sungai Mas") yang TIDAK bisa saya verifikasi lewat riset
    web pada fase ini. Riset saya justru menemukan sumber lain (blog BPD
    Penambangan) yang menyebut desa tetangga berbeda (Wringinanom di utara,
    Wonokupang/Bogem Pinggir di barat, Bakalan Wringinpitu di selatan,
    Jeruklegi/Balongbendo di timur) - jumlah 3 dusun-nya cocok, tapi detail
    batas wilayah & nama sungai ini SEBAIKNYA dicek ulang ke Kantor Desa/
    BPS sebelum tampil ke publik, sesuai prinsip anti-fabrikasi master
    prompt bagian B. Data yang sudah saya verifikasi+sumber (Kades, Pasar
    Surungan, TMMD, Mangetan Kanal) ada di VillageProfile (lihat
    visi-misi.blade.php & VillageProfileSeeder).
--}}
@extends('layouts.warga', ['title' => 'Sejarah & Riwayat Pembangunan'])

@section('content')
<section class="max-w-4xl mx-auto px-4 sm:px-6 py-16">
    <div class="text-center mb-10">
        <h1 class="font-display text-2xl font-bold text-gov-900">Sejarah &amp; Riwayat Pembangunan Desa</h1>
        <p class="text-sm text-gov-500 mt-2">Linimasa perjalanan dan pencapaian pembangunan desa dari masa ke masa.</p>
    </div>

    <div class="bg-gov-50 border border-gov-100 rounded-xl p-6 mb-14 text-gov-700 leading-relaxed">
        <p>
            Desa Penambangan merupakan desa paling barat di Kabupaten Sidoarjo, berbatasan
            langsung dengan Kabupaten Mojokerto, dan terbagi atas tiga dusun: <strong>Dusun
            Penambangan</strong>, <strong>Dusun Kedungsari</strong>, dan <strong>Dusun Surungan</strong>.
            Wilayahnya dilintasi dua aliran sungai — Sungai Mas di sisi utara dan Sungai
            Mangetan (pecahan Sungai Brantas) di sisi selatan — yang sejak lama menjadi
            urat nadi transportasi dan perekonomian warga.
        </p>
    </div>

    <div class="relative border-l-2 border-gov-100 ml-4">
        @forelse($histories ?? [] as $history)
            <div class="mb-12 ml-8 relative">
                <span class="absolute -left-[41px] top-0 w-5 h-5 rounded-full bg-gov-700 border-4 border-white ring-2 ring-gov-100"></span>
                <span class="inline-block bg-gold-500/20 text-gold-600 text-xs font-bold px-2.5 py-1 rounded mb-2">
                    {{ $history->period ?: $history->year }}
                </span>
                <h3 class="font-display font-semibold text-base text-gov-900">{{ $history->title }}</h3>
                <p class="text-gov-600 mt-2 leading-relaxed">{{ $history->description }}</p>
                @if($history->cover_image)
                    <img src="{{ asset('storage/' . $history->cover_image) }}" alt="{{ $history->title }}"
                         class="rounded-lg mt-4 w-full max-w-md object-cover">
                @endif
            </div>
        @empty
            <div class="ml-8">
                <x-ui.empty-state icon="scroll-text" title="Riwayat pembangunan belum tersedia"
                    description="Linimasa sejarah dan pembangunan desa akan tampil di sini setelah ditambahkan staff." />
            </div>
        @endforelse
    </div>
</section>
@endsection
