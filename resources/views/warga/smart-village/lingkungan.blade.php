@extends('layouts.warga', [
    'title' => 'Lingkungan & Bank Sampah Desa',
    'breadcrumbs' => [['Smart Village', null]],
    'seo' => [
        'title' => 'Lingkungan & Bank Sampah Desa',
        'description' => 'Cek saldo tabungan Bank Sampah keluarga, lihat jadwal pengangkutan sampah rutin, dan laporkan titik tumpukan sampah liar di lingkungan Desa Penambangan.',
    ],
])

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
    {{-- Hero Header --}}
    <div class="bg-gradient-to-r from-teal-700 via-emerald-700 to-green-700 rounded-3xl p-8 text-white shadow-lg">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold uppercase tracking-wider mb-3">
            <i data-lucide="recycle" class="w-3.5 h-3.5"></i> Desa Bersih &amp; Hijau
        </span>
        <h2 class="text-2xl sm:text-3xl font-extrabold">Bank Sampah &amp; Pengelolaan Lingkungan Desa</h2>
        <p class="text-emerald-100 text-sm sm:text-base mt-2 max-w-2xl">
            Cek saldo tabungan Bank Sampah keluarga Anda, lihat jadwal pengangkutan sampah rutin, dan laporkan titik tumpukan sampah liar di lingkungan sekitar.
        </p>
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
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase text-slate-400">Sampah Terkelola Bank Sampah</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-2">{{ number_format($stats['total_weight_kg'], 1, ',', '.') }} <span class="text-sm font-normal text-slate-500">Kg</span></p>
            <p class="text-xs text-emerald-600 mt-1">Dari {{ $stats['active_members'] }} nasabah warga aktif</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase text-slate-400">Nilai Ekonomi Warga</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-2">Rp {{ number_format($stats['total_cash_paid'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">Total tabungan sampah terakumulasi</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
            <span class="text-xs font-semibold uppercase text-slate-400">Pengurangan Emisi Karbon</span>
            <p class="text-2xl font-extrabold text-teal-700 mt-2">{{ number_format($stats['estimated_co2_saved_kg'], 1, ',', '.') }} <span class="text-sm font-normal text-slate-500">Kg CO₂e</span></p>
            <p class="text-xs text-slate-500 mt-1">Kontribusi desa terhadap iklim bersih</p>
        </div>
    </div>

    {{-- Grid Utama: Cek Saldo Bank Sampah & Form Lapor Titik Sampah --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Kolom Kiri: Cek Saldo Bank Sampah + Daftar Tarif --}}
        <div class="space-y-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                <h2 class="font-bold text-slate-900 text-lg">Cek Saldo &amp; Poin Bank Sampah</h2>
                <p class="text-xs text-slate-500 mt-1 mb-4">Masukkan nomor rekening (contoh: <code class="text-emerald-700 font-semibold">BS-2026-001</code>) atau nama nasabah.</p>

                <form method="GET" action="{{ route('warga.lingkungan') }}" class="flex gap-2">
                    <label for="no_rekening" class="sr-only">Nomor rekening atau nama nasabah</label>
                    <input id="no_rekening" type="text" name="no_rekening" value="{{ $accountQuery }}" placeholder="BS-2026-001 atau Nama Nasabah..."
                           class="flex-1 px-4 py-2.5 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Cek Saldo</button>
                </form>

                @if($accountQuery !== '')
                    @if($searchedAccount)
                        <div class="mt-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="font-mono text-xs font-bold text-emerald-700">{{ $searchedAccount->account_number }}</span>
                                    <h3 class="font-bold text-slate-900">{{ $searchedAccount->holder_name }}</h3>
                                    <p class="text-xs text-slate-500">{{ $searchedAccount->dusun }} RT {{ $searchedAccount->rt ?? '-' }}/RW {{ $searchedAccount->rw ?? '-' }}</p>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-slate-500">Saldo Tabungan</div>
                                    <div class="text-xl font-extrabold text-emerald-800">Rp {{ number_format($searchedAccount->cash_balance, 0, ',', '.') }}</div>
                                    <div class="text-xs font-semibold text-amber-700">{{ number_format($searchedAccount->points_balance) }} Poin ({{ $searchedAccount->total_weight_kg }} kg)</div>
                                </div>
                            </div>
                            @if($searchedAccount->deposits->isNotEmpty())
                                <div class="pt-2 border-t border-emerald-200/70 space-y-1.5">
                                    <div class="text-[11px] font-bold uppercase text-emerald-800">Setoran Terakhir:</div>
                                    @foreach($searchedAccount->deposits->take(3) as $d)
                                        <div class="flex justify-between text-xs text-slate-700">
                                            <span>{{ $d->deposit_date->format('d/m/Y') }} &bull; {{ $d->category_label }} ({{ $d->weight_kg }} kg)</span>
                                            <span class="font-semibold text-emerald-700">+Rp {{ number_format($d->total_value, 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="mt-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                            Rekening dengan kata kunci <strong>"{{ $accountQuery }}"</strong> tidak ditemukan. Silakan hubungi kader Bank Sampah Dusun untuk pendaftaran.
                        </div>
                    @endif
                @endif
            </div>

            {{-- Daftar Tarif Bank Sampah --}}
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
                <h2 class="font-bold text-slate-900 mb-3">Tarif Tabungan Sampah Terpilah</h2>
                <div class="divide-y divide-slate-100 text-sm">
                    @foreach($categories as $meta)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-slate-800">{{ $meta['label'] }}</div>
                                <div class="text-xs text-slate-400">Bonus +{{ $meta['points_per_kg'] }} poin/kg</div>
                            </div>
                            <span class="font-bold text-emerald-700">Rp {{ number_format($meta['rate'], 0, ',', '.') }} / kg</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Form Lapor Titik Sampah Liar / Masalah Lingkungan --}}
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
            <h2 class="font-bold text-slate-900 text-lg">Lapor Titik Tumpukan Sampah / Masalah Lingkungan</h2>
            <p class="text-xs text-slate-500 mt-1 mb-4">Temukan tumpukan sampah liar atau saluran tersumbat? Laporkan agar segera ditangani petugas kebersihan desa.</p>

            <form method="POST" action="{{ route('warga.lingkungan.lapor') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="reporter_name" class="block text-xs font-semibold text-slate-600 mb-1">Nama Pelapor *</label>
                        <input id="reporter_name" type="text" name="reporter_name" value="{{ old('reporter_name') }}" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                        @error('reporter_name')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="reporter_phone" class="block text-xs font-semibold text-slate-600 mb-1">No. HP / WhatsApp</label>
                        <input id="reporter_phone" type="text" name="reporter_phone" value="{{ old('reporter_phone') }}" placeholder="0812..." class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                        @error('reporter_phone')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="dusun" class="block text-xs font-semibold text-slate-600 mb-1">Wilayah Dusun *</label>
                        <select id="dusun" name="dusun" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                            <option value="Dusun Penambangan" @selected(old('dusun') === 'Dusun Penambangan')>Dusun Penambangan</option>
                            <option value="Dusun Kasian" @selected(old('dusun') === 'Dusun Kasian')>Dusun Kasian</option>
                            <option value="Dusun Bogem" @selected(old('dusun') === 'Dusun Bogem')>Dusun Bogem</option>
                        </select>
                        @error('dusun')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="issue_type" class="block text-xs font-semibold text-slate-600 mb-1">Jenis Masalah *</label>
                        <select id="issue_type" name="issue_type" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                            @foreach($issueTypes as $k => $v)
                                <option value="{{ $k }}" @selected(old('issue_type') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        @error('issue_type')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="location_detail" class="block text-xs font-semibold text-slate-600 mb-1">Patokan Lokasi Detail *</label>
                    <input id="location_detail" type="text" name="location_detail" value="{{ old('location_detail') }}" required placeholder="Mis: Pinggir jembatan irigasi RT 02 RW 01" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">
                    @error('location_detail')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="description" class="block text-xs font-semibold text-slate-600 mb-1">Deskripsi Kondisi *</label>
                    <textarea id="description" name="description" rows="3" required placeholder="Jelaskan perkiraan volume sampah atau kondisi lokasi..." class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200">{{ old('description') }}</textarea>
                    @error('description')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="photo" class="block text-xs font-semibold text-slate-600 mb-1">Foto Kondisi Lapangan (Opsional, maks 3MB)</label>
                    <input id="photo" type="file" name="photo" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                    @error('photo')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 shadow-sm transition">
                    Kirim Laporan Lingkungan
                </button>
            </form>
        </div>
    </div>

    {{-- Jadwal Pengangkutan Sampah Rutin --}}
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
        <h2 class="font-bold text-slate-900 mb-4">Jadwal Pengangkutan Sampah Rutin per Dusun</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($stats['schedules'] as $sch)
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-xs font-bold mb-1.5">{{ $sch->day_of_week }} &bull; {{ $sch->time_slot }}</span>
                    <h3 class="font-bold text-slate-900">{{ $sch->area_name }}</h3>
                    <p class="text-xs text-slate-600 mt-1">{{ $sch->waste_type }} &bull; Petugas: {{ $sch->officer_name }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500 md:col-span-2">Belum ada jadwal pengangkutan sampah rutin.</p>
            @endforelse
        </div>
    </div>

    {{-- Status Tindak Lanjut Laporan Warga Terbaru --}}
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
        <h2 class="font-bold text-slate-900 mb-4">Transparansi Penanganan Laporan Lingkungan</h2>
        <div class="space-y-3">
            @forelse($recentReports as $rep)
                @php
                    $badge = match($rep->status) {
                        'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'diproses' => 'bg-amber-50 text-amber-700 border-amber-200',
                        default => 'bg-rose-50 text-rose-700 border-rose-200',
                    };
                @endphp
                <div class="p-4 rounded-xl border border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-bold text-slate-700">{{ $rep->report_number }}</span>
                            <span class="text-xs text-slate-500">{{ $rep->dusun }} &bull; {{ $rep->issue_label }}</span>
                        </div>
                        <div class="font-semibold text-slate-800 text-sm mt-0.5">{{ $rep->location_detail }}</div>
                        @if($rep->staff_notes)
                            <div class="text-xs text-emerald-700 mt-1">Respon Desa: {{ $rep->staff_notes }}</div>
                        @endif
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold border self-start sm:self-center {{ $badge }}">
                        {{ $rep->status_label }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada laporan lingkungan terbaru.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection