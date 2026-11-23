@extends('layouts.warga', ['title' => 'Lupa Kata Sandi', 'breadcrumbs' => [['Akun Warga', route('warga.login')]], 'seo' => ['title' => 'Lupa Kata Sandi', 'robots' => 'noindex,nofollow']])

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 py-12">
    <div class="card p-6 sm:p-8">
        <h2 class="font-display text-2xl font-extrabold text-gov-800">Lupa kata sandi?</h2>
        <p class="text-sm text-slate-500 mt-2">Masukkan email akun warga Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi.</p>

        <form action="{{ route('warga.password.email') }}" method="POST" class="space-y-4 mt-6">
            @csrf
            <x-form.input name="email" type="email" label="Email" required autocomplete="email" />
            <button type="submit" class="btn btn-primary w-full"><i data-lucide="mail" class="w-4 h-4"></i> Kirim Tautan</button>
        </form>

        <p class="text-sm text-slate-500 mt-6 text-center"><a href="{{ route('warga.login') }}" class="font-semibold text-gov-600 hover:underline">Kembali ke halaman masuk</a></p>
        <p class="text-xs text-slate-400 mt-3 text-center">Akun perangkat desa tidak dapat diatur ulang dari sini; hubungi admin sistem desa.</p>
    </div>
</div>
@endsection
