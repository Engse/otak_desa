@extends('layouts.app')

@section('title', 'Pertanian & Kelompok Tani')

@section('content')
<div class="space-y-6" x-data="{ openLandModal: false, openPoktanModal: false }">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Digitalisasi Pertanian & Poktan</h1>
            <p class="text-sm text-slate-500 mt-1">Pemantauan luas tanam, status kesehatan komoditas, dan kelompok tani Desa Penambangan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('staff.pertanian.prediksi') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 text-sm font-semibold hover:bg-emerald-100 transition">
                <i data-lucide="trending-up" class="w-4 h-4"></i>
                <span>Prediksi Panen</span>
            </a>
            @if(auth()->user()?->hasPermission('agriculture.manage'))
                <button type="button" @click="openPoktanModal = true"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 transition">
                    <i data-lucide="users" class="w-4 h-4"></i>
                    <span>+ Poktan</span>
                </button>
                <button type="button" @click="openLandModal = true"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Tambah Lahan</span>
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Kartu Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Luas Lahan Aktif</span>
                <span class="p-2 rounded-lg bg-emerald-50 text-emerald-600"><i data-lucide="map" class="w-4 h-4"></i></span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-3 tabular-nums">{{ number_format($stats['total_area_hectares'], 2, ',', '.') }} <span class="text-sm font-normal text-slate-500">Ha</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1 tabular-nums">Tersebar di {{ $stats['total_lands'] }} petak lahan aktif</p>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Siap Panen</span>
                <span class="p-2 rounded-lg bg-amber-50 text-amber-600"><i data-lucide="wheat" class="w-4 h-4"></i></span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-3 tabular-nums">{{ $stats['ready_to_harvest_count'] }} <span class="text-sm font-normal text-slate-500">Lahan</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Memasuki masa panen minggu ini</p>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Perlu Perhatian / Hama</span>
                <span class="p-2 rounded-lg bg-rose-50 text-rose-600"><i data-lucide="alert-triangle" class="w-4 h-4"></i></span>
            </div>
            <p class="text-2xl font-bold text-rose-600 mt-3 tabular-nums">{{ $stats['alert_count'] }} <span class="text-sm font-normal text-slate-500">Lahan</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Butuh pendampingan penyuluh</p>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Kelompok Tani</span>
                <span class="p-2 rounded-lg bg-sky-50 text-sky-600"><i data-lucide="users" class="w-4 h-4"></i></span>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-3 tabular-nums">{{ $stats['farmer_groups_count'] }} <span class="text-sm font-normal text-slate-500">Poktan</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1 tabular-nums">Total {{ $stats['total_farmers'] }} anggota petani</p>
        </div>
    </div>

    {{-- Filter & Daftar Lahan Pertanian --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <h2 class="text-base font-semibold text-slate-800">Daftar Lahan & Komoditas Aktif</h2>
            <form method="GET" action="{{ route('staff.pertanian.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode, pemilik, komoditas..."
                       class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                <select name="status" class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-medium hover:bg-slate-700">Filter</button>
                @if(request()->hasAny(['q', 'status', 'dusun']))
                    <a href="{{ route('staff.pertanian.index') }}" class="px-3 py-2 text-sm text-slate-500 hover:text-slate-700">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-5 py-3.5">Kode & Pemilik</th>
                        <th class="px-5 py-3.5">Dusun / Poktan</th>
                        <th class="px-5 py-3.5">Komoditas & Varietas</th>
                        <th class="px-5 py-3.5">Luas</th>
                        <th class="px-5 py-3.5">Est. Panen</th>
                        <th class="px-5 py-3.5">Status Tanaman</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($lands as $land)
                        @php
                            $badgeClass = match($land->plant_status) {
                                'sehat' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'siap_panen' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'perlu_perhatian' => 'bg-orange-50 text-orange-700 border-orange-200',
                                'terserang_hama' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-slate-100 text-slate-600 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-xs font-semibold text-emerald-700">{{ $land->land_code }}</span>
                                <div class="font-semibold text-slate-800">{{ $land->owner_name }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-800">{{ $land->dusun }}</div>
                                <div class="text-xs text-slate-500">{{ $land->farmerGroup?->name ?? 'Mandiri' }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-800">{{ $land->commodity_name }}</div>
                                <div class="text-xs text-slate-500">Varietas: {{ $land->seed_variety ?: '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-700 tabular-nums">{{ number_format($land->area_hectares, 2, ',', '.') }} Ha</td>
                            <td class="px-5 py-3.5 text-slate-600 tabular-nums">{{ $land->estimated_harvest_date->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeClass }}">
                                    {{ $land->status_label }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('staff.pertanian.show', $land) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 text-xs font-semibold transition">
                                    <span>Detail & Log</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data lahan pertanian yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($lands->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $lands->links() }}</div>
        @endif
    </div>

    {{-- Grid Bawah: Kelompok Tani & Log Aktivitas Terbaru --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-base font-semibold text-slate-800 mb-4">Kelompok Tani (Poktan) Desa</h3>
            <div class="space-y-3">
                @foreach($farmerGroups as $fg)
                    <div class="p-3.5 rounded-lg border border-slate-100 bg-slate-50/60 flex items-center justify-between">
                        <div>
                            <div class="font-semibold text-slate-800">{{ $fg->name }}</div>
                            <div class="text-xs font-medium text-slate-500">Ketua: {{ $fg->leader_name }} &bull; {{ $fg->dusun }}</div>
                        </div>
                        <div class="text-right tabular-nums">
                            <span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-semibold">{{ $fg->member_count }} Anggota</span>
                            <div class="text-xs font-medium text-slate-400 mt-0.5">{{ $fg->lands_count }} lahan terdata</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-base font-semibold text-slate-800 mb-4">Log Aktivitas Lapangan Terbaru</h3>
            <div class="space-y-3">
                @forelse($stats['recent_logs'] as $log)
                    <div class="p-3.5 rounded-xl border border-slate-100 flex items-start justify-between gap-3">
                        <div>
                            <span class="text-xs font-semibold text-emerald-700">{{ $log->activity_label }}</span>
                            <span class="text-xs text-slate-400">&bull; {{ $log->land?->land_code }} ({{ $log->land?->commodity_name }})</span>
                            <p class="text-sm text-slate-700 mt-0.5">{{ $log->material_used ?: $log->notes }}</p>
                        </div>
                        <span class="text-xs text-slate-400 shrink-0">{{ $log->activity_date->format('d/m/Y') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Belum ada log aktivitas pertanian.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Modal Tambah Lahan --}}
    <div x-show="openLandModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="openLandModal = false" class="bg-white rounded-xl max-w-xl w-full p-6 shadow-xl max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-800">Tambah Data Lahan ({{ $nextLandCode }})</h3>
                <button type="button" @click="openLandModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form method="POST" action="{{ route('staff.pertanian.lahan.store') }}" class="space-y-4 mt-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Pemilik / Penggarap *</label>
                        <input type="text" name="owner_name" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kelompok Tani</label>
                        <select name="farmer_group_id" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                            <option value="">-- Lahan Mandiri --</option>
                            @foreach($farmerGroups as $fg)
                                <option value="{{ $fg->id }}">{{ $fg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Dusun *</label>
                        <select name="dusun" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                            <option value="Dusun Penambangan">Dusun Penambangan</option>
                            <option value="Dusun Kasian">Dusun Kasian</option>
                            <option value="Dusun Bogem">Dusun Bogem</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Luas Lahan (Hektar) *</label>
                        <input type="number" step="0.01" min="0.01" name="area_hectares" required placeholder="Contoh: 1.50" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Komoditas *</label>
                        <input type="text" name="commodity_name" required placeholder="Padi / Jagung / Cabai Rawit" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Varietas Bibit</label>
                        <input type="text" name="seed_variety" placeholder="Contoh: Ciherang / Inpari 32" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Tanam *</label>
                        <input type="date" name="planting_date" required value="{{ now()->toDateString() }}" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Estimasi Tanggal Panen *</label>
                        <input type="date" name="estimated_harvest_date" required value="{{ now()->addDays(95)->toDateString() }}" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status Tanaman *</label>
                        <select name="plant_status" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                            @foreach($statuses as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Sistem Irigasi *</label>
                        <input type="text" name="irrigation_type" value="Irigasi Teknis" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan Lapangan</label>
                    <textarea name="notes" rows="2" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openLandModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Simpan Lahan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Tambah Poktan --}}
    <div x-show="openPoktanModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="openPoktanModal = false" class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-800">Tambah Kelompok Tani</h3>
                <button type="button" @click="openPoktanModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form method="POST" action="{{ route('staff.pertanian.poktan.store') }}" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Kelompok Tani *</label>
                    <input type="text" name="name" required placeholder="Poktan Tani Sejahtera" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Ketua *</label>
                        <input type="text" name="leader_name" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Jumlah Anggota *</label>
                        <input type="number" name="member_count" min="1" value="25" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Dusun *</label>
                        <select name="dusun" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                            <option value="Dusun Penambangan">Dusun Penambangan</option>
                            <option value="Dusun Kasian">Dusun Kasian</option>
                            <option value="Dusun Bogem">Dusun Bogem</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">No. HP Ketua</label>
                        <input type="text" name="phone" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openPoktanModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Simpan Poktan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection