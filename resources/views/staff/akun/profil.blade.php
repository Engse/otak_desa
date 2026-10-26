{{-- Profil Publik Perangkat Desa — form edit oleh masing-masing staff. --}}
@extends('layouts.app', ['title' => 'Edit Profil Publik'])

@section('content')
<div class="max-w-3xl space-y-6" x-data="{ photoPreview: null }">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
                <i data-lucide="user-circle" class="w-5 h-5 text-gov-500"></i>
                Profil Publik Perangkat Desa
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                Informasi di bawah akan tampil di halaman
                <a href="{{ route('public.profil.struktur') }}" target="_blank" class="text-gov-600 hover:underline font-medium">Perangkat Desa</a>
                pada portal warga.
            </p>
        </div>
        <a href="{{ route('public.profil.struktur') }}" target="_blank"
           class="hidden sm:flex items-center gap-1.5 text-xs text-gov-600 border border-gov-200 rounded-lg px-3 py-2 hover:bg-gov-50 transition">
            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            Lihat di Website
        </a>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl px-4 py-3 flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ route('staff.akun.profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- ── FOTO PROFIL ── --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="font-semibold text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
                <i data-lucide="image" class="w-4 h-4 text-gov-500"></i> Foto Profil Resmi
            </h2>

            <div class="flex items-center gap-6">
                {{-- Preview --}}
                <div class="flex-shrink-0">
                    <div class="w-28 h-28 rounded-full overflow-hidden bg-gov-100 flex items-center justify-center border-4 border-gov-200 shadow">
                        <template x-if="photoPreview">
                            <img :src="photoPreview" class="w-full h-full object-cover" alt="Preview">
                        </template>
                        <template x-if="!photoPreview">
                            @if($official->photo_url)
                                <img src="{{ $official->photo_url }}" class="w-full h-full object-cover" alt="{{ $official->name }}">
                            @else
                                <i data-lucide="user" class="w-12 h-12 text-gov-300"></i>
                            @endif
                        </template>
                    </div>
                </div>

                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Upload Foto
                        <span class="font-normal text-gray-400">(JPG/PNG/WEBP, maks. 2 MB)</span>
                    </label>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                           class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-gov-50 file:text-gov-700 hover:file:bg-gov-100 cursor-pointer"
                           @change="photoPreview = URL.createObjectURL($event.target.files[0])">
                    @error('photo')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    <p class="text-xs text-gray-400 mt-1">Gunakan foto resmi dengan latar belakang netral dan pencahayaan baik.</p>
                </div>
            </div>
        </div>

        {{-- ── IDENTITAS ── --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="font-semibold text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
                <i data-lucide="id-card" class="w-4 h-4 text-gov-500"></i> Identitas & Jabatan
            </h2>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <x-form.input name="name" label="Nama Lengkap" :value="old('name', $official->name)" required maxlength="120"
                        hint="Nama tanpa gelar. Gelar diisi terpisah di kolom Gelar." />
                </div>
                <div>
                    <x-form.input name="title" label="Gelar Akademik" :value="old('title', $official->title)" maxlength="80"
                        placeholder="mis. S.H., S.Pd., M.M." hint="Gelar akan ditampilkan setelah nama." />
                </div>
                <div>
                    <x-form.input name="position" label="Jabatan" :value="old('position', $official->position)" required maxlength="120"
                        placeholder="mis. Kepala Desa, Sekretaris Desa" />
                </div>
                <div>
                    <x-form.input name="period" label="Periode Menjabat" :value="old('period', $official->period)" maxlength="60"
                        placeholder="mis. 2020–2026" />
                </div>
                <div class="flex items-center gap-3 pt-6">
                    <label class="flex items-center gap-2 cursor-pointer select-none">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ $official->is_active ? 'checked' : '' }}
                               class="w-4 h-4 rounded text-gov-600 border-gray-300 focus:ring-gov-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300 font-medium">Tampilkan di website</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- ── KONTAK & JAM PELAYANAN ── --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="font-semibold text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
                <i data-lucide="phone" class="w-4 h-4 text-gov-500"></i> Kontak & Jam Pelayanan
            </h2>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <x-form.input name="phone" label="Nomor Kontak Resmi" :value="old('phone', $official->phone)" maxlength="60"
                        placeholder="mis. (031) 891XXXX / 0812XXXXXXXX" />
                </div>
                <div>
                    <x-form.input name="email_official" type="email" label="Email Resmi/Dinas" :value="old('email_official', $official->email_official)" maxlength="120"
                        placeholder="mis. kades@penambangan.desa.id" />
                </div>
                <div class="sm:col-span-2">
                    <x-form.input name="office_hours" label="Jam Pelayanan" :value="old('office_hours', $official->office_hours)" maxlength="200"
                        placeholder="mis. Senin–Jumat 08.00–16.00 WIB, Sabtu 08.00–12.00 WIB"
                        hint="Informasikan jam kantor atau jam bisa dihubungi." />
                </div>
            </div>
        </div>

        {{-- ── VISI & MISI ── --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="font-semibold text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
                <i data-lucide="target" class="w-4 h-4 text-gov-500"></i> Visi & Misi
            </h2>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Visi <span class="font-normal text-gray-400">(opsional, maks 600 karakter)</span>
                    </label>
                    <textarea name="vision" rows="3" maxlength="600"
                              class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-100 px-3 py-2 text-sm focus:border-gov-500 focus:ring-2 focus:ring-gov-500/20 outline-none transition resize-none"
                              placeholder="Visi jabatan atau pelayanan Anda…">{{ old('vision', $official->vision) }}</textarea>
                    @error('vision')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Misi <span class="font-normal text-gray-400">(opsional, maks 2000 karakter)</span>
                    </label>
                    <textarea name="mission" rows="5" maxlength="2000"
                              class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-100 px-3 py-2 text-sm focus:border-gov-500 focus:ring-2 focus:ring-gov-500/20 outline-none transition resize-none"
                              placeholder="Tulis misi atau program kerja bidang Anda…">{{ old('mission', $official->mission) }}</textarea>
                    @error('mission')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- ── BIO ── --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="font-semibold text-gray-700 dark:text-gray-200 mb-4 flex items-center gap-2">
                <i data-lucide="file-text" class="w-4 h-4 text-gov-500"></i> Narasi Singkat
            </h2>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Bio <span class="font-normal text-gray-400">(opsional, maks 600 karakter)</span>
            </label>
            <textarea name="bio" rows="3" maxlength="600"
                      class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-100 px-3 py-2 text-sm focus:border-gov-500 focus:ring-2 focus:ring-gov-500/20 outline-none transition resize-none"
                      placeholder="Ceritakan latar belakang atau pengalaman singkat Anda…">{{ old('bio', $official->bio) }}</textarea>
            @error('bio')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
        </div>

        {{-- Aksi --}}
        <div class="flex items-center justify-between pt-2 pb-6">
            <p class="text-xs text-gray-400">Perubahan akan langsung tampil di portal warga setelah disimpan.</p>
            <div class="flex gap-3">
                <a href="{{ route('staff.dashboard') }}"
                   class="px-5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 text-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-lg bg-gov-700 hover:bg-gov-800 text-white text-sm font-medium transition shadow-sm flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    Simpan Profil
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
