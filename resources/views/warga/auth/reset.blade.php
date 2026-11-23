@extends('layouts.warga', ['title' => 'Atur Ulang Kata Sandi', 'breadcrumbs' => [['Akun Warga', route('warga.login')]], 'seo' => ['title' => 'Atur Ulang Kata Sandi', 'robots' => 'noindex,nofollow']])

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 py-12">
    <div class="card p-6 sm:p-8">
        <h2 class="font-display text-2xl font-extrabold text-gov-800">Atur ulang kata sandi</h2>

        <form action="{{ route('warga.password.store') }}" method="POST" class="space-y-4 mt-6">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-form.input name="email" type="email" label="Email" required autocomplete="username" :value="$email" />
            <x-form.input name="password" type="password" label="Kata sandi baru" required autocomplete="new-password" hint="Minimal 8 karakter, ada huruf dan angka." />
            <x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi baru" required autocomplete="new-password" />
            <button type="submit" class="btn btn-primary w-full"><i data-lucide="key-round" class="w-4 h-4"></i> Simpan Kata Sandi</button>
        </form>
    </div>
</div>
@endsection
