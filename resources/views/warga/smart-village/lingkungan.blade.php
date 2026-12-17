@extends('layouts.warga', [
    'title' => 'Lingkungan & Bank Sampah Desa',
    'breadcrumbs' => [['Smart Village', null]],
    'seo' => [
        'title' => 'Lingkungan & Bank Sampah Desa',
        'description' => 'Cek saldo tabungan Bank Sampah keluarga, lihat jadwal pengangkutan sampah rutin, dan laporkan titik tumpukan sampah liar di lingkungan Desa Penambangan.',
    ],
])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-8">
    {{-- Hero Header --}}
    <div class="bg-emerald-800 rounded-xl p-6 sm:p-8 text-white border border-emerald-700">
        <div class="flex items-start gap-4">
            <span class="w-11 h-11 rounded-lg bg-white/10 border border-white/15 flex items-center justify-center flex-shrink-0">
                <i data-lucide="recycle" class="w-5 h-5 text-emerald-100"></i>
            </span>
            <div>
                <h2 class="text-2xl font-bold">Bank Sampah &amp; Pengelolaan Lingkungan Desa</h2>
                <p class="text-emerald-100 text-sm font-normal mt-1.5 max-w-2xl">
                    Cek saldo Bank Sampah, lihat jadwal angkut sampah, dan laporkan sampah liar di sekitar Anda.
                </p>
            </div>
        </div>
    </div>

    @if($errors->any())
        <x-ui.alert type="error">
            <p class="font-semibold mb-1">Mohon periksa isian laporan lingkungan:</p>
            <ul class="list-disc pl-5 text-sm space-y-0.5">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </x-ui.alert>
    @endif

    {{-- Statistik Dampak Lingkungan --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-500">Sampah Terkelola</span>
            <p class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">{{ number_format($stats['total_weight_kg'], 1, ',', '.') }} <span class="text-sm font-normal text-slate-500">Kg</span></p>
            <p class="text-xs font-medium text-emerald-700 mt-1 tabular-nums">Dari {{ $stats['active_members'] }} nasabah aktif</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Tabungan Warga</span>
            <p class="text-2xl font-bold text-emerald-700 mt-2 tabular-nums">Rp {{ number_format($stats['total_cash_paid'], 0, ',', '.') }}</p>
            <p class="text-xs font-medium text-slate-500 mt-1">Akumulasi tabungan Bank Sampah</p>
        </div>
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs font-medium uppercase tracking-wide text-slate-500">Pengurangan Emisi</span>
            <p class="text-2xl font-bold text-teal-700 mt-2 tabular-nums">{{ number_format($stats['estimated_co2_saved_kg'], 1, ',', '.') }} <span class="text-sm font-normal text-slate-500">Kg CO₂e</span></p>
            <p class="text-xs font-medium text-slate-500 mt-1">Perkiraan dampak daur ulang desa</p>
        </div>
    </div>

    {{-- Grid Utama: Cek Saldo Bank Sampah & Form Lapor Titik Sampah --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Kolom Kiri: Cek Saldo Bank Sampah + Daftar Tarif --}}
        <div class="space-y-6">
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Cek Saldo Bank Sampah</h2>
                <p class="text-xs font-medium text-slate-500 mt-1 mb-4">Masukkan nomor rekening (misal <code class="text-emerald-700 font-semibold">BS-2026-001</code>) atau nama nasabah.</p>

                <form method="GET" action="{{ route('warga.lingkungan') }}" class="flex gap-2">
                    <label for="no_rekening" class="sr-only">Nomor rekening atau nama nasabah</label>
                    <input id="no_rekening" type="text" name="no_rekening" value="{{ $accountQuery }}" placeholder="BS-2026-001 atau Nama Nasabah..."
                           class="flex-1 px-4 py-2.5 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <button type="submit" class="px-5 py-2.5 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 transition">Cek Saldo</button>
                </form>

                @if($accountQuery !== '')
                    @if($searchedAccount)
                        <div class="mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <span class="font-mono text-xs font-medium text-emerald-700">{{ $searchedAccount->account_number }}</span>
                                    <h3 class="text-base font-semibold text-slate-900">{{ $searchedAccount->holder_name }}</h3>
                                    <p class="text-xs font-medium text-slate-500">{{ $searchedAccount->dusun }} RT {{ $searchedAccount->rt ?? '-' }}/RW {{ $searchedAccount->rw ?? '-' }}</p>
                                </div>
                                <div class="text-right tabular-nums">
                                    <div class="text-xs font-medium text-slate-500">Saldo Tabungan</div>
                                    <div class="text-xl font-bold text-emerald-800">Rp {{ number_format($searchedAccount->cash_balance, 0, ',', '.') }}</div>
                                    <div class="text-xs font-medium text-amber-700">{{ number_format($searchedAccount->points_balance) }} Poin ({{ $searchedAccount->total_weight_kg }} kg)</div>
                                </div>
                            </div>
                            @if($searchedAccount->deposits->isNotEmpty())
                                <div class="pt-2 border-t border-emerald-200/70 space-y-1.5">
                                    <div class="text-xs font-medium uppercase text-emerald-800">Setoran Terakhir:</div>
                                    @foreach($searchedAccount->deposits->take(3) as $d)
                                        <div class="flex justify-between text-xs font-medium text-slate-700 tabular-nums">
                                            <span>{{ $d->deposit_date->format('d/m/Y') }} &bull; {{ $d->category_label }} ({{ $d->weight_kg }} kg)</span>
                                            <span class="font-semibold text-emerald-700">+Rp {{ number_format($d->total_value, 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="mt-4 p-3.5 rounded-lg bg-amber-50 border border-amber-200 text-xs font-medium text-amber-800">
                            Rekening dengan kata kunci <strong>"{{ $accountQuery }}"</strong> tidak ditemukan. Silakan hubungi kader Bank Sampah Dusun untuk pendaftaran.
                        </div>
                    @endif
                @endif
            </div>

            {{-- Daftar Tarif Bank Sampah --}}
            <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900 mb-3">Tarif Sampah Terpilah</h2>
                <div class="divide-y divide-slate-100 text-sm font-normal">
                    @foreach($categories as $meta)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-slate-800">{{ $meta['label'] }}</div>
                                <div class="text-xs font-medium text-slate-500 tabular-nums">Bonus +{{ $meta['points_per_kg'] }} poin/kg</div>
                            </div>
                            <span class="font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($meta['rate'], 0, ',', '.') }} / kg</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Form Lapor Titik Sampah Liar / Masalah Lingkungan --}}
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Lapor Masalah Lingkungan</h2>
            <p class="text-xs font-medium text-slate-500 mt-1 mb-4">Laporkan sampah liar atau saluran tersumbat agar segera ditangani petugas.</p>

            <form method="POST" action="{{ route('warga.lingkungan.lapor') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="reporter_name" class="block text-xs font-medium text-slate-600 mb-1">Nama Pelapor *</label>
                        <input id="reporter_name" type="text" name="reporter_name" value="{{ old('reporter_name') }}" required class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200">
                        @error('reporter_name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="reporter_phone" class="block text-xs font-medium text-slate-600 mb-1">No. HP / WhatsApp</label>
                        <input id="reporter_phone" type="text" name="reporter_phone" value="{{ old('reporter_phone') }}" placeholder="0812..." class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200">
                        @error('reporter_phone')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="dusun" class="block text-xs font-medium text-slate-600 mb-1">Wilayah Dusun *</label>
                        <select id="dusun" name="dusun" required class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200">
                            <option value="Dusun Penambangan" @selected(old('dusun') === 'Dusun Penambangan')>Dusun Penambangan</option>
                            <option value="Dusun Kasian" @selected(old('dusun') === 'Dusun Kasian')>Dusun Kasian</option>
                            <option value="Dusun Bogem" @selected(old('dusun') === 'Dusun Bogem')>Dusun Bogem</option>
                        </select>
                        @error('dusun')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="issue_type" class="block text-xs font-medium text-slate-600 mb-1">Jenis Masalah *</label>
                        <select id="issue_type" name="issue_type" required class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200">
                            @foreach($issueTypes as $k => $v)
                                <option value="{{ $k }}" @selected(old('issue_type') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        @error('issue_type')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="location_detail" class="block text-xs font-medium text-slate-600 mb-1">Patokan Lokasi Detail *</label>
                    <input id="location_detail" type="text" name="location_detail" value="{{ old('location_detail') }}" required placeholder="Mis: Pinggir jembatan irigasi RT 02 RW 01" class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200">
                    @error('location_detail')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="description" class="block text-xs font-medium text-slate-600 mb-1">Deskripsi Kondisi *</label>
                    <textarea id="description" name="description" rows="3" required placeholder="Jelaskan perkiraan volume sampah atau kondisi lokasi..." class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-200">{{ old('description') }}</textarea>
                    @error('description')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="photo" class="block text-xs font-medium text-slate-600 mb-1">Foto Kondisi Lapangan (Opsional, maks 3MB)</label>
                    <input id="photo" type="file" name="photo" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                    @error('photo')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 transition">
                    Kirim Laporan Lingkungan
                </button>
            </form>
        </div>
    </div>

    {{-- Jadwal Pengangkutan Sampah Rutin --}}
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900 mb-4">Jadwal Angkut Sampah per Dusun</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($stats['schedules'] as $sch)
                <div class="p-4 rounded-lg bg-slate-50 border border-slate-200/70">
                    <span class="inline-block px-2.5 py-0.5 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-medium mb-1.5 tabular-nums">{{ $sch->day_of_week }} &bull; {{ $sch->time_slot }}</span>
                    <h3 class="text-base font-semibold text-slate-900">{{ $sch->area_name }}</h3>
                    <p class="text-xs font-medium text-slate-600 mt-1">{{ $sch->waste_type }} &bull; Petugas: {{ $sch->officer_name }}</p>
                </div>
            @empty
                <p class="text-sm font-normal text-slate-500 md:col-span-2">Belum ada jadwal pengangkutan sampah rutin.</p>
            @endforelse
        </div>
    </div>

    {{-- Status Tindak Lanjut Laporan Warga Terbaru --}}
    <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900 mb-4">Status Laporan Lingkungan</h2>
        <div class="space-y-3">
            @forelse($recentReports as $rep)
                @php
                    $badge = match($rep->status) {
                        'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'diproses' => 'bg-amber-50 text-amber-700 border-amber-200',
                        default => 'bg-rose-50 text-rose-700 border-rose-200',
                    };
                @endphp
                <div class="p-4 rounded-lg border border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-semibold text-slate-700 tabular-nums">{{ $rep->report_number }}</span>
                            <span class="text-xs font-medium text-slate-500">{{ $rep->dusun }} &bull; {{ $rep->issue_label }}</span>
                        </div>
                        <div class="font-semibold text-slate-800 text-sm mt-0.5">{{ $rep->location_detail }}</div>
                        @if($rep->staff_notes)
                            <div class="text-xs font-medium text-emerald-700 mt-1">Respon Desa: {{ $rep->staff_notes }}</div>
                        @endif
                    </div>
                    <span class="px-3 py-1 rounded-lg text-xs font-medium border self-start sm:self-center {{ $badge }}">
                        {{ $rep->status_label }}
                    </span>
                </div>
            @empty
                <p class="text-sm font-normal text-slate-500">Belum ada laporan lingkungan terbaru.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection