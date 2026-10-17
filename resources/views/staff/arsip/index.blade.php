{{--
    Daftar arsip warga (Modul 3), dikelompokkan per NIK. Akses halaman
    ini sendiri idealnya dibatasi middleware permission (lihat StaffRole/
    Permission) supaya hanya petugas berwenang yang bisa melihat arsip.
    $residents - koleksi hasil groupBy nik dari ResidentArchive, tiap item
                 berisi nik, resident_name, dan documents_count.
    $letterTypes - koleksi LetterType, untuk filter jenis layanan.
--}}
@extends('layouts.app', ['title' => 'Arsip Masyarakat'])

@section('content')

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama/NIK warga..."
                           class="pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 outline-none w-64">
                </div>
                <select name="letter_type" onchange="this.form.submit()" class="text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Semua Jenis Layanan</option>
                    @foreach($letterTypes ?? [] as $type)
                        <option value="{{ $type->id }}" @selected(request('letter_type') == $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
            </form>
            <span class="text-xs text-gray-400 flex items-center gap-1.5">
                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> NIK disamarkan · akses arsip tercatat otomatis untuk audit privasi
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-left px-5 py-3 font-semibold">Nama Warga</th>
                        <th class="text-left px-5 py-3 font-semibold">NIK</th>
                        <th class="text-left px-5 py-3 font-semibold">Jumlah Dokumen</th>
                        <th class="text-left px-5 py-3 font-semibold">Arsip Terakhir</th>
                        <th class="text-right px-5 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse($residents ?? [] as $resident)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-700/30">
                            <td class="px-5 py-3.5 font-medium text-gray-800 dark:text-gray-100">{{ $resident->resident_name }}</td>
                            <td class="px-5 py-3.5 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ \App\Support\ResidentOptions::mask($resident->nik) }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1 text-xs font-semibold bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 px-2.5 py-1 rounded-full">
                                    <i data-lucide="folder" class="w-3 h-3"></i> {{ $resident->documents_count }} dokumen
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-gray-500 dark:text-gray-400">{{ optional($resident->last_archived_at)->diffForHumans() }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('staff.arsip.show', $resident->nik) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-800">
                                    <i data-lucide="folder-open" class="w-3.5 h-3.5"></i> Buka Arsip
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-ui.empty-state icon="folder-open" title="Belum ada arsip warga" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($residents) && method_exists($residents, 'links'))
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700">{{ $residents->links() }}</div>
        @endif
    </div>

@endsection
