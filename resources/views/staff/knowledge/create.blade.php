{{-- Form tambah dokumen baru. $categories - koleksi DocumentCategory. --}}
@extends('layouts.app', ['title' => 'Tambah Dokumen'])

@section('content')
<div class="max-w-2xl">
    <a href="{{ route('staff.knowledge.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 flex items-center gap-1 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Knowledge Desa
    </a>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('staff.knowledge.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <x-form.input name="title" label="Judul Dokumen" required />

            <div class="grid sm:grid-cols-2 gap-5">
                <x-form.select name="category_id" label="Kategori" required
                    :options="collect($categories ?? [])->pluck('name', 'id')->all()" />
                <x-form.input name="period" label="Periode" hint='Mis. "2021-2026" atau "2025"' />
            </div>

            <div class="grid sm:grid-cols-2 gap-5">
                <x-form.input name="year" label="Tahun" type="number" min="1990" max="2100" hint="Kosongkan = diambil dari Periode." />
                <x-form.input name="tags" label="Tag" hint="Pisahkan dengan koma, mis. anggaran, jalan, 2026" />
            </div>

            <x-form.textarea name="description" label="Deskripsi Singkat" :rows="3" />

            <div class="grid sm:grid-cols-2 gap-5">
                <x-form.select name="access_level" label="Tingkat Akses" required :options="[
                    'public' => 'Publik (semua warga)',
                    'staff' => 'Staff/Petugas',
                    'kades' => 'Kepala Desa saja',
                ]" />
                <x-form.select name="status" label="Status" required :options="[
                    'draft' => 'Draf',
                    'published' => 'Terbitkan',
                ]" selected="draft" />
            </div>

            <x-form.file-upload name="file" label="File Dokumen" required hint="PDF/DOCX/TXT/JPG/PNG diindeks untuk AI Desa. Maks 10MB. Disimpan privat." />

            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 bg-blue-50 dark:bg-blue-900/20 rounded-lg px-4 py-3">
                <input type="checkbox" name="generate_ai_summary" value="1" checked class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                <span class="flex items-center gap-1.5"><i data-lucide="sparkles" class="w-4 h-4 text-blue-500"></i> Buatkan ringkasan otomatis dengan AI setelah diunggah</span>
            </label>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Simpan Dokumen</button>
                <a href="{{ route('staff.knowledge.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
