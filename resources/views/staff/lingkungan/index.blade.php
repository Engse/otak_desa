@extends('layouts.app')

@section('title', 'Bank Sampah & Lingkungan')

@section('content')
<div class="space-y-6" x-data="{ tab: 'banksampah', openAccountModal: false, openScheduleModal: false }">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pengelolaan Sampah & Lingkungan</h1>
            <p class="text-sm text-slate-500 mt-1">Operasional Bank Sampah Desa, jadwal pengangkutan rutin, dan tindak lanjut laporan kebersihan warga.</p>
        </div>
        @if(auth()->user()?->hasPermission('environment.manage'))
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="openScheduleModal = true"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                    <span>+ Jadwal Angkut</span>
                </button>
                <button type="button" @click="openAccountModal = true"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Nasabah Baru</span>
                </button>
            </div>
        @endif
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Kartu Dampak Lingkungan & Bank Sampah --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Sampah Terpilah</span>
            <p class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">{{ number_format($stats['total_weight_kg'], 1, ',', '.') }} <span class="text-sm font-normal text-slate-500">Kg</span></p>
            <p class="text-xs font-medium text-emerald-600 mt-1 tabular-nums">Setara {{ number_format($stats['total_weight_ton'], 2, ',', '.') }} Ton terkelola</p>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Saldo Tabungan Warga</span>
            <p class="text-2xl font-bold text-emerald-700 mt-2 tabular-nums">Rp {{ number_format($stats['total_cash_paid'], 0, ',', '.') }}</p>
            <p class="text-xs font-medium text-slate-500 mt-1 tabular-nums">Dari {{ $stats['active_members'] }} nasabah aktif</p>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Reduksi Emisi Karbon</span>
            <p class="text-2xl font-bold text-teal-700 mt-2 tabular-nums">{{ number_format($stats['estimated_co2_saved_kg'], 1, ',', '.') }} <span class="text-sm font-normal text-slate-500">Kg CO₂e</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Estimasi dampak daur ulang</p>
        </div>

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Laporan Titik Sampah</span>
            <p class="text-2xl font-bold text-amber-600 mt-2 tabular-nums">{{ $stats['open_reports_count'] }} <span class="text-sm font-normal text-slate-500">Aktif</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1 tabular-nums">{{ $stats['resolved_reports_count'] }} laporan sudah dituntaskan</p>
        </div>
    </div>

    {{-- Navigasi Tab --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        <button type="button" @click="tab = 'banksampah'"
                :class="tab === 'banksampah' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'"
                class="px-4 py-2 rounded-xl text-sm font-semibold transition">
            Bank Sampah & Setoran
        </button>
        <button type="button" @click="tab = 'jadwal'"
                :class="tab === 'jadwal' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'"
                class="px-4 py-2 rounded-xl text-sm font-semibold transition">
            Jadwal Pengangkutan ({{ $schedules->count() }})
        </button>
        <button type="button" @click="tab = 'laporan'"
                :class="tab === 'laporan' ? 'bg-emerald-600 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'"
                class="px-4 py-2 rounded-xl text-sm font-semibold transition">
            Laporan Lingkungan Warga ({{ $stats['open_reports_count'] }} Baru/Proses)
        </button>
    </div>

    {{-- TAB 1: BANK SAMPAH & SETORAN --}}
    <div x-show="tab === 'banksampah'" class="space-y-6">
        @if(auth()->user()?->hasPermission('environment.manage'))
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                <h2 class="text-base font-semibold text-slate-800 mb-1">Catat Setoran Sampah Terpilah</h2>
                <p class="text-xs font-medium text-slate-500 mb-4">Saldo rupiah &amp; poin nasabah akan bertambah otomatis sesuai tarif kategori sampah.</p>
                <form method="POST" action="{{ route('staff.lingkungan.setoran.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    @csrf
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nasabah Bank Sampah *</label>
                        <select name="waste_bank_account_id" required class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                            @foreach($allAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->account_number }} &mdash; {{ $acc->holder_name }} ({{ $acc->dusun }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori Sampah *</label>
                        <select name="waste_category" required class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                            @foreach($categories as $key => $meta)
                                <option value="{{ $key }}">{{ $meta['label'] }} (Rp {{ number_format($meta['rate'], 0, ',', '.') }}/kg)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Berat (Kg) *</label>
                        <input type="number" step="0.1" min="0.1" name="weight_kg" required placeholder="5.5" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Setor *</label>
                        <input type="date" name="deposit_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <input type="text" name="notes" placeholder="Catatan jenis barang (opsional, mis: botol plastik bersih, kardus kering)" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">+ Catat Setoran</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Daftar Nasabah --}}
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100">
                    <h3 class="text-base font-semibold text-slate-800">Rekening Nasabah Bank Sampah</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm font-normal text-left">
                        <thead class="bg-slate-50 text-slate-500 text-xs font-medium uppercase">
                            <tr>
                                <th class="px-5 py-3">No. Rekening & Nama</th>
                                <th class="px-5 py-3">Total Berat</th>
                                <th class="px-5 py-3">Poin</th>
                                <th class="px-5 py-3">Saldo Tabungan</th>
                                <th class="px-5 py-3 text-right">Buku</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($accounts as $acc)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5">
                                        <span class="font-mono text-xs font-semibold text-emerald-700">{{ $acc->account_number }}</span>
                                        <div class="font-semibold text-slate-800">{{ $acc->holder_name }}</div>
                                        <div class="text-xs font-medium text-slate-400">{{ $acc->dusun }} RT {{ $acc->rt ?? '-' }}/RW {{ $acc->rw ?? '-' }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 font-medium tabular-nums">{{ number_format($acc->total_weight_kg, 1, ',', '.') }} kg</td>
                                    <td class="px-5 py-3.5"><span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 text-xs font-semibold tabular-nums">{{ number_format($acc->points_balance) }} pts</span></td>
                                    <td class="px-5 py-3.5 font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($acc->cash_balance, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5 text-right">
                                        <a href="{{ route('staff.lingkungan.nasabah.show', $acc) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Detail &rarr;</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($accounts->hasPages())
                    <div class="p-4 border-t border-slate-100">{{ $accounts->links() }}</div>
                @endif
            </div>

            {{-- Setoran Terbaru --}}
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
                <h3 class="text-base font-semibold text-slate-800 mb-4">Setoran Terbaru</h3>
                <div class="space-y-3">
                    @foreach($recentDeposits as $dep)
                        <div class="p-3 rounded-lg bg-slate-50 border border-slate-100 text-xs">
                            <div class="flex justify-between font-semibold text-slate-800 tabular-nums">
                                <span>{{ $dep->account?->holder_name }}</span>
                                <span class="text-emerald-700">+Rp {{ number_format($dep->total_value, 0, ',', '.') }}</span>
                            </div>
                            <div class="text-slate-500 mt-0.5 tabular-nums">{{ $dep->category_label }} &bull; <strong>{{ $dep->weight_kg }} kg</strong> (+{{ $dep->points_earned }} poin)</div>
                            <div class="text-xs font-medium text-slate-400 mt-0.5 tabular-nums">{{ $dep->deposit_date->translatedFormat('d M Y') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- TAB 2: JADWAL PENGANGKUTAN SAMPAH --}}
    <div x-show="tab === 'jadwal'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($schedules as $sch)
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex items-start justify-between gap-4">
                <div>
                    <span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold mb-2 tabular-nums">{{ $sch->day_of_week }} &bull; {{ $sch->time_slot }}</span>
                    <h3 class="text-base font-semibold text-slate-900">{{ $sch->area_name }}</h3>
                    <p class="text-sm font-normal text-slate-600 mt-1">Jenis: {{ $sch->waste_type }}</p>
                    <p class="text-xs font-medium text-slate-400 mt-2">Petugas: {{ $sch->officer_name }} ({{ $sch->vehicle_info ?: 'Armada Desa' }})</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-medium">Aktif</span>
            </div>
        @endforeach
    </div>

    {{-- TAB 3: LAPORAN LINGKUNGAN WARGA --}}
    <div x-show="tab === 'laporan'" x-cloak class="space-y-4">
        @forelse($reports as $rep)
            @php
                $repBadge = match($rep->status) {
                    'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'diproses' => 'bg-amber-50 text-amber-700 border-amber-200',
                    default => 'bg-rose-50 text-rose-700 border-rose-200',
                };
            @endphp
            <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-slate-700 tabular-nums">{{ $rep->report_number }}</span>
                        <span class="px-2.5 py-0.5 rounded-lg text-xs font-medium border {{ $repBadge }}">{{ $rep->status_label }}</span>
                        <span class="text-xs font-medium text-slate-500">{{ $rep->issue_label }} &bull; {{ $rep->dusun }}</span>
                    </div>
                    <h3 class="text-base font-semibold text-slate-900">{{ $rep->location_detail }}</h3>
                    <p class="text-sm text-slate-600">{{ $rep->description }}</p>
                    <p class="text-xs text-slate-400">Pelapor: {{ $rep->reporter_name }} ({{ $rep->reporter_phone ?: '-' }}) &bull; {{ $rep->created_at->translatedFormat('d M Y, H:i') }}</p>
                    @if($rep->staff_notes)
                        <div class="text-xs text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-lg mt-1">Tindak Lanjut: {{ $rep->staff_notes }}</div>
                    @endif
                </div>

                @if(auth()->user()?->hasPermission('environment.manage'))
                    <form method="POST" action="{{ route('staff.lingkungan.laporan.status', $rep) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="staff_notes" value="{{ $rep->staff_notes }}" placeholder="Catatan tindak lanjut..."
                               class="px-3 py-2 text-xs rounded-xl border border-slate-200 w-56">
                        <select name="status" class="px-3 py-2 text-xs rounded-xl border border-slate-200 font-semibold">
                            @foreach($reportStatuses as $k => $v)
                                <option value="{{ $k }}" @selected($rep->status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700">Update</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white p-8 rounded-xl border border-slate-200 text-center text-slate-400">Belum ada laporan lingkungan dari warga.</div>
        @endforelse
    </div>

    {{-- Modal Nasabah Baru --}}
    <div x-show="openAccountModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="openAccountModal = false" class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-800">Buka Rekening Bank Sampah</h3>
                <button type="button" @click="openAccountModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form method="POST" action="{{ route('staff.lingkungan.nasabah.store') }}" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap Nasabah *</label>
                    <input type="text" name="holder_name" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Dusun *</label>
                    <select name="dusun" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                        <option value="Dusun Penambangan">Dusun Penambangan</option>
                        <option value="Dusun Kasian">Dusun Kasian</option>
                        <option value="Dusun Bogem">Dusun Bogem</option>
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">RT</label>
                        <input type="text" name="rt" placeholder="01" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">RW</label>
                        <input type="text" name="rw" placeholder="01" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">No. HP</label>
                        <input type="text" name="phone" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openAccountModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Buat Rekening</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Jadwal Angkut Baru --}}
    <div x-show="openScheduleModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="openScheduleModal = false" class="bg-white rounded-xl max-w-md w-full p-6 shadow-xl">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-800">Tambah Jadwal Pengangkutan</h3>
                <button type="button" @click="openScheduleModal = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form method="POST" action="{{ route('staff.lingkungan.jadwal.store') }}" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Wilayah / Dusun / RT *</label>
                    <input type="text" name="area_name" required placeholder="Dusun Penambangan (RT 01 - RT 04)" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Hari Angkut *</label>
                        <input type="text" name="day_of_week" required placeholder="Senin & Kamis" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Jam Operasional *</label>
                        <input type="text" name="time_slot" required placeholder="06.30 - 09.00 WIB" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Sampah *</label>
                    <input type="text" name="waste_type" required value="Sampah Rumah Tangga & Organik" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Petugas *</label>
                        <input type="text" name="officer_name" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Armada</label>
                        <input type="text" name="vehicle_info" placeholder="Motor Roda Tiga 01" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openScheduleModal = false" class="px-4 py-2 rounded-xl border border-slate-200 text-sm text-slate-600">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection