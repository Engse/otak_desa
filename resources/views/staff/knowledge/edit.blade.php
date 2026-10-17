{{-- Form edit dokumen. $document - model Document yang diedit. $categories - koleksi DocumentCategory. --}}
@extends('layouts.app', ['title' => 'Edit Dokumen'])

@section('content')
<div class="max-w-2xl">
    <a href="{{ route('staff.knowledge.show', $document) }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 flex items-center gap-1 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Detail Dokumen
    </a>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('staff.knowledge.update', $document) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')
            <x-form.input name="title" label="Judul Dokumen" required :value="$document->title" />

            <div class="grid sm:grid-cols-2 gap-5">
                <x-form.select name="category_id" label="Kategori" required
                    :options="collect($categories ?? [])->pluck('name', 'id')->all()" :selected="$document->category_id" />
                <x-form.input name="period" label="Periode" :value="$document->period" />
            </div>

            <div class="grid sm:grid-cols-2 gap-5">
                <x-form.input name="year" label="Tahun" type="number" min="1990" max="2100" :value="$document->year" />
                <x-form.input name="tags" label="Tag" :value="collect($document->tags)->implode(', ')" hint="Pisahkan dengan koma." />
            </div>

            <x-form.textarea name="description" label="Deskripsi Singkat" :rows="3" :value="$document->description" />

            <div class="grid sm:grid-cols-2 gap-5">
                <x-form.select name="access_level" label="Tingkat Akses" required :selected="$document->access_level" :options="[
                    'public' => 'Publik (semua warga)',
                    'staff' => 'Staff/Petugas',
                    'kades' => 'Kepala Desa saja',
                ]" />
                <x-form.select name="status" label="Status" required :selected="$document->status" :options="[
                    'draft' => 'Draf',
                    'published' => 'Terbitkan',
                    'archived' => 'Arsipkan',
                ]" />
            </div>

            <x-form.file-upload name="file" label="Ganti File Dokumen" hint="Kosongkan bila tidak ingin mengubah file. Mengganti file menaikkan versi (saat ini v{{ $document->version }})." />

            <div class="flex gap-3 pt-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Simpan Perubahan</button>
                <a href="{{ route('staff.knowledge.show', $document) }}" class="px-5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
