@extends('layouts.warga', ['title' => 'Buat Pengaduan', 'breadcrumbs' => [['Pengaduan Publik', null]], 'seo' => ['title' => 'Pengaduan Publik', 'description' => 'Sampaikan pengaduan, aspirasi, permohonan informasi, atau laporan pelanggaran kepada Pemerintah Desa Penambangan.']])

@section('content')
@php
    // Akun warga yang sedang login (staff yang login tetap diperlakukan seperti pengunjung biasa di form ini).
    $wargaUser = auth()->user()?->isWarga() ? auth()->user() : null;
@endphp
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-12" x-data="{ anonymous: {{ old('is_anonymous') ? 'true' : 'false' }} }">

    @if(session('complaint_number'))
        <div class="aurora rounded-xl p-8 mb-10 text-center">
            <i data-lucide="badge-check" class="w-10 h-10 text-sky-300 mx-auto"></i>
            <p class="mt-3 text-gov-200">Pengaduan Anda tercatat. Simpan dua data berikut untuk melihat status:</p>
            <div class="grid sm:grid-cols-2 gap-4 mt-5 max-w-lg mx-auto">
                <div class="stat-glass p-4"><p class="text-xs font-medium text-gov-300">Nomor Pengaduan</p><p class="font-display text-2xl font-bold text-white tabular-nums">{{ session('complaint_number') }}</p></div>
                <div class="stat-glass p-4"><p class="text-xs font-medium text-gov-300">Kode Cek (rahasia)</p><p class="font-display text-2xl font-bold text-white tracking-widest tabular-nums">{{ session('tracking_code') }}</p></div>
            </div>
            @if(session('reply_email'))
                <p class="text-sm text-gov-200 mt-5">Tanggapan dari desa akan dikirim ke email akun Anda (<strong>{{ session('reply_email') }}</strong>) dan tampil di <a href="{{ route('warga.dashboard') }}" class="underline font-semibold">Akun Saya</a>.</p>
            @endif
            <a href="{{ route('public.pengaduan.status', ['nomor' => session('complaint_number')]) }}" class="btn btn-glow mt-6">Cek Status</a>
        </div>
    @endif

    @if(! $wargaUser)
        <div class="rounded-xl border border-gov-100 bg-gov-50 p-4 mb-6 text-sm text-slate-600 flex flex-wrap items-center justify-between gap-3">
            <p>Ingin balasan desa dikirim ke email Anda? <strong class="text-gov-800">Masuk atau daftar akun warga</strong> sebelum mengirim. Tanpa akun, pengaduan tetap bisa dikirim dan dipantau dengan nomor + kode cek.</p>
            <div class="flex gap-2 flex-shrink-0">
                <a href="{{ route('warga.login') }}" class="btn btn-outline !py-2">Masuk</a>
                <a href="{{ route('warga.register') }}" class="btn btn-primary !py-2">Daftar</a>
            </div>
        </div>
    @elseif($wargaUser->canReceiveEmail())
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 mb-6 text-sm text-emerald-800">
            Anda masuk sebagai <strong>{{ $wargaUser->name }}</strong>. Tanggapan desa akan dikirim ke email akun Anda: <strong>{{ \App\Support\Mask::email($wargaUser->email) }}</strong>.
        </div>
    @else
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 mb-6 text-sm text-amber-800">
            Email akun Anda belum diverifikasi, sehingga balasan desa belum dikirim ke email. <a href="{{ route('warga.dashboard') }}" class="underline font-semibold">Verifikasi sekarang</a> — pengaduan tetap bisa dikirim dan tampil di Akun Saya.
        </div>
    @endif

    <form action="{{ route('public.pengaduan.submit') }}" method="POST" enctype="multipart/form-data" class="card p-6 sm:p-8 space-y-5">
        @csrf
        <h2 class="font-display text-base font-semibold text-gov-800">Formulir Pengaduan</h2>

        <label class="flex items-center gap-3 rounded-xl bg-gov-50 p-4 cursor-pointer">
            <input type="checkbox" name="is_anonymous" value="1" x-model="anonymous" class="w-5 h-5 rounded text-gov-600">
            @if($wargaUser)
                <span class="text-sm"><strong class="text-gov-800">Kirim sebagai anonim.</strong> Nama, NIK, kontak, dan <strong>email Anda tidak ditampilkan kepada petugas</strong>. Balasan tetap dikirim ke email akun Anda.</span>
            @else
                <span class="text-sm"><strong class="text-gov-800">Kirim sebagai anonim.</strong> Nama, NIK, dan kontak tidak disimpan.</span>
            @endif
        </label>

        <div x-show="!anonymous" class="grid sm:grid-cols-2 gap-5">
            <x-form.input name="reporter_name" label="Nama" autocomplete="name" :value="$wargaUser?->name" />
            <x-form.input name="reporter_contact" label="Nomor HP" inputmode="tel" :value="$wargaUser?->phone_number" />
            <div class="sm:col-span-2"><x-form.input name="reporter_nik" label="NIK (opsional)" inputmode="numeric" maxlength="16" hint="Boleh dikosongkan. Tidak ditampilkan di publik." /></div>
        </div>

        <div class="grid sm:grid-cols-2 gap-5">
            <x-form.select name="category" label="Kategori" :options="$categories" :selected="old('category', $preset)" required />
            <x-form.input name="location" label="Lokasi" hint="Contoh: RT 02 RW 01, Dusun A" />
        </div>
        <x-form.input name="subject" label="Judul" required />
        <x-form.textarea name="description" label="Isi pengaduan" rows="6" required />
        <x-form.file-upload name="attachment" label="Lampiran (opsional)" hint="JPG/PNG/PDF, maks 5 MB." />

        <button type="submit" class="btn btn-primary w-full !py-3.5"><i data-lucide="send" class="w-4 h-4"></i> Kirim Pengaduan</button>
    </form>

    <p class="text-center text-sm text-slate-500 mt-6">Sudah mengirim? <a href="{{ route('public.pengaduan.status') }}" class="font-semibold text-gov-600 hover:underline">Cek status pengaduan</a></p>
</div>
@endsection
