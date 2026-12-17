@extends('layouts.app', ['title' => 'Tumbuh Kembang Anak & Stunting'])

@section('content')
    @php
        $u = auth()->user();
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $statusBadges = [
            'normal' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
            'risiko_stunting' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
            'stunting' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
            'gizi_kurang' => 'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300',
        ];
    @endphp

    <div x-data="{
        createOpen: false,
        editOpen: false,
        editAction: '',
        editForm: {
            resident_id: '',
            posyandu_service_id: '',
            checkup_date: '',
            age_months: '',
            weight_kg: '',
            height_cm: '',
            head_circumference_cm: '',
            upper_arm_circumference_cm: '',
            nutrition_status: 'normal',
            immunization_given: '',
            notes: ''
        },
        openEdit(ds) {
            this.editAction = ds.action;
            this.editForm = {
                resident_id: ds.residentId || '',
                posyandu_service_id: ds.posyanduId || '',
                checkup_date: ds.date || '',
                age_months: ds.ageMonths || '',
                weight_kg: ds.weight || '',
                height_cm: ds.height || '',
                head_circumference_cm: ds.head || '',
                upper_arm_circumference_cm: ds.arm || '',
                nutrition_status: ds.status || 'normal',
                immunization_given: ds.immunization || '',
                notes: ds.notes || ''
            };
            this.editOpen = true;
        }
    }">

        <x-ui.page-header
            title="Pemantauan Tumbuh Kembang Anak"
            description="Pencatatan antropometri balita (BB, TB, Lingkar Kepala, LiLA), imunisasi, dan deteksi dini risiko stunting."
            :breadcrumbs="[['Kesehatan Desa'], ['Tumbuh Kembang Anak']]">
            <x-slot:actions>
                @if($u?->hasPermission('resident.create'))
                    <button type="button" @click="createOpen = true" class="btn-s btn-s-primary">
                        <i data-lucide="plus-circle" class="w-4 h-4" aria-hidden="true"></i> Catat Pemeriksaan Anak
                    </button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Navigasi Sub-Modul Kesehatan Desa --}}
        <div class="flex flex-wrap gap-2 mb-5">
            <a href="{{ route('staff.kesehatan.posyandu.index') }}" class="btn-s btn-s-outline">
                <i data-lucide="heart-pulse" class="w-4 h-4"></i> Pelayanan Posyandu
            </a>
            <a href="{{ route('staff.kesehatan.tumbuh-kembang.index') }}" class="btn-s btn-s-primary">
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

        {{-- Kartu Ringkasan & Grafik Status Gizi --}}
        <div class="grid lg:grid-cols-3 gap-4 mb-5">
            <div class="lg:col-span-2 grid grid-cols-2 sm:grid-cols-3 gap-4">
                <div class="panel p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Pemeriksaan</p>
                    <p class="text-2xl font-extrabold text-slate-800 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-400 mt-1">Riwayat pengukuran balita</p>
                </div>
                <div class="panel p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Normal (Gizi Baik)</p>
                    <p class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ number_format($stats['normal'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-400 mt-1">Sesuai kurva KMS</p>
                </div>
                <div class="panel p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Risiko Stunting</p>
                    <p class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ number_format($stats['risiko_stunting'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-400 mt-1">Perlu pantauan intensif</p>
                </div>
                <div class="panel p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Terindikasi Stunting</p>
                    <p class="text-2xl font-extrabold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ number_format($stats['stunting'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-400 mt-1">Prioritas intervensi gizi</p>
                </div>
                <div class="panel p-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Gizi Kurang</p>
                    <p class="text-2xl font-extrabold text-orange-600 dark:text-orange-400 mt-1 tabular-nums">{{ number_format($stats['gizi_kurang'], 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-400 mt-1">Program PMT balita</p>
                </div>
                <div class="panel p-4 flex flex-col justify-between">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Perlu Perhatian</p>
                    @php
                        $attentionTotal = $stats['risiko_stunting'] + $stats['stunting'] + $stats['gizi_kurang'];
                    @endphp
                    <p class="text-2xl font-extrabold text-sky-600 dark:text-sky-400 mt-1 tabular-nums">{{ number_format($attentionTotal, 0, ',', '.') }}</p>
                    <p class="text-xs text-slate-400 mt-1">Gabungan risiko & gizi kurang</p>
                </div>
            </div>

            <div class="panel p-4 flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Sebaran Status Gizi Anak</p>
                    <i data-lucide="pie-chart" class="w-4 h-4 text-slate-400"></i>
                </div>
                <div class="relative h-44 flex items-center justify-center">
                    <canvas id="childNutritionChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Filter Pencarian --}}
        <form method="GET" action="{{ route('staff.kesehatan.tumbuh-kembang.index') }}" class="panel p-4 mb-5">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="sm:col-span-2">
                    <label for="f-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari nama anak atau ID penduduk</label>
                    <input id="f-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="mis. Ahmad atau DEMO-PEND-0001" class="{{ $field }}">
                </div>
                <div>
                    <label for="f-status" class="block text-xs font-semibold text-slate-500 mb-1">Status Gizi</label>
                    <select id="f-status" name="nutrition_status" class="{{ $field }}">
                        <option value="">Semua status gizi</option>
                        @foreach($nutritionStatuses as $code => $label)
                            <option value="{{ $code }}" @selected($filters['nutrition_status'] === $code)>{{ $label }}</option>
                        @endforeach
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
                <a href="{{ route('staff.kesehatan.tumbuh-kembang.index') }}" class="btn-s btn-s-outline">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset
                </a>
                <p class="text-sm text-slate-500 ml-auto">
                    {{ number_format($records->total(), 0, ',', '.') }} catatan ditemukan
                </p>
            </div>
        </form>

        {{-- Tabel Data Tumbuh Kembang Anak --}}
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 w-12">No</th>
                            <th scope="col" class="px-4 py-3">Nama Anak</th>
                            <th scope="col" class="px-4 py-3">Tanggal Periksa</th>
                            <th scope="col" class="px-4 py-3">Usia</th>
                            <th scope="col" class="px-4 py-3">Antropometri (BB / TB)</th>
                            <th scope="col" class="px-4 py-3">LK / LiLA</th>
                            <th scope="col" class="px-4 py-3">Status Gizi</th>
                            <th scope="col" class="px-4 py-3">Imunisasi / PMT</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                        @forelse($records as $record)
                            @php
                                $checkupDate = \Illuminate\Support\Carbon::parse($record->checkup_date);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                                <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $records->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ $record->resident?->name ?? 'Warga Terhapus' }}</p>
                                    <p class="font-mono text-xs text-slate-500">
                                        {{ $record->resident?->demo_id ?? '—' }}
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
                                <td class="px-4 py-3 tabular-nums whitespace-nowrap">{{ $record->age_months }} bln</td>
                                <td class="px-4 py-3 tabular-nums whitespace-nowrap">
                                    <span class="font-semibold text-slate-800 dark:text-slate-100">{{ number_format((float) $record->weight_kg, 1, ',', '.') }} kg</span>
                                    <span class="text-slate-400">/</span>
                                    <span>{{ number_format((float) $record->height_cm, 1, ',', '.') }} cm</span>
                                </td>
                                <td class="px-4 py-3 tabular-nums whitespace-nowrap text-slate-600 dark:text-slate-300">
                                    {{ $record->head_circumference_cm !== null ? number_format((float) $record->head_circumference_cm, 1, ',', '.').' cm' : '—' }}
                                    <span class="text-slate-400">/</span>
                                    {{ $record->upper_arm_circumference_cm !== null ? number_format((float) $record->upper_arm_circumference_cm, 1, ',', '.').' cm' : '—' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusBadges[$record->nutrition_status] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $nutritionStatuses[$record->nutrition_status] ?? $record->nutrition_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="text-slate-700 dark:text-slate-200">{{ $record->immunization_given ?: '—' }}</p>
                                    @if($record->notes)
                                        <p class="text-xs text-slate-400 line-clamp-1 max-w-[200px]" title="{{ $record->notes }}">{{ $record->notes }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($u?->hasPermission('resident.edit'))
                                            <button type="button"
                                                data-action="{{ route('staff.kesehatan.tumbuh-kembang.update', $record) }}"
                                                data-resident-id="{{ $record->resident_id }}"
                                                data-posyandu-id="{{ $record->posyandu_service_id }}"
                                                data-date="{{ $checkupDate->format('Y-m-d') }}"
                                                data-age-months="{{ $record->age_months }}"
                                                data-weight="{{ $record->weight_kg }}"
                                                data-height="{{ $record->height_cm }}"
                                                data-head="{{ $record->head_circumference_cm }}"
                                                data-arm="{{ $record->upper_arm_circumference_cm }}"
                                                data-status="{{ $record->nutrition_status }}"
                                                data-immunization="{{ $record->immunization_given }}"
                                                data-notes="{{ $record->notes }}"
                                                @click="openEdit($el.dataset)"
                                                class="btn-s btn-s-outline"
                                                title="Edit Catatan">
                                                <i data-lucide="pencil" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        @if($u?->hasPermission('resident.delete'))
                                            <form method="POST" action="{{ route('staff.kesehatan.tumbuh-kembang.destroy', $record) }}" onsubmit="return confirm('Hapus catatan tumbuh kembang anak ini?')">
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
                                <td colspan="9">
                                    <x-ui.empty-state icon="baby" title="Belum ada data tumbuh kembang anak" description="Catat hasil penimbangan dan pengukuran balita untuk memantau risiko stunting.">
                                        @if($u?->hasPermission('resident.create'))
                                            <x-slot:action>
                                                <button type="button" @click="createOpen = true" class="btn-s btn-s-primary">+ Catat Pemeriksaan Anak</button>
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

        {{-- Modal Catat Pemeriksaan Anak --}}
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div @click.outside="createOpen = false" class="panel w-full max-w-2xl p-6 shadow-2xl my-8">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Catat Pemeriksaan Tumbuh Kembang Anak</h3>
                    <button type="button" @click="createOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('staff.kesehatan.tumbuh-kembang.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Anak (Penduduk) <span class="text-rose-500">*</span></label>
                            <select name="resident_id" required class="{{ $field }}">
                                <option value="">-- Pilih Anak --</option>
                                @foreach($residents as $res)
                                    <option value="{{ $res->id }}">{{ $res->name }} ({{ $res->demo_id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Kegiatan Posyandu (Opsional)</label>
                            <select name="posyandu_service_id" class="{{ $field }}">
                                <option value="">-- Mandiri / Di Luar Jadwal --</option>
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
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Usia (Bulan) <span class="text-rose-500">*</span></label>
                            <input type="number" name="age_months" min="0" max="72" required placeholder="mis. 18" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Status Gizi / Stunting <span class="text-rose-500">*</span></label>
                            <select name="nutrition_status" required class="{{ $field }}">
                                @foreach($nutritionStatuses as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Berat Badan (kg) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="1" max="50" name="weight_kg" required placeholder="9.8" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tinggi Badan (cm) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="30" max="150" name="height_cm" required placeholder="78.5" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Lingkar Kepala (cm)</label>
                            <input type="number" step="0.01" min="20" max="70" name="head_circumference_cm" placeholder="46.0" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">LiLA (cm)</label>
                            <input type="number" step="0.01" min="5" max="40" name="upper_arm_circumference_cm" placeholder="14.2" class="{{ $field }}">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Imunisasi / Vitamin / PMT Diberikan</label>
                        <input type="text" name="immunization_given" placeholder="mis. Vitamin A Biru, Campak Rubella, atau PMT Biskuit" class="{{ $field }}">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan Kader / Bidan</label>
                        <textarea name="notes" rows="2" placeholder="Catatan perkembangan KMS, nafsu makan, atau jadwal kontrol..." class="{{ $field }}"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="btn-s btn-s-outline">Batal</button>
                        <button type="submit" class="btn-s btn-s-primary">Simpan Data Anak</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Edit Pemeriksaan Anak --}}
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
            <div @click.outside="editOpen = false" class="panel w-full max-w-2xl p-6 shadow-2xl my-8">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100 dark:border-white/10">
                    <h3 class="text-base font-bold text-slate-800 dark:text-white">Edit Data Tumbuh Kembang Anak</h3>
                    <button type="button" @click="editOpen = false" class="text-slate-400 hover:text-slate-600">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Nama Anak (Penduduk) <span class="text-rose-500">*</span></label>
                            <select name="resident_id" required x-model="editForm.resident_id" class="{{ $field }}">
                                @foreach($residents as $res)
                                    <option value="{{ $res->id }}">{{ $res->name }} ({{ $res->demo_id }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Kegiatan Posyandu (Opsional)</label>
                            <select name="posyandu_service_id" x-model="editForm.posyandu_service_id" class="{{ $field }}">
                                <option value="">-- Mandiri / Di Luar Jadwal --</option>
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
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Usia (Bulan) <span class="text-rose-500">*</span></label>
                            <input type="number" name="age_months" min="0" max="72" required x-model="editForm.age_months" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Status Gizi / Stunting <span class="text-rose-500">*</span></label>
                            <select name="nutrition_status" required x-model="editForm.nutrition_status" class="{{ $field }}">
                                @foreach($nutritionStatuses as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Berat Badan (kg) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="1" max="50" name="weight_kg" required x-model="editForm.weight_kg" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Tinggi Badan (cm) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" min="30" max="150" name="height_cm" required x-model="editForm.height_cm" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">Lingkar Kepala (cm)</label>
                            <input type="number" step="0.01" min="20" max="70" name="head_circumference_cm" x-model="editForm.head_circumference_cm" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">LiLA (cm)</label>
                            <input type="number" step="0.01" min="5" max="40" name="upper_arm_circumference_cm" x-model="editForm.upper_arm_circumference_cm" class="{{ $field }}">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Imunisasi / Vitamin / PMT Diberikan</label>
                        <input type="text" name="immunization_given" x-model="editForm.immunization_given" class="{{ $field }}">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 mb-1">Catatan Kader / Bidan</label>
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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const renderNutritionChart = () => {
                const canvas = document.getElementById('childNutritionChart');
                if (!canvas || typeof Chart === 'undefined') return;

                new Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['Normal', 'Risiko Stunting', 'Stunting', 'Gizi Kurang'],
                        datasets: [{
                            data: [
                                {{ (int) $stats['normal'] }},
                                {{ (int) $stats['risiko_stunting'] }},
                                {{ (int) $stats['stunting'] }},
                                {{ (int) $stats['gizi_kurang'] }}
                            ],
                            backgroundColor: ['#10b981', '#f59e0b', '#f43f5e', '#f97316'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '62%',
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: { boxWidth: 10, font: { size: 11 } }
                            }
                        }
                    }
                });
            };

            if (typeof Chart !== 'undefined') {
                renderNutritionChart();
            } else {
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/chart.js';
                s.onload = renderNutritionChart;
                document.head.appendChild(s);
            }
        });
    </script>
@endsection