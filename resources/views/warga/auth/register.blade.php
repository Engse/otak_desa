@extends('layouts.warga', ['title' => 'Daftar Akun Warga', 'breadcrumbs' => [['Akun Warga', null]], 'seo' => ['title' => 'Daftar Akun Warga', 'description' => 'Buat akun warga Desa Penambangan untuk mengajukan pengaduan dan surat secara online.', 'robots' => 'noindex,nofollow']])

@section('content')
<div class="max-w-xl mx-auto px-4 sm:px-6 py-12">
    <div class="card p-6 sm:p-8">
        <p class="kicker">Akun Warga</p>
        <h2 class="font-display text-2xl font-extrabold text-gov-800 mt-1">Daftar</h2>
        <p class="text-sm text-slate-500 mt-2">Dengan akun warga, pengaduan dan permohonan surat Anda tercatat, dan <strong>balasan dari desa dikirim ke email Anda</strong>. Akun warga hanya untuk layanan publik — tidak memberi akses ke data internal desa.</p>

        <form action="{{ route('warga.register.submit') }}" method="POST" class="space-y-4 mt-6">
            @csrf
            {{-- Jebakan bot: disembunyikan dari manusia, jangan diisi. --}}
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <x-form.input name="name" label="Nama lengkap" required autocomplete="name" />
            <x-form.input name="email" type="email" label="Email" required autocomplete="email" hint="Gunakan email aktif milik Anda. Kami kirim tautan verifikasi ke alamat ini." />
            <x-form.input name="phone_number" label="Nomor HP / WhatsApp (opsional)" inputmode="tel" autocomplete="tel" hint="Dipakai untuk mengisi otomatis formulir layanan." />
            <div class="grid sm:grid-cols-2 gap-4">
                <x-form.input name="password" type="password" label="Kata sandi" required autocomplete="new-password" hint="Minimal 8 karakter, ada huruf dan angka." />
                <x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi" required autocomplete="new-password" />
            </div>

            <label class="flex items-start gap-3 rounded-2xl bg-gov-50 p-4 cursor-pointer text-sm text-slate-600">
                <input type="checkbox" name="terms" value="1" class="mt-0.5 w-5 h-5 rounded text-gov-600" @checked(old('terms'))>
                <span>Saya setuju data nama, email, dan nomor HP saya dipakai Pemerintah Desa Penambangan untuk memproses pengaduan dan layanan saya. NIK tidak disimpan di akun.</span>
            </label>
            @error('terms')<p class="text-xs text-red-500 -mt-2">{{ $message }}</p>@enderror

            <button type="submit" class="btn btn-primary w-full !py-3.5"><i data-lucide="user-plus" class="w-4 h-4"></i> Buat Akun</button>
        </form>

        <p class="text-sm text-slate-500 mt-6 text-center">Sudah punya akun? <a href="{{ route('warga.login') }}" class="font-semibold text-gov-600 hover:underline">Masuk</a></p>
    </div>
</div>
@endsection
