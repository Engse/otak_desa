{{-- Import penduduk CSV - langkah 1: unggah. $columns (nama kolom CSV), $maxRows --}}
@extends('layouts.app', ['title' => 'Import Data Penduduk'])

@section('content')
    <x-ui.page-header title="Import Data Penduduk" description="Unggah CSV, periksa pratinjau dan error per baris, lalu konfirmasi sebelum data disimpan."
        :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Import Data']]">
        <x-slot:actions>
            <a href="{{ route('staff.database.import.template') }}" class="btn-s btn-s-outline"><i data-lucide="file-down" class="w-4 h-4" aria-hidden="true"></i> Unduh berkas contoh</a>
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.database._nav')

    <div class="grid lg:grid-cols-3 gap-6">
        <section class="panel p-5 lg:col-span-2" aria-labelledby="upload-title">
            <h3 id="upload-title" class="font-display font-bold text-lg mb-3">1. Unggah berkas CSV</h3>
            <form method="POST" action="{{ route('staff.database.import.upload') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-form.file-upload name="file" label="Berkas CSV" required hint="Format .csv (koma atau titik-koma, UTF-8). Maks 1 MB dan {{ number_format($maxRows, 0, ',', '.') }} baris." />
                <button type="submit" class="btn-s btn-s-primary"><i data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i> Unggah &amp; lihat pratinjau</button>
            </form>
            <p class="text-xs text-slate-500 mt-4">Belum ada data yang tersimpan pada langkah ini. Data baru berstatus “perlu verifikasi”. Hanya baris valid yang disimpan; baris error dilewati.</p>
        </section>

        <aside class="panel p-5" aria-labelledby="format-title">
            <h3 id="format-title" class="font-display font-bold text-lg mb-3">Format kolom</h3>
            <p class="text-sm text-slate-500 mb-2">Baris pertama harus berisi nama kolom berikut (tanpa memedulikan huruf besar/kecil):</p>
            <ul class="text-xs font-mono space-y-0.5">
                @foreach($columns as $column)<li>{{ $column }}</li>@endforeach
            </ul>
            <ul class="text-xs text-slate-500 mt-4 space-y-1.5 list-disc pl-4">
                <li><code>jenis_kelamin</code>: L atau P. <code>tanggal_lahir</code>: YYYY-MM-DD.</li>
                <li><code>id_keluarga</code>: ID KK demo (mis. DEMO-KK-0001), bukan No. KK.</li>
                <li>RT/RW harus sama dengan keluarga yang dirujuk.</li>
                <li>Hanya CSV yang didukung; XLSX belum tersedia.</li>
            </ul>
        </aside>
    </div>
@endsection
