@extends('layouts.app', ['title' => 'Rekam Medis Dasar'])

@section('content')
    @php
        $u = auth()->user();
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
    @endphp

    <div x-data="{
        createOpen: false,
        editOpen: false,
        detailOpen: false,
        editAction: '',
        detailData: {
            patient: '',
            demoId: '',
            date: '',
            complaint: '',
            vitals: '',
            diagnosis: '',
            treatment: '',
            prescription: '',
            examiner: '',
            notes: ''
        },
        editForm: {
            resident_id: '',
            visit_date: '',
            chief_complaint: '',
            vital_signs: '',
            diagnosis: '',
            treatment: '',
            prescription: '',
            examiner_name: '',
            notes: ''
        },
        openDetail(ds) {
            this.detailData = {
                patient: ds.patient || 'Warga Terhapus',
                demoId: ds.demoId || '—',
                date: ds.dateFormatted || '',
                complaint: ds.complaint || '—',
                vitals: ds.vitals || 'Tidak dicatat',
                diagnosis: ds.diagnosis || '—',
                treatment: ds.treatment || 'Tidak ada tindakan khusus',
                prescription: ds.prescription || 'Tidak ada resep obat',
                examiner: ds.examiner || 'Petugas Kesehatan Desa',
                notes: ds.notes || ''
            };
            this.detailOpen = true;
        },
        openEdit(ds) {
            this.editAction = ds.action;
            this.editForm = {
                resident_id: ds.residentId || '',
                visit_date: ds.date || '',
                chief_complaint: ds.complaint || '',
                vital_signs: ds.vitals || '',
                diagnosis: ds.diagnosis || '',
                treatment: ds.treatment || '',
                prescription: ds.prescription || '',
                examiner_name: ds.examiner || '',
                notes: ds.notes || ''
            };
            this.editOpen = true;
        }
    }">

        <x-ui.page-header
            title="Rekam Medis Dasar"
            description="Pencatatan riwayat kunjungan berobat warga, keluhan utama, tanda vital, diagnosis, tindakan, dan resep obat di Polindes/Poskesdes."
            :breadcrumbs="[['Kesehatan Desa'], ['Rekam Medis Dasar']]">
            <x-slot:actions>
                @if($u?->hasPermission('resident.create'))
                    <button type="button" @click="createOpen = true" class="btn-s btn-s-primary">
                        <i data-lucide="file-plus-2" class="w-4 h-4" aria-hidden="true"></i> Catat Rekam Medis
                    </button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Navigasi Sub-Modul Kesehatan Desa --}}
        <div class="flex flex-wrap gap-2 mb-5">
            <a href="{{ route('staff.kesehatan.posyandu.index') }}" class="btn-s btn-s-outline">
                <i data-lucide="heart-pulse" class="w-4 h-4"></i> Pelayanan Posyandu
            </a>
            <a href="{{ route('staff.kesehatan.tumbuh-kembang.index') }}" class="btn-s btn-s-outline">
                <i data-lucide="baby" class="w-4 h-4"></i> Tumbuh Kembang Anak
            </a>
            <a href="{{ route('staff.kesehatan.lansia.index') }}" class="btn-s btn-s-outline">
                <i data-lucide="activity" class="w-4 h-4"></i> Kesehatan Lansia
            </a>
            <a href="{{ route('staff.kesehatan.rekam-medis.index') }}" class="btn-s btn-s-primary">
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

        {{-- Kartu Ringkasan Kunjungan --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Rekam Medis</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Seluruh kunjungan tercatat</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Kunjungan Bulan Ini</p>
                <p class="text-2xl font-extrabold text-sky-600 dark:text-sky-400 mt-1 tabular-nums">{{ number_format($stats['this_month'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Pemeriksaan bulan berjalan</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Warga Terlayani</p>
                <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ number_format($stats['unique_patients'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Pasien unik terdaftar</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Hari Ini</p>
                <p class="text-2xl font-extrabold text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums">{{ number_format($stats['today'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Kunjungan tanggal {{ now()->format('d/m/Y') }}</p>
            </div>
        </div>

        {{-- Filter Pencarian --}}
        <form method="GET" action="{{ route('staff.kesehatan.rekam-medis.index') }}" class="panel p-4 mb-5">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label for="f-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari pasien, diagnosis, keluhan, atau pemeriksa</label>
                    <input id="f-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="mis. ISPA, demam, Bidan Siti, atau DEMO-PEND-0008" class="{{ $field }}">
                </div>
                <div>
                    <label for="f-from" class="block text-xs font-semibold text-slate-500 mb-1">Dari Tanggal</label>
                    <input id="f-from" type="date" name="visit_from" value="{{ $filters['visit_from'] }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="f-to" class="block text-xs font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                    <input id="f-to" type="date" name="visit_to" value="{{ $filters['visit_to'] }}" class="{{ $field }}">
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-4">
                <button type="submit" class="btn-s btn-s-primary">
                    <i data-lucide="search" class="w-4 h-4"></i> Terapkan
                </button>
                <a href="{{ route('staff.kesehatan.rekam-medis.index') }}" class="btn-s btn-s-outline">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset
                </a>
                <p class="text-sm text-slate-500 ml-auto">
                    {{ number_format($records->total(), 0, ',', '.') }} rekam medis ditemukan
                </p>
            </div>
        </form>

        {{-- Tabel Daftar Rekam Medis --}}
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 w-12">No</th>
                            <th scope="col" class="px-4 py-3">Pasien</th>
                            <th scope="col" class="px-4 py-3">Tanggal Kunjungan</th>
                            <th scope="col" class="px-4 py-3">Keluhan & Tanda Vital</th>
                            <th scope="col" class="px-4 py-3">Diagnosis</th>
                            <th scope="col" class="px-4 py-3">Tindakan & Resep</th>
                            <th scope="col" class="px-4 py-3">Pemeriksa</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse($records as $record)
                            @php
                                $visitDate = \Illuminate\Support\Carbon::parse($record->visit_date);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                                <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $records->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $record->resident?->name ?? 'Warga Terhapus' }}</p>
                                    <p class="font-mono text-xs text-slate-500">
                                        {{ $record->resident?->demo_id ?? '—' }}
                                        @if($record->resident?->age !== null) · {{ $record->resident->age }} th @endif
                                        @if($record->resident?->dusun) · {{ $record->resident->dusun }} @endif
                                    </p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-medium text-slate-700 dark:text-slate-200">
                                    {{ $visitDate->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3 max-w-xs">
                                    <p class="text-slate-700 dark:text-slate-200 line-clamp-2">{{ $record->chief_complaint }}</p>
                                    @if($record->vital_signs)
                                        <p class="text-xs font-medium text-slate-400 line-clamp-1 mt-0.5" title="{{ $record->vital_signs }}">{{ $record->vital_signs }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">
                                        {{ $record->diagnosis }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 max-w-xs text-xs space-y-0.5">
                                    @if($record->treatment)
                                        <p class="text-slate-700 dark:text-slate-200 line-clamp-1" title="{{ $record->treatment }}">
                                            <span class="font-semibold text-slate-500">Tindakan:</span> {{ $record->treatment }}
                                        </p>
                                    @endif
                                    @if($record->prescription)
                                        <p class="text-slate-600 dark:text-slate-300 line-clamp-1" title="{{ $record->prescription }}">
                                            <span class="font-semibold text-slate-500">Resep:</span> {{ $record->prescription }}
                                        </p>
                                    @endif
                                    @if(!$record->treatment && !$record->prescription)
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">
                                    {{ $record->examiner_name ?: '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button"
                                            data-patient="{{ $record->resident?->name ?? 'Warga Terhapus' }}"
                                            data-demo-id="{{ $record->resident?->demo_id ?? '—' }}"
                                            data-date-formatted="{{ $visitDate->translatedFormat('d F Y') }}"
                                            data-complaint="{{ $record->chief_complaint }}"
                                            data-vitals="{{ $record->vital_signs }}"
                                            data-diagnosis="{{ $record->diagnosis }}"
                                            data-treatment="{{ $record->treatment }}"
                                            data-prescription="{{ $record->prescription }}"
                                            data-examiner="{{ $record->examiner_name }}"
                                            data-notes="{{ $record->notes }}"
                                            @click="openDetail($el.dataset)"
                                            class="btn-s btn-s-outline"
                                            title="Lihat Detail Rekam Medis">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </button>

                                        @if($u?->hasPermission('resident.edit'))
                                            <button type="button"
                                                data-action="{{ route('staff.kesehatan.rekam-medis.update', $record) }}"
                                                data-resident-id="{{ $record->resident_id }}"
                                                data-date="{{ $visitDate->format('Y-m-d') }}"
                                                data-complaint="{{ $record->chief_complaint }}"
                                                data-vitals="{{ $record->vital_signs }}"
                                                data-diagnosis="{{ $record->diagnosis }}"
                                                data-treatment="{{ $record->treatment }}"
                                                data-prescription="{{ $record->prescription }}"
                                                data-examiner="{{ $record->examiner_name }}"
                                                data-notes="{{ $record->notes }}"
                                                @click="openEdit($el.dataset)"
                                                class="btn-s btn-s-outline"
                                                title="Edit Rekam Medis">
                                                <i data-lucide="pencil" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        @if($u?->hasPermission('resident.delete'))
                                            <form method="POST" action="{{ route('staff.kesehatan.rekam-medis.destroy', $record) }}" onsubmit="return confirm('Hapus catatan rekam medis ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-s btn-s-outline text-rose-600 hover:bg-rose-50 dark:text-rose-400" title="Hapus Rekam Medis">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <x-ui.empty-state icon="stethoscope" title="Belum ada rekam medis tercatat" description="Catat kunjungan berobat warga, keluhan, diagnosis, dan resep obat untuk mendigitalkan layanan kesehatan desa.">
                                        @if($u?->hasPermission('resident.create'))
                                            <x-slot:action>
                                                <button type="button" @click="createOpen = true" class="btn-s btn-s-primary">+ Catat Rekam Medis</button>
                                            </x-slot:action>
                                        @endif
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($records->hasPages())
                <div class="px-4 py-4 border-t border-slate-100 dark:border-white/10">{{ $records->links() }}</div>
            @endif
        </div>

        {{-- Modal Detail Rekam Medis --}}
        <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div @click.outside="detailOpen = false" class="panel w-full max-w-xl p-6 shadow-2xl my-8">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-white" x-text="detailData.patient"></h3>
                        <p class="text-xs text-slate-500">
                            <span class="font-mono" x-text="detailData.demoId"></span> · Kunjungan <span x-text="detailData.date"></span>
                        </p>
                    </div>
                    <button type="button" @click="detailOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <div class="space-y-3 text-sm">
                    <div class="rounded-xl bg-slate-50 dark:bg-white/5 p-3">
                        <p class="text-xs font-semibold text-slate-400 uppercase">Diagnosis</p>
                        <p class="font-bold text-sky-700 dark:text-sky-300 mt-0.5" x-text="detailData.diagnosis"></p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase">Keluhan Utama</p>
                        <p class="text-slate-700 dark:text-slate-200 mt-0.5" x-text="detailData.complaint"></p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase">Tanda-Tanda Vital</p>
                        <p class="text-slate-700 dark:text-slate-200 mt-0.5" x-text="detailData.vitals"></p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase">Tindakan Medis</p>
                        <p class="text-slate-700 dark:text-slate-200 mt-0.5" x-text="detailData.treatment"></p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-400 uppercase">Resep / Terapi Obat</p>
                        <p class="text-slate-700 dark:text-slate-200 mt-0.5" x-text="detailData.prescription"></p>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100 dark:border-white/10">
                        <div>
                            <p class="text-xs font-semibold text-slate-400 uppercase">Tenaga Pemeriksa</p>
                            <p class="text-slate-700 dark:text-slate-200 mt-0.5" x-text="detailData.examiner"></p>
                        </div>
                        <div x-show="detailData.notes">
                            <p class="text-xs font-semibold text-slate-400 uppercase">Catatan Tambahan</p>
                            <p class="text-slate-700 dark:text-slate-200 mt-0.5" x-text="detailData.notes"></p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-4 mt-4 border-t border-slate-100 dark:border-white/10">
                    <button type="button" @click="detailOpen = false" class="btn-s btn-s-primary">Tutup</button>
                </div>
            </div>
        </div>

        {{-- Modal Catat Rekam Medis --}}
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div @click.outside="createOpen = false" class="panel w-full max-w-2xl p-6 shadow-2xl my-8">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Catat Rekam Medis Dasar Warga</h3>
                    <button type="button" @click="createOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('staff.kesehatan.rekam-medis.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Pasien (Penduduk) <span class="text-rose-500">*</span></label>
                            <select name="resident_id" required class="{{ $field }}">
                                <option value="">-- Pilih Warga --</option>
                                @foreach($residents as $res)
                                    <option value="{{ $res->id }}">{{ $res->name }} ({{ $res->demo_id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Kunjungan <span class="text-rose-500">*</span></label>
                            <input type="date" name="visit_date" required value="{{ now()->toDateString() }}" class="{{ $field }}">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Keluhan Utama <span class="text-rose-500">*</span></label>
                        <textarea name="chief_complaint" rows="2" required placeholder="mis. Demam sejak 2 hari lalu disertai batuk dan pilek..." class="{{ $field }}"></textarea>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanda-Tanda Vital</label>
                            <input type="text" name="vital_signs" placeholder="mis. TD: 120/80 mmHg, Suhu: 37.8°C, Nadi: 84x/mnt" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Diagnosis <span class="text-rose-500">*</span></label>
                            <input type="text" name="diagnosis" required placeholder="mis. ISPA / Gastritis Akut / Hipertensi" class="{{ $field }}">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tindakan Medis</label>
                            <textarea name="treatment" rows="2" placeholder="mis. Pembersihan luka, kompres hangat, edukasi istirahat..." class="{{ $field }}"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Resep / Obat Diberikan</label>
                            <textarea name="prescription" rows="2" placeholder="mis. Paracetamol 500mg (3x1), Vitamin C (1x1)..." class="{{ $field }}"></textarea>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Tenaga Pemeriksa</label>
                            <input type="text" name="examiner_name" placeholder="mis. Bidan Siti Aminah, A.Md.Keb" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan Tambahan / Rujukan</label>
                            <input type="text" name="notes" placeholder="mis. Kontrol ulang 3 hari bila keluhan berlanjut" class="{{ $field }}">
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="btn-s btn-s-outline">Batal</button>
                        <button type="submit" class="btn-s btn-s-primary">Simpan Rekam Medis</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Rekam Medis --}}
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div @click.outside="editOpen = false" class="panel w-full max-w-2xl p-6 shadow-2xl my-8">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Edit Rekam Medis Dasar</h3>
                    <button type="button" @click="editOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Pasien (Penduduk) <span class="text-rose-500">*</span></label>
                            <select name="resident_id" required x-model="editForm.resident_id" class="{{ $field }}">
                                @foreach($residents as $res)
                                    <option value="{{ $res->id }}">{{ $res->name }} ({{ $res->demo_id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Kunjungan <span class="text-rose-500">*</span></label>
                            <input type="date" name="visit_date" required x-model="editForm.visit_date" class="{{ $field }}">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Keluhan Utama <span class="text-rose-500">*</span></label>
                        <textarea name="chief_complaint" rows="2" required x-model="editForm.chief_complaint" class="{{ $field }}"></textarea>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanda-Tanda Vital</label>
                            <input type="text" name="vital_signs" x-model="editForm.vital_signs" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Diagnosis <span class="text-rose-500">*</span></label>
                            <input type="text" name="diagnosis" required x-model="editForm.diagnosis" class="{{ $field }}">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tindakan Medis</label>
                            <textarea name="treatment" rows="2" x-model="editForm.treatment" class="{{ $field }}"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Resep / Obat Diberikan</label>
                            <textarea name="prescription" rows="2" x-model="editForm.prescription" class="{{ $field }}"></textarea>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Tenaga Pemeriksa</label>
                            <input type="text" name="examiner_name" x-model="editForm.examiner_name" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan Tambahan / Rujukan</label>
                            <input type="text" name="notes" x-model="editForm.notes" class="{{ $field }}">
                        </div>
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