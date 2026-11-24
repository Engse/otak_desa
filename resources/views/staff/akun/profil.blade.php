@extends('layouts.app', ['title' => 'Edit Profil Staff'])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    {{-- Banner Notifikasi Integrasi --}}
    <div class="rounded-2xl p-5 bg-gradient-to-r from-sky-500/10 via-blue-500/10 to-indigo-500/10 border border-sky-500/20 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-sky-500 text-white flex items-center justify-center flex-shrink-0 shadow-md shadow-sky-500/20">
                <i data-lucide="network" class="w-5 h-5"></i>
            </div>
            <div>
                <h2 class="font-display font-bold text-slate-800 dark:text-white text-base">Sinkronisasi Struktur Desa Otomatis</h2>
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                    Data profil yang Anda perbarui di sini (nama, foto, jabatan, kontak, periode, visi &amp; misi) akan <strong>langsung terhubung dan tampil otomatis</strong> di halaman publik <a href="{{ route('public.profil.struktur') }}" target="_blank" class="text-sky-600 dark:text-sky-400 font-semibold underline">Struktur Pemerintahan Desa</a>.
                </p>
            </div>
        </div>
        <a href="{{ route('public.profil.struktur') }}" target="_blank" rel="noopener"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-white/10 shadow-xs hover:bg-sky-50 dark:hover:bg-slate-700 transition flex-shrink-0">
            <span>Lihat Halaman Publik</span>
            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
        </a>
    </div>

    {{-- Form Edit Profil --}}
    <form action="{{ route('staff.akun.update-profil') }}" method="POST" enctype="multipart/form-data"
          x-data="{
              photoPreview: '{{ $user->photo_url ?? '' }}',
              handlePhotoChange(event) {
                  const file = event.target.files[0];
                  if (file) {
                      this.photoPreview = URL.createObjectURL(file);
                  }
              }
          }"
          class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid md:grid-cols-3 gap-6">
            {{-- Kartu Kiri: Foto Profil & Info Cepat --}}
            <div class="md:col-span-1 space-y-5">
                <div class="panel p-6 text-center space-y-4">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Foto Profil</p>

                    <div class="relative w-32 h-32 mx-auto">
                        <template x-if="photoPreview">
                            <img :src="photoPreview" alt="Foto Profil"
                                 class="w-32 h-32 rounded-full object-cover border-4 border-white dark:border-slate-800 shadow-xl ring-2 ring-sky-500/30">
                        </template>
                        <template x-if="!photoPreview">
                            <div class="w-32 h-32 rounded-full flex items-center justify-center text-white text-3xl font-extrabold shadow-xl border-4 border-white dark:border-slate-800 ring-2 ring-sky-500/30"
                                 style="background: linear-gradient(135deg, #7c5cff, #22d3ee)">
                                {{ strtoupper(substr($user->name ?? 'AD', 0, 2)) }}
                            </div>
                        </template>
                    </div>

                    <div>
                        <label for="photo" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold bg-sky-50 dark:bg-white/10 text-sky-600 dark:text-sky-300 border border-sky-200 dark:border-white/15 hover:bg-sky-100 cursor-pointer transition">
                            <i data-lucide="camera" class="w-4 h-4"></i>
                            <span>Ganti Foto Profil</span>
                        </label>
                        <input type="file" id="photo" name="photo" accept="image/png,image/jpeg,image/webp"
                               @change="handlePhotoChange($event)" class="sr-only">
                        <p class="text-[11px] text-slate-400 mt-2">JPG, PNG, atau WebP. Maksimal 2MB.</p>
                        @error('photo')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-white/10 space-y-1.5 text-left">
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Peran Akun</p>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                {{ $user->staffRole?->name ?? ($user->isKades() ? 'Kepala Desa' : 'Staff Desa') }}
                            </p>
                        </div>
                        <p class="text-[11px] text-slate-400">Jabatan diatur oleh Admin melalui modul Peran &amp; Izin.</p>
                    </div>
                </div>
            </div>

            {{-- Kartu Kanan: Form Isian Profil --}}
            <div class="md:col-span-2 panel p-6 space-y-5">
                <div class="border-b border-slate-100 dark:border-white/10 pb-4">
                    <h3 class="font-display font-bold text-lg text-slate-800 dark:text-white">Identitas &amp; Kontak Resmi</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Informasi resmi yang akan ditampilkan pada struktur pemerintahan desa.</p>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <x-form.input name="name" label="Nama Lengkap (beserta gelar)" :value="old('name', $user->name)" required placeholder="Contoh: Helmy Firmansyah, S.H." />
                    </div>

                    <div>
                        <x-form.input name="email" type="email" label="Email Resmi" :value="old('email', $user->email)" required placeholder="nama@penambangan.test" hint="Email login &amp; korespondensi resmi" />
                    </div>

                    <div>
                        <x-form.input name="phone_number" label="Nomor HP / WhatsApp" :value="old('phone_number', $user->phone_number)" placeholder="Contoh: 081234567890" hint="Kontak pelayanan dinas" />
                    </div>

                    <div>
                        <x-form.input name="period" label="Periode Jabatan" :value="old('period', $user->period ?? $official?->period)" placeholder="Contoh: 2020 - 2026 atau 2024 - 2030" hint="Masa bakti masa dinas" />
                    </div>

                    <div>
                        <x-form.input name="office_address" label="Alamat Kantor / Ruangan" :value="old('office_address', $user->office_address ?? $official?->office_address ?? 'Kantor Balai Desa Penambangan, Balongbendo')" placeholder="Ruang Kerja / Alamat Kantor" />
                    </div>
                </div>

                <div class="border-t border-slate-100 dark:border-white/10 pt-5 space-y-4">
                    <div>
                        <h4 class="font-display font-bold text-base text-slate-800 dark:text-white">Visi &amp; Misi Jabatan / Desa</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Visi dan butir misi akan ditampilkan di kartu profil struktur pemerintahan Anda.</p>
                    </div>

                    <x-form.textarea name="vision" label="Visi" :value="old('vision', $user->vision ?? $official?->vision)" rows="3" placeholder="Tuliskan visi pengabdian atau arah kepemimpinan..." hint="Ringkasan visi cita-cita pembangunan atau pelayanan Anda." />

                    <x-form.textarea name="missions" label="Misi" :value="old('missions', $user->missions ?? $official?->missions)" rows="5" placeholder="Tuliskan poin-poin misi (tulis 1 butir per baris)..." hint="Tulis tiap poin misi pada baris baru (Enter) agar otomatis tersusun rapi." />
                </div>

                <div class="border-t border-slate-100 dark:border-white/10 pt-5 flex items-center justify-between">
                    <p class="text-xs text-slate-400">Pastikan data sudah benar sebelum menyimpan.</p>
                    <button type="submit" class="btn-s btn-s-primary px-6 py-2.5">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Profil</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
