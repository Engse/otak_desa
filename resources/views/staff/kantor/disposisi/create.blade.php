{{--
    Form buat disposisi baru (Modul 4). Bisa dipicu langsung dari halaman
    Pengaduan/Pelayanan (query ?related_type=&related_id=) atau dibuat
    bebas dari sini.
    $staffUsers - koleksi User (role staff/kades), untuk pilihan tujuan.
--}}
@extends('layouts.app', ['title' => 'Buat Disposisi'])

@section('content')
<div class="max-w-xl">
    <a href="{{ route('staff.kantor.disposisi.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 flex items-center gap-1 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Disposisi Tugas
    </a>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('staff.kantor.disposisi.store') }}" method="POST" class="space-y-5">
            @csrf
            <input type="hidden" name="related_type" value="{{ request('related_type') }}">
            <input type="hidden" name="related_id" value="{{ request('related_id') }}">

            @if(request('related_type'))
                <div class="bg-blue-50 dark:bg-blue-900/20 text-blue-700 dark:text-blue-300 text-sm rounded-lg px-4 py-3 flex items-center gap-2">
                    <i data-lucide="link-2" class="w-4 h-4"></i> Disposisi ini akan terhubung ke {{ str(request('related_type'))->title() }} #{{ request('related_id') }}
                </div>
            @endif

            <x-form.select name="to_user_id" label="Tugaskan Kepada" required
                :options="collect($staffUsers ?? [])->pluck('name', 'id')->all()" />

            <x-form.input name="subject" label="Perihal" required />
            <x-form.textarea name="instruction" label="Instruksi" :rows="4" />
            <x-form.input name="due_date" type="date" label="Tenggat Waktu" />

            <div class="flex gap-3 pt-2">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Kirim Disposisi</button>
                <a href="{{ route('staff.kantor.disposisi.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
