{{-- Ubah password & PIN akun staff (melanjutkan fungsi internal/change-password.blade.php lama). --}}
@extends('layouts.app', ['title' => 'Ubah Password/PIN'])

@section('content')
<div class="max-w-lg space-y-5">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="font-semibold text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
            <i data-lucide="lock" class="w-4 h-4 text-gray-400"></i> Ubah Password
        </h3>
        <form action="{{ route('staff.akun.update-password') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <x-form.input name="current_password" type="password" label="Password Saat Ini" required />
            <x-form.input name="password" type="password" label="Password Baru" required hint="Minimal 8 karakter" />
            <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password Baru" required />
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Simpan Password</button>
        </form>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="font-semibold text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
            <i data-lucide="key-round" class="w-4 h-4 text-gray-400"></i> Ubah PIN Login Cepat
        </h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">PIN dipakai untuk login cepat lewat modal di portal warga.</p>
        <form action="{{ route('staff.akun.update-pin') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <x-form.input name="pin" type="password" label="PIN Baru (6 digit)" required maxlength="6" inputmode="numeric" />
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Simpan PIN</button>
        </form>
    </div>
</div>
@endsection
