@extends('layouts.app', ['title' => 'Kesehatan Lansia'])

@section('content')
    @php
        $u = auth()->user();
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
    @endphp

    <div x-data="{
        createOpen: false,
        editOpen: false,
        editAction: '',
        editForm: {
            resident_id: '',
            posyandu_service_id: '',
            checkup_date: '',
            blood_pressure: '',
            weight_kg: '',
            blood_sugar: '',
            cholesterol: '',
            uric_acid: '',
            complaints: '',
            notes: ''
        },
        openEdit(ds) {
            this.editAction = ds.action;
            this.editForm = {
                resident_id: ds.residentId || '',
                posyandu_service_id: ds.posyanduId || '',
                checkup_date: ds.date || '',
                blood_pressure: ds.bp || '',
                weight_kg: ds.weight || '',
                blood_sugar: ds.sugar || '',
                cholesterol: ds.cholesterol || '',
                uric_acid: ds.uricAcid || '',
                complaints: ds.complaints || '',
                notes: ds.notes || ''
            };
            this.editOpen = true;
        }
    }">

        <x-ui.page-header
            title="Kesehatan Lansia"
            description="Pemantauan tekanan darah, gula darah, kolesterol, asam urat, serta keluhan kesehatan warga lanjut usia."
            :breadcrumbs="[['Kesehatan Desa'], ['Kesehatan Lansia']]">
            <x-slot:actions>
                @if($u?->hasPermission('resident.create'))
                    <button type="button" @click="createOpen = true" class="btn-s btn-s-primary">
                        <i data-lucide="plus-circle" class="w-4 h-4" aria-hidden="true"></i> Catat Pemeriksaan Lansia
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
            <a href="{{ route('staff.kesehatan.lansia.index') }}" class="btn-s btn-s-primary">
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

        {{-- Kartu Ringkasan Indikator Risiko Lansia --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Pemeriksaan</p>
                <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Riwayat skrining lansia</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Hipertensi (≥ 140/90)</p>
                <p class="text-2xl font-extrabold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ number_format($stats['high_bp'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Tekanan darah tinggi</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Gula Darah ≥ 140</p>
                <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ number_format($stats['high_sugar'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Perlu pantauan glukosa</p>
            </div>
            <div class="panel p-4">
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Kolesterol ≥ 200</p>
                <p class="text-2xl font-extrabold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ number_format($stats['high_cholesterol'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">Edukasi pola makan</p>
            </div>
        </div>

        {{-- Filter Pencarian --}}
        <form method="GET" action="{{ route('staff.kesehatan.lansia.index') }}" class="panel p-4 mb-5">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label for="f-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari nama lansia, ID penduduk, atau keluhan</label>
                    <input id="f-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="mis. Sutrisno, pusing, atau DEMO-PEND-0005" class="{{ $field }}">
                </div>
                <div>
                    <label for="f-risk" class="block text-xs font-semibold text-slate-500 mb-1">Filter Indikator Risiko</label>
                    <select id="f-risk" name="risk" class="{{ $field }}">
                        <option value="">Semua hasil pemeriksaan</option>
                        <option value="high_sugar" @selected($filters['risk'] === 'high_sugar')>Gula Darah Tinggi (≥ 140 mg/dL)</option>
                        <option value="high_cholesterol" @selected($filters['risk'] === 'high_cholesterol')>Kolesterol Tinggi (≥ 200 mg/dL)</option>
                        <option value="high_uric_acid" @selected($filters['risk'] === 'high_uric_acid')>Asam Urat Tinggi (≥ 7,0 mg/dL)</option>
                    </select>
                </div>
                <div>
                    <label for="f-posyandu" class="block text-xs font-semibold text-slate-500 mb-1">Kegiatan Posyandu</label>
                    <select id="f-posyandu" name="posyandu_service_id" class="{{ $field }}">
                        <option value="">Semua kegiatan</option>
                        @foreach($posyanduServices as $ps)
                            <option value="{{ $ps->id }}" @selected($filters['posyandu_service_id'] === (string) $ps->id)>
                                {{ $ps->title }} ({{ \Illuminate\Support\Carbon::parse($ps->service_date)->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-4">
                <button type="submit" class="btn-s btn-s-primary">
                    <i data-lucide="search" class="w-4 h-4"></i> Terapkan
                </button>
                <a href="{{ route('staff.kesehatan.lansia.index') }}" class="btn-s btn-s-outline">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset
                </a>
                <p class="text-sm text-slate-500 ml-auto">
                    {{ number_format($records->total(), 0, ',', '.') }} catatan ditemukan
                </p>
            </div>
        </form>

        {{-- Tabel Data Pemeriksaan Lansia --}}
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 w-12">No</th>
                            <th scope="col" class="px-4 py-3">Nama Lansia</th>
                            <th scope="col" class="px-4 py-3">Tanggal Periksa</th>
                            <th scope="col" class="px-4 py-3">Tensi / BB</th>
                            <th scope="col" class="px-4 py-3">Lab Sederhana (GD / Kol / AU)</th>
                            <th scope="col" class="px-4 py-3">Keluhan & Tindak Lanjut</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse($records as $record)
                            @php
                                $checkupDate = \Illuminate\Support\Carbon::parse($record->checkup_date);
                                $isHighBp = false;
                                if ($record->blood_pressure && str_contains($record->blood_pressure, '/')) {
                                    [$sys, $dia] = array_pad(explode('/', $record->blood_pressure), 2, 0);
                                    $isHighBp = ((int) $sys >= 140) || ((int) $dia >= 90);
                                }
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
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ $checkupDate->translatedFormat('d M Y') }}</span>
                                    @if($record->posyanduService)
                                        <span class="block text-xs font-medium text-slate-400 truncate max-w-[180px]" title="{{ $record->posyanduService->title }}">
                                            {{ $record->posyanduService->title }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap tabular-nums">
                                    @if($record->blood_pressure)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $isHighBp ? 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' }}">
                                            {{ $record->blood_pressure }} mmHg
                                        </span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                    @if($record->weight_kg !== null)
                                        <span class="block text-xs text-slate-500 mt-0.5">BB: {{ number_format((float) $record->weight_kg, 1, ',', '.') }} kg</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 tabular-nums text-xs space-y-1">
                                    <div>
                                        <span class="text-slate-400">Gula Darah:</span>
                                        @if($record->blood_sugar !== null)
                                            <span class="font-semibold {{ (float) $record->blood_sugar >= 140 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-700 dark:text-slate-200' }}">
                                                {{ number_format((float) $record->blood_sugar, 0, ',', '.') }} mg/dL
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Kolesterol:</span>
                                        @if($record->cholesterol !== null)
                                            <span class="font-semibold {{ (float) $record->cholesterol >= 200 ? 'text-orange-600 dark:text-orange-400' : 'text-slate-700 dark:text-slate-200' }}">
                                                {{ number_format((float) $record->cholesterol, 0, ',', '.') }} mg/dL
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="text-slate-400">Asam Urat:</span>
                                        @if($record->uric_acid !== null)
                                            <span class="font-semibold {{ (float) $record->uric_acid >= 7.0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-200' }}">
                                                {{ number_format((float) $record->uric_acid, 1, ',', '.') }} mg/dL
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 max-w-xs">
                                    <p class="text-slate-700 dark:text-slate-200 line-clamp-2">{{ $record->complaints ?: 'Tidak ada keluhan' }}</p>
                                    @if($record->notes)
                                        <p class="text-xs text-slate-400 line-clamp-1 mt-0.5" title="{{ $record->notes }}">Catatan: {{ $record->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($u?->hasPermission('resident.edit'))
                                            <button type="button"
                                                data-action="{{ route('staff.kesehatan.lansia.update', $record) }}"
                                                data-resident-id="{{ $record->resident_id }}"
                                                data-posyandu-id="{{ $record->posyandu_service_id }}"
                                                data-date="{{ $checkupDate->format('Y-m-d') }}"
                                                data-bp="{{ $record->blood_pressure }}"
                                                data-weight="{{ $record->weight_kg }}"
                                                data-sugar="{{ $record->blood_sugar }}"
                                                data-cholesterol="{{ $record->cholesterol }}"
                                                data-uric-acid="{{ $record->uric_acid }}"
                                                data-complaints="{{ $record->complaints }}"
                                                data-notes="{{ $record->notes }}"
                                                @click="openEdit($el.dataset)"
                                                class="btn-s btn-s-outline"
                                                title="Edit Catatan">
                                                <i data-lucide="pencil" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        @if($u?->hasPermission('resident.delete'))
                                            <form method="POST" action="{{ route('staff.kesehatan.lansia.destroy', $record) }}" onsubmit="return confirm('Hapus catatan pemeriksaan lansia ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-s btn-s-outline text-rose-600 hover:bg-rose-50 dark:text-rose-400" title="Hapus Catatan">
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
                                    <x-ui.empty-state icon="activity" title="Belum ada data kesehatan lansia" description="Catat hasil pemeriksaan tekanan darah, gula darah, dan keluhan warga lansia.">
                                        @if($u?->hasPermission('resident.create'))
                                            <x-slot:action>
                                                <button type="button" @click="createOpen = true" class="btn-s btn-s-primary">+ Catat Pemeriksaan Lansia</button>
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

        {{-- Modal Catat Pemeriksaan Lansia --}}
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div @click.outside="createOpen = false" class="panel w-full max-w-2xl p-6 shadow-2xl my-8">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Catat Pemeriksaan Kesehatan Lansia</h3>
                    <button type="button" @click="createOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('staff.kesehatan.lansia.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Lansia (Penduduk) <span class="text-rose-500">*</span></label>
                            <select name="resident_id" required class="{{ $field }}">
                                <option value="">-- Pilih Warga Lansia --</option>
                                @foreach($residents as $res)
                                    <option value="{{ $res->id }}">{{ $res->name }} ({{ $res->demo_id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Kegiatan Posyandu (Opsional)</label>
                            <select name="posyandu_service_id" class="{{ $field }}">
                                <option value="">-- Mandiri / Kunjungan Rumah --</option>
                                @foreach($posyanduServices as $ps)
                                    <option value="{{ $ps->id }}">{{ $ps->title }} ({{ \Illuminate\Support\Carbon::parse($ps->service_date)->format('d/m/Y') }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Pemeriksaan <span class="text-rose-500">*</span></label>
                            <input type="date" name="checkup_date" required value="{{ now()->toDateString() }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tekanan Darah (mmHg)</label>
                            <input type="text" name="blood_pressure" placeholder="mis. 130/80" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Berat Badan (kg)</label>
                            <input type="number" step="0.01" min="20" max="250" name="weight_kg" placeholder="55.5" class="{{ $field }}">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Gula Darah (mg/dL)</label>
                            <input type="number" step="0.01" min="20" max="1000" name="blood_sugar" placeholder="115" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Kolesterol Total (mg/dL)</label>
                            <input type="number" step="0.01" min="50" max="1000" name="cholesterol" placeholder="185" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Asam Urat (mg/dL)</label>
                            <input type="number" step="0.01" min="1" max="30" name="uric_acid" placeholder="5.8" class="{{ $field }}">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Keluhan Kesehatan</label>
                        <textarea name="complaints" rows="2" placeholder="mis. Pusing ringan, nyeri sendi lutut, atau tidak ada keluhan..." class="{{ $field }}"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan & Edukasi Petugas</label>
                        <textarea name="notes" rows="2" placeholder="Edukasi pola makan, obat rutin dari Puskesmas, atau rujukan..." class="{{ $field }}"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="btn-s btn-s-outline">Batal</button>
                        <button type="submit" class="btn-s btn-s-primary">Simpan Data Lansia</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Pemeriksaan Lansia --}}
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div @click.outside="editOpen = false" class="panel w-full max-w-2xl p-6 shadow-2xl my-8">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Edit Data Kesehatan Lansia</h3>
                    <button type="button" @click="editOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Lansia (Penduduk) <span class="text-rose-500">*</span></label>
                            <select name="resident_id" required x-model="editForm.resident_id" class="{{ $field }}">
                                @foreach($residents as $res)
                                    <option value="{{ $res->id }}">{{ $res->name }} ({{ $res->demo_id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Kegiatan Posyandu (Opsional)</label>
                            <select name="posyandu_service_id" x-model="editForm.posyandu_service_id" class="{{ $field }}">
                                <option value="">-- Mandiri / Kunjungan Rumah --</option>
                                @foreach($posyanduServices as $ps)
                                    <option value="{{ $ps->id }}">{{ $ps->title }} ({{ \Illuminate\Support\Carbon::parse($ps->service_date)->format('d/m/Y') }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tanggal Pemeriksaan <span class="text-rose-500">*</span></label>
                            <input type="date" name="checkup_date" required x-model="editForm.checkup_date" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tekanan Darah (mmHg)</label>
                            <input type="text" name="blood_pressure" x-model="editForm.blood_pressure" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Berat Badan (kg)</label>
                            <input type="number" step="0.01" min="20" max="250" name="weight_kg" x-model="editForm.weight_kg" class="{{ $field }}">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Gula Darah (mg/dL)</label>
                            <input type="number" step="0.01" min="20" max="1000" name="blood_sugar" x-model="editForm.blood_sugar" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Kolesterol Total (mg/dL)</label>
                            <input type="number" step="0.01" min="50" max="1000" name="cholesterol" x-model="editForm.cholesterol" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Asam Urat (mg/dL)</label>
                            <input type="number" step="0.01" min="1" max="30" name="uric_acid" x-model="editForm.uric_acid" class="{{ $field }}">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Keluhan Kesehatan</label>
                        <textarea name="complaints" rows="2" x-model="editForm.complaints" class="{{ $field }}"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan & Edukasi Petugas</label>
                        <textarea name="notes" rows="2" x-model="editForm.notes" class="{{ $field }}"></textarea>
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