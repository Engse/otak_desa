@extends('layouts.warga', ['title' => 'Permohonan Surat', 'breadcrumbs' => [['Layanan', route('public.layanan.index')]], 'seo' => ['title' => 'Permohonan Surat Online', 'description' => 'Ajukan surat keterangan Desa Penambangan secara online dan pantau statusnya.']])

@section('content')
@php
    $typesJson = $letterTypes->mapWithKeys(fn ($t) => [$t->id => ['name' => $t->name, 'days' => $t->processing_days, 'requirements' => (array) $t->requirements]]);
@endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-12" x-data="{ types: {{ \Illuminate\Support\Js::from($typesJson) }}, selected: '{{ old('letter_type_id', $selectedType?->id) }}' }">

    @if(session('letter_number'))
        <div class="aurora rounded-3xl p-8 mb-10 text-center">
            <i data-lucide="party-popper" class="w-10 h-10 text-accent-400 mx-auto"></i>
            <p class="mt-3 text-gov-200">Permohonan berhasil dikirim. Nomor permohonan Anda:</p>
            <p class="font-display text-4xl font-extrabold gradient-text mt-1">{{ session('letter_number') }}</p>
            <p class="text-sm text-gov-200 mt-3">Simpan nomor ini. Untuk mengecek status, gunakan nomor permohonan <strong>dan</strong> nomor HP yang Anda isi.</p>
            <a href="{{ route('public.layanan.status') }}" class="btn btn-glow mt-5">Cek Status</a>
        </div>
    @endif

    <form action="{{ route('public.layanan.submit') }}" method="POST" enctype="multipart/form-data" class="grid lg:grid-cols-5 gap-8">
        @csrf
        <div class="lg:col-span-3 card p-6 sm:p-8 space-y-5">
            <h2 class="font-display text-xl font-extrabold text-gov-800">Data Pemohon</h2>
            <div>
                <label for="letter_type_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Jenis Surat <span class="text-red-500">*</span></label>
                <select id="letter_type_id" name="letter_type_id" x-model="selected" required class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
                    <option value="" disabled>Pilih jenis surat…</option>
                    @foreach($letterTypes as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach
                </select>
                @error('letter_type_id')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>
            <x-form.input name="applicant_name" label="Nama Lengkap" required autocomplete="name" />
            <div class="grid sm:grid-cols-2 gap-5">
                <x-form.input name="nik" label="NIK" required inputmode="numeric" maxlength="16" hint="16 digit. Dipakai petugas untuk verifikasi; tidak ditampilkan di publik." />
                <x-form.input name="phone_number" label="Nomor HP / WhatsApp" required inputmode="tel" hint="Dipakai untuk mengecek status." />
            </div>
            <x-form.input name="address" label="Alamat (Dusun/RT/RW)" />
            <x-form.textarea name="purpose" label="Keperluan" rows="3" />

            <h2 class="font-display text-xl font-extrabold text-gov-800 pt-2">Unggah Persyaratan</h2>
            <div class="grid sm:grid-cols-2 gap-5">
                <x-form.file-upload name="ktp_file" label="KTP" hint="JPG/PNG/PDF, maks 5 MB." />
                <x-form.file-upload name="kk_file" label="Kartu Keluarga" hint="JPG/PNG/PDF, maks 5 MB." />
            </div>
            <x-form.file-upload name="supporting_files" label="Dokumen pendukung (opsional)" :multiple="true" hint="Hingga 5 berkas, maks 5 MB per berkas." />

            <button type="submit" class="btn btn-primary w-full !py-3.5"><i data-lucide="send" class="w-4 h-4"></i> Kirim Permohonan</button>
            <p class="text-xs text-slate-400">Berkas disimpan privat dan hanya dapat dilihat petugas berwenang. Akses petugas dicatat dalam audit log.</p>
        </div>

        <aside class="lg:col-span-2">
            <div class="card p-6 sticky top-36">
                <p class="kicker">Persyaratan</p>
                <template x-if="selected && types[selected]">
                    <div>
                        <h3 class="font-display font-bold text-gov-800 mt-1" x-text="types[selected].name"></h3>
                        <p class="text-sm text-slate-500 mt-1">Estimasi: <strong x-text="types[selected].days"></strong> hari kerja setelah berkas lengkap.</p>
                        <ul class="mt-4 space-y-2 text-sm text-slate-600">
                            <template x-for="item in types[selected].requirements" :key="item">
                                <li class="flex gap-2"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5"></i><span x-text="item"></span></li>
                            </template>
                        </ul>
                    </div>
                </template>
                <p x-show="!selected" class="text-sm text-slate-500 mt-2">Pilih jenis surat untuk melihat persyaratannya.</p>
                <a href="{{ route('public.ai-desa.chat') }}" class="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-gov-600"><i data-lucide="sparkles" class="w-4 h-4"></i> Bingung? Tanya AI Desa</a>
            </div>
        </aside>
    </form>
</div>
@endsection
