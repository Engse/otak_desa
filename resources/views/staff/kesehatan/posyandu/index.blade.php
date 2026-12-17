@extends('layouts.app', ['title' => 'Pelayanan Posyandu'])

@section('content')
    @php
        $u = auth()->user();
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $badgeColors = [
            'balita' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300',
            'ibu_hamil' => 'bg-pink-100 text-pink-700 dark:bg-pink-500/20 dark:text-pink-300',
            'lansia' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
            'umum' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
        ];
    @endphp

    <div x-data="{
        createOpen: false,
        editOpen: false,
        editAction: '',
        editForm: {
            title: '',
            service_date: '',
            location: '',
            service_type: 'balita',
            notes: ''
        },
        openEdit(ds) {
            this.editAction = ds.action;
            this.editForm = {
                title: ds.title || '',
                service_date: ds.date || '',
                location: ds.location || '',
                service_type: ds.type || 'balita',
                notes: ds.notes || ''
            };
            this.editOpen = true;
        }
    }">

        <x-ui.page-header
            title="Pelayanan Posyandu"
            description="Kelola jadwal kegiatan Posyandu balita, kelas ibu hamil, dan Posyandu lansia Desa Penambangan."
            :breadcrumbs="[['Kesehatan Desa'], ['Pelayanan Posyandu']]">
            <x-slot:actions>
                @if($u?->hasPermission('resident.create'))
                    <button type="button" @click="createOpen = true" class="btn-s btn-s-primary">
                        <i data-lucide="calendar-plus" class="w-4 h-4" aria-hidden="true"></i> Tambah Jadwal Posyandu
                    </button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Navigasi Sub-Modul Kesehatan Desa --}}
        <div class="flex flex-wrap gap-2 mb-5">
            <a href="{{ route('staff.kesehatan.posyandu.index') }}" class="btn-s btn-s-primary">
                <i data-lucide="heart-pulse" class="w-4 h-4"></i> Pelayanan Posyandu
            </a>
            <a href="{{ route('staff.kesehatan.tumbuh-kembang.index') }}" class="btn-s btn-s-outline">
                <i data-lucide="baby" class="w-4 h-4"></i> Tumbuh Kembang Anak
            </a>
            <a href="{{ route('staff.kesehatan.lansia.index') }}" class="btn-s btn-s-outline">
                <i data-lucide="activity" class="w-4 h-4"></i> Kesehatan Lansia
            </a>
            <a href="{{ route('staff.kesehatan.rekam-medis.index') }}" class="btn-s btn-s-outline">
                <i data-lucide="stethoscope" class="w-4 h-4"></i> Rekam Medis Dasar
            </a>
        </div>

        {{-- Notifikasi Sukses / Validasi --}}
        @if(session('success'))
            <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200 flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 flex-shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
                <p class="font-semibold mb-1">Periksa kembali isian formulir:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Kartu Ringkasan Statistik --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Kegiatan</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Seluruh jadwal tercatat</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Jadwal Mendatang</p>
                <p class="text-2xl font-extrabold text-sky-600 dark:text-sky-400 mt-1 tabular-nums">{{ number_format($stats['upcoming'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Belum terlaksana</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Bulan Ini</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ number_format($stats['this_month'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Kegiatan bulan berjalan</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Posyandu Balita</p>
                <p class="text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums">{{ number_format($stats['balita_count'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Fokus imunisasi & gizi</p>
            </div>
        </div>

        {{-- Filter Pencarian --}}
        <form method="GET" action="{{ route('staff.kesehatan.posyandu.index') }}" class="panel p-4 mb-5">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label for="f-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari nama kegiatan atau lokasi</label>
                    <input id="f-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="mis. Melati atau Dusun Krajan" class="{{ $field }}">
                </div>
                <div>
                    <label for="f-type" class="block text-xs font-semibold text-slate-500 mb-1">Jenis Layanan</label>
                    <select id="f-type" name="service_type" class="{{ $field }}">
                        <option value="">Semua jenis layanan</option>
                        @foreach($serviceTypes as $code => $label)
                            <option value="{{ $code }}" @selected($filters['service_type'] === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-period" class="block text-xs font-semibold text-slate-500 mb-1">Waktu Pelaksanaan</label>
                    <select id="f-period" name="period" class="{{ $field }}">
                        <option value="">Semua waktu</option>
                        <option value="upcoming" @selected($filters['period'] === 'upcoming')>Jadwal mendatang</option>
                        <option value="past" @selected($filters['period'] === 'past')>Sudah terlaksana</option>
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-4">
                <button type="submit" class="btn-s btn-s-primary">
                    <i data-lucide="search" class="w-4 h-4"></i> Terapkan
                </button>
                <a href="{{ route('staff.kesehatan.posyandu.index') }}" class="btn-s btn-s-outline">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset
                </a>
                <p class="text-sm text-slate-500 ml-auto">
                    {{ number_format($services->total(), 0, ',', '.') }} kegiatan ditemukan
                </p>
            </div>
        </form>

        {{-- Tabel Daftar Pelayanan Posyandu --}}
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 w-12">No</th>
                            <th scope="col" class="px-4 py-3">Nama Kegiatan</th>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Lokasi</th>
                            <th scope="col" class="px-4 py-3">Jenis Layanan</th>
                            <th scope="col" class="px-4 py-3">Peserta Tercatat</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse($services as $service)
                            @php
                                $dateObj = \Illuminate\Support\Carbon::parse($service->service_date);
                                $isUpcoming = $dateObj->isToday() || $dateObj->isFuture();
                                $totalParticipants = $service->child_growth_records_count + $service->elderly_health_records_count;
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                                <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $services->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $service->title }}</p>
                                    @if($service->notes)
                                        <p class="text-xs text-slate-500 line-clamp-1 mt-0.5">{{ $service->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ $dateObj->translatedFormat('d M Y') }}</span>
                                    @if($isUpcoming)
                                        <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">Akan Datang</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $service->location }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badgeColors[$service->service_type] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $serviceTypes[$service->service_type] ?? $service->service_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 tabular-nums text-slate-600 dark:text-slate-300">
                                    {{ $totalParticipants }} pemeriksaan
                                    @if($service->child_growth_records_count > 0 || $service->elderly_health_records_count > 0)
                                        <span class="block text-xs font-medium text-slate-400">
                                            ({{ $service->child_growth_records_count }} balita, {{ $service->elderly_health_records_count }} lansia)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($u?->hasPermission('resident.edit'))
                                            <button type="button"
                                                data-action="{{ route('staff.kesehatan.posyandu.update', $service) }}"
                                                data-title="{{ $service->title }}"
                                                data-date="{{ $dateObj->format('Y-m-d') }}"
                                                data-location="{{ $service->location }}"
                                                data-type="{{ $service->service_type }}"
                                                data-notes="{{ $service->notes }}"
                                                @click="openEdit($el.dataset)"
                                                class="btn-s btn-s-outline"
                                                title="Edit Kegiatan">
                                                <i data-lucide="pencil" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        @if($u?->hasPermission('resident.delete'))
                                            <form method="POST" action="{{ route('staff.kesehatan.posyandu.destroy', $service) }}" onsubmit="return confirm('Hapus jadwal kegiatan Posyandu ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-s btn-s-outline text-rose-600 hover:bg-rose-50 dark:text-rose-400" title="Hapus Kegiatan">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-ui.empty-state icon="heart-pulse" title="Belum ada jadwal Posyandu" description="Tambahkan jadwal kegiatan Posyandu baru atau ubah kata kunci pencarian.">
                                        @if($u?->hasPermission('resident.create'))
                                            <x-slot:action>
                                                <button type="button" @click="createOpen = true" class="btn-s btn-s-primary">+ Tambah Jadwal Posyandu</button>
                                            </x-slot:action>
                                        @endif
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($services->hasPages())
                <div class="px-4 py-4 border-t border-slate-100 dark:border-white/10">{{ $services->links() }}</div>
            @endif
        </div>

        {{-- Modal Tambah Jadwal Posyandu --}}
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.outside="createOpen = false" class="panel w-full max-w-lg p-6 shadow-2xl">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Tambah Jadwal Pelayanan Posyandu</h3>
                    <button type="button" @click="createOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('staff.kesehatan.posyandu.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Kegiatan <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required placeholder="mis. Posyandu Balita Melati II" class="{{ $field }}">
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Pelaksanaan <span class="text-rose-500">*</span></label>
                            <input type="date" name="service_date" required value="{{ now()->toDateString() }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Jenis Layanan <span class="text-rose-500">*</span></label>
                            <select name="service_type" required class="{{ $field }}">
                                @foreach($serviceTypes as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Lokasi Kegiatan <span class="text-rose-500">*</span></label>
                        <input type="text" name="location" required placeholder="mis. Balai Dusun Krajan RT 02 / RW 01" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Keterangan / Agenda</label>
                        <textarea name="notes" rows="3" placeholder="Catatan jenis pemeriksaan, imunisasi, atau penyuluhan..." class="{{ $field }}"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="btn-s btn-s-outline">Batal</button>
                        <button type="submit" class="btn-s btn-s-primary">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Jadwal Posyandu --}}
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.outside="editOpen = false" class="panel w-full max-w-lg p-6 shadow-2xl">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Edit Jadwal Pelayanan Posyandu</h3>
                    <button type="button" @click="editOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Kegiatan <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" required x-model="editForm.title" class="{{ $field }}">
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Pelaksanaan <span class="text-rose-500">*</span></label>
                            <input type="date" name="service_date" required x-model="editForm.service_date" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Jenis Layanan <span class="text-rose-500">*</span></label>
                            <select name="service_type" required x-model="editForm.service_type" class="{{ $field }}">
                                @foreach($serviceTypes as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Lokasi Kegiatan <span class="text-rose-500">*</span></label>
                        <input type="text" name="location" required x-model="editForm.location" class="{{ $field }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Keterangan / Agenda</label>
                        <textarea name="notes" rows="3" x-model="editForm.notes" class="{{ $field }}"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="btn-s btn-s-outline">Batal</button>
                        <button type="submit" class="btn-s btn-s-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection