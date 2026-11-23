@extends('layouts.warga', ['title' => 'Masuk Akun Warga', 'breadcrumbs' => [['Akun Warga', null]], 'seo' => ['title' => 'Masuk Akun Warga', 'description' => 'Masuk ke akun warga Desa Penambangan.', 'robots' => 'noindex,nofollow']])

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 py-12">
    <div class="card p-6 sm:p-8">
        <p class="kicker">Akun Warga</p>
        <h2 class="font-display text-2xl font-extrabold text-gov-800 mt-1">Masuk</h2>
        <p class="text-sm text-slate-500 mt-2">Masuk agar pengaduan dan permohonan Anda tercatat di akun, dan balasan dari desa dikirim ke email Anda.</p>

        <form action="{{ route('warga.login.submit') }}" method="POST" class="space-y-4 mt-6">
            @csrf
            <x-form.input name="email" type="email" label="Email" required autocomplete="username" />
            <x-form.input name="password" type="password" label="Kata sandi" required autocomplete="current-password" />
            <div class="flex items-center justify-between text-sm">
                <label class="inline-flex items-center gap-2 text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded"> Ingat saya</label>
                <a href="{{ route('warga.password.request') }}" class="font-semibold text-gov-600 hover:underline">Lupa kata sandi?</a>
            </div>
            <button type="submit" class="btn btn-primary w-full"><i data-lucide="log-in" class="w-4 h-4"></i> Masuk</button>
        </form>

        <p class="text-sm text-slate-500 mt-6 text-center">Belum punya akun? <a href="{{ route('warga.register') }}" class="font-semibold text-gov-600 hover:underline">Daftar sebagai warga</a></p>
        <p class="text-xs text-slate-400 mt-4 text-center">Perangkat desa &amp; Kepala Desa: klik tombol <strong>Masuk</strong> di header, lalu pilih tab "Perangkat Desa".</p>
    </div>
</div>
@endsection
