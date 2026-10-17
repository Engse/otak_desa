{{-- Riwayat perubahan data kependudukan (audit log modul penduduk; tanpa IP/user-agent). $logs (paginator), $actions --}}
@extends('layouts.app', ['title' => 'Riwayat Perubahan Data'])

@section('content')
    @php
        $current = is_string(request('action')) ? request('action') : '';
        $labels = ['create' => 'Tambah', 'update' => 'Ubah', 'archive' => 'Arsipkan', 'restore' => 'Pulihkan', 'verify' => 'Verifikasi',
                   'import' => 'Import', 'import_upload' => 'Unggah import', 'export' => 'Ekspor', 'view_sensitive' => 'Lihat NIK utuh'];
    @endphp

    <x-ui.page-header title="Riwayat Perubahan Data" description="Jejak audit seluruh perubahan, ekspor, dan akses sensitif pada data kependudukan."
        :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Riwayat Perubahan']]" />

    @include('staff.database._nav')

    <form method="GET" action="{{ route('staff.database.riwayat') }}" class="panel p-4 mb-5 flex flex-wrap items-end gap-3" aria-label="Filter riwayat">
        <div>
            <label for="r-action" class="block text-xs font-semibold text-slate-500 mb-1">Jenis aktivitas</label>
            <select id="r-action" name="action" class="rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach($actions as $action)<option value="{{ $action }}" @selected($current === $action)>{{ $labels[$action] ?? $action }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn-s btn-s-primary">Terapkan</button>
        <a href="{{ route('staff.database.riwayat') }}" class="btn-s btn-s-outline">Reset</a>
    </form>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Riwayat perubahan data kependudukan</caption>
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500"><tr><th scope="col" class="px-4 py-3">Waktu</th><th scope="col" class="px-4 py-3">Aktivitas</th><th scope="col" class="px-4 py-3">Keterangan</th><th scope="col" class="px-4 py-3">Petugas</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-2.5 whitespace-nowrap text-slate-500">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-2.5"><span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-white/10">{{ $labels[$log->action] ?? $log->action }}</span></td>
                            <td class="px-4 py-2.5">{{ $log->description }}</td>
                            <td class="px-4 py-2.5">{{ $log->user_name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-ui.empty-state icon="history" title="Belum ada riwayat" description="Perubahan yang dilakukan melalui aplikasi akan tercatat di sini." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-4 py-4 border-t border-slate-100 dark:border-white/10">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
