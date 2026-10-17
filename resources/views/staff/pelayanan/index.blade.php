{{--
    Daftar pengajuan surat (Modul 2) - gaya tabel terinspirasi referensi
    Document Management System (Incoming/Pending/Received).
    $letterRequests - paginator LetterRequest (with('letterType'))
    $stats - array (submitted, processing, completed, rejected)
--}}
@extends('layouts.app', ['title' => 'Pelayanan Masyarakat'])

@section('content')

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-ui.stat-card :value="$stats['submitted'] ?? 0" label="Pengajuan Baru" icon="inbox" color="#0073b7" />
        <x-ui.stat-card :value="$stats['processing'] ?? 0" label="Sedang Diproses" icon="loader" color="#f39c12" />
        <x-ui.stat-card :value="$stats['completed'] ?? 0" label="Selesai" icon="check-circle-2" color="#00a65a" />
        <x-ui.stat-card :value="$stats['rejected'] ?? 0" label="Ditolak" icon="x-circle" color="#dd4b39" />
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center gap-2">
            <a href="{{ route('staff.pelayanan.index') }}" class="text-xs font-semibold px-3 py-1.5 rounded-full {{ !request('status') ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">Semua</a>
            @foreach(['submitted' => 'Diajukan', 'verified' => 'Diverifikasi', 'processing' => 'Diproses', 'needs_revision' => 'Perlu Perbaikan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'completed' => 'Selesai'] as $key => $labelStatus)
                <a href="{{ route('staff.pelayanan.index', ['status' => $key]) }}" class="text-xs font-semibold px-3 py-1.5 rounded-full {{ request('status') === $key ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">{{ $labelStatus }}</a>
            @endforeach
            <form method="GET" class="ml-auto">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama/NIK/no. pengajuan..."
                       class="text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none w-64">
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-left px-5 py-3 font-semibold">No. Pengajuan</th>
                        <th class="text-left px-5 py-3 font-semibold">Pemohon</th>
                        <th class="text-left px-5 py-3 font-semibold">Jenis Surat</th>
                        <th class="text-left px-5 py-3 font-semibold">Tanggal</th>
                        <th class="text-left px-5 py-3 font-semibold">Status</th>
                        <th class="text-right px-5 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse($letterRequests ?? [] as $request)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-700/30">
                            <td class="px-5 py-3.5 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $request->request_number }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-gray-800 dark:text-gray-100">{{ $request->applicant_name }}</p>
                                <p class="text-xs text-gray-400">{{ $request->nik }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $request->letterType->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-gray-500 dark:text-gray-400">{{ $request->submitted_at->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5"><x-ui.status-badge :status="$request->status" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('staff.pelayanan.show', $request) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-800">
                                    <i data-lucide="search" class="w-3.5 h-3.5"></i> Verifikasi
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ui.empty-state icon="inbox" title="Belum ada pengajuan surat" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($letterRequests) && method_exists($letterRequests, 'links'))
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700">{{ $letterRequests->links() }}</div>
        @endif
    </div>

@endsection
