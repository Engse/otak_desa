{{--
    Daftar pengaduan masyarakat (Modul 4).
    $complaints - paginator Complaint. $stats - array (open, in_progress, resolved).
--}}
@extends('layouts.app', ['title' => 'Pengaduan Masyarakat'])

@section('content')

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-ui.stat-card :value="$stats['open'] ?? 0" label="Terbuka" icon="inbox" color="#0073b7" />
        <x-ui.stat-card :value="$stats['in_progress'] ?? 0" label="Diproses" icon="loader" color="#f39c12" />
        <x-ui.stat-card :value="$stats['resolved'] ?? 0" label="Terselesaikan" icon="check-circle-2" color="#00a65a" />
        <x-ui.stat-card :value="$stats['high_priority'] ?? 0" label="Prioritas Tinggi" icon="flame" color="#dd4b39" />
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-wrap gap-2">
            <a href="{{ route('staff.kantor.pengaduan.index') }}" class="text-xs font-semibold px-3 py-1.5 rounded-full {{ !request('status') ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">Semua</a>
            @foreach(['open' => 'Terbuka', 'in_progress' => 'Diproses', 'resolved' => 'Terselesaikan', 'closed' => 'Ditutup'] as $key => $labelStatus)
                <a href="{{ route('staff.kantor.pengaduan.index', ['status' => $key]) }}" class="text-xs font-semibold px-3 py-1.5 rounded-full {{ request('status') === $key ? 'bg-blue-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">{{ $labelStatus }}</a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-left px-5 py-3 font-semibold">No. Pengaduan</th>
                        <th class="text-left px-5 py-3 font-semibold">Pelapor</th>
                        <th class="text-left px-5 py-3 font-semibold">Judul</th>
                        <th class="text-left px-5 py-3 font-semibold">Prioritas</th>
                        <th class="text-left px-5 py-3 font-semibold">Status</th>
                        <th class="text-right px-5 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse($complaints ?? [] as $complaint)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-700/30">
                            <td class="px-5 py-3.5 font-mono text-xs text-gray-500 dark:text-gray-400">{{ $complaint->complaint_number }}</td>
                            <td class="px-5 py-3.5 text-gray-700 dark:text-gray-200">{{ $complaint->reporter_name }}</td>
                            <td class="px-5 py-3.5 font-medium text-gray-800 dark:text-gray-100">{{ \Illuminate\Support\Str::limit($complaint->subject, 40) }}</td>
                            <td class="px-5 py-3.5">
                                <span class="text-xs font-semibold capitalize {{ $complaint->priority === 'high' ? 'text-red-600' : ($complaint->priority === 'medium' ? 'text-amber-600' : 'text-gray-500') }}">
                                    {{ $complaint->priority }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5"><x-ui.status-badge :status="$complaint->status" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('staff.kantor.pengaduan.show', $complaint) }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">Tindak Lanjuti</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ui.empty-state icon="megaphone" title="Belum ada pengaduan masuk" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($complaints) && method_exists($complaints, 'links'))
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700">{{ $complaints->links() }}</div>
        @endif
    </div>

@endsection
