@extends('layouts.app')

@section('title', 'Detail Lahan ' . $land->land_code)

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('staff.pertanian.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 hover:underline mb-2">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Daftar Lahan
            </a>
            <h1 class="text-2xl font-bold text-slate-900">{{ $land->land_code }} &mdash; {{ $land->commodity_name }}</h1>
            <p class="text-sm text-slate-500">Pemilik: {{ $land->owner_name }} &bull; {{ $land->dusun }} ({{ $land->farmerGroup?->name ?? 'Mandiri' }})</p>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Kolom Kiri: Profil Lahan & Update Status --}}
        <div class="space-y-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-3 text-sm font-normal">
                <h2 class="text-base font-semibold text-slate-800 border-b border-slate-100 pb-2.5">Informasi Petak Lahan</h2>
                <div class="flex justify-between"><span class="text-slate-500">Luas Lahan</span><span class="font-semibold tabular-nums">{{ number_format($land->area_hectares, 2, ',', '.') }} Ha</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Varietas Bibit</span><span class="font-semibold">{{ $land->seed_variety ?: '-' }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Tanggal Tanam</span><span class="font-semibold tabular-nums">{{ $land->planting_date->translatedFormat('d M Y') }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Estimasi Panen</span><span class="font-semibold text-emerald-700 tabular-nums">{{ $land->estimated_harvest_date->translatedFormat('d M Y') }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">Irigasi</span><span class="font-semibold">{{ $land->irrigation_type }}</span></div>
                @if($land->notes)
                    <div class="pt-2 border-t border-slate-100 text-xs text-slate-600">{{ $land->notes }}</div>
                @endif
            </div>

            @if(auth()->user()?->hasPermission('agriculture.manage'))
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-800 mb-3">Perbarui Status Tanaman</h2>
                    <form method="POST" action="{{ route('staff.pertanian.lahan.status', $land) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Kondisi Saat Ini</label>
                            <select name="plant_status" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                                @foreach($statuses as $k => $v)
                                    <option value="{{ $k }}" @selected($land->plant_status === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Revisi Estimasi Panen</label>
                            <input type="date" name="estimated_harvest_date" value="{{ $land->estimated_harvest_date->toDateString() }}" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan Pemantauan</label>
                            <textarea name="notes" rows="2" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">{{ $land->notes }}</textarea>
                        </div>
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-700">Simpan Status</button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Kolom Kanan: Form & Riwayat Log Pemupukan / Irigasi / Hama --}}
        <div class="lg:col-span-2 space-y-6">
            @if(auth()->user()?->hasPermission('agriculture.manage'))
                <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-800 mb-3">Catat Log Aktivitas Pertanian</h2>
                    <form method="POST" action="{{ route('staff.pertanian.lahan.log.store', $land) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Aktivitas *</label>
                            <select name="activity_type" required class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                                @foreach($activityTypes as $k => $v)
                                    <option value="{{ $k }}">{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Kegiatan *</label>
                            <input type="date" name="activity_date" value="{{ now()->toDateString() }}" required class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Pupuk / Obat / Sarana yang Digunakan</label>
                            <input type="text" name="material_used" placeholder="Mis: Pupuk Urea 50kg / Pestisida Nabati" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Estimasi Biaya (Rp)</label>
                            <input type="number" name="cost" min="0" placeholder="0" class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Keterangan Tambahan</label>
                            <input type="text" name="notes" placeholder="Catatan hasil penyemprotan atau kondisi debit air..." class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200">
                        </div>
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">+ Simpan Log Aktivitas</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-800 mb-4">Riwayat Perawatan &amp; Aktivitas Lahan</h2>
                <div class="space-y-3">
                    @forelse($land->logs as $log)
                        <div class="p-4 rounded-lg border border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-xs font-semibold">{{ $log->activity_label }}</span>
                                    <span class="text-xs font-medium text-slate-500 tabular-nums">{{ $log->activity_date->translatedFormat('d M Y') }}</span>
                                </div>
                                <p class="text-sm font-medium text-slate-800 mt-1">{{ $log->material_used ?: 'Tanpa sarana khusus' }}</p>
                                @if($log->notes)
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $log->notes }}</p>
                                @endif
                            </div>
                            <div class="text-left sm:text-right shrink-0">
                                @if($log->cost > 0)
                                    <div class="text-xs font-semibold text-slate-700 tabular-nums">Rp {{ number_format($log->cost, 0, ',', '.') }}</div>
                                @endif
                                <div class="text-xs font-medium text-slate-400">Dicatat: {{ $log->recorder?->name ?? 'Sistem' }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 text-center py-6">Belum ada riwayat perawatan tercatat pada lahan ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection