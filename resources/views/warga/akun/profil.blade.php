@extends('layouts.warga', ['title' => 'Profil Saya', 'breadcrumbs' => [['Akun Saya', route('warga.dashboard')]], 'seo' => ['title' => 'Profil Saya', 'robots' => 'noindex,nofollow']])

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-8">

    <form action="{{ route('warga.profil.update') }}" method="POST" class="card p-6 sm:p-8 space-y-5">
        @csrf @method('PUT')
        <h2 class="font-display text-base font-semibold text-gov-800">Data Diri</h2>
        <x-form.input name="name" label="Nama lengkap" required :value="$user->name" autocomplete="name" />
        <x-form.input name="phone_number" label="Nomor HP / WhatsApp" inputmode="tel" :value="$user->phone_number" hint="Dipakai untuk mengisi otomatis formulir layanan." />
        <button type="submit" class="btn btn-primary"><i data-lucide="save" class="w-4 h-4"></i> Simpan</button>
    </form>

    <form action="{{ route('warga.email.update') }}" method="POST" class="card p-6 sm:p-8 space-y-5">
        @csrf @method('PUT')
        <div>
            <h2 class="font-display text-base font-semibold text-gov-800">Email Balasan Desa</h2>
            <p class="text-sm text-slate-500 mt-1">Balasan desa dikirim ke email ini. Email saat ini: <strong>{{ $user->email }}</strong>
                @if($user->hasVerifiedEmail()) (terverifikasi) @else (belum diverifikasi) @endif.
                Bila diubah, email baru harus diverifikasi ulang.</p>
        </div>
        <x-form.input name="email" type="email" label="Email baru" required autocomplete="email" />
        <x-form.input name="confirm_password" type="password" label="Kata sandi saat ini" required autocomplete="current-password" />
        <button type="submit" class="btn btn-outline"><i data-lucide="mail" class="w-4 h-4"></i> Ubah Email</button>
    </form>

    <form action="{{ route('warga.password.update') }}" method="POST" class="card p-6 sm:p-8 space-y-5">
        @csrf @method('PUT')
        <h2 class="font-display text-base font-semibold text-gov-800">Ganti Kata Sandi</h2>
        <x-form.input name="current_password" type="password" label="Kata sandi saat ini" required autocomplete="current-password" />
        <div class="grid sm:grid-cols-2 gap-4">
            <x-form.input name="password" type="password" label="Kata sandi baru" required autocomplete="new-password" hint="Minimal 8 karakter, ada huruf dan angka." />
            <x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi baru" required autocomplete="new-password" />
        </div>
        <button type="submit" class="btn btn-outline"><i data-lucide="key-round" class="w-4 h-4"></i> Ganti Kata Sandi</button>
    </form>
</div>
@endsection
