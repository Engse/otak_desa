{{--
    Database Desa - ringkasan. SEMUA angka berasal dari database (DataQualityService); setiap kartu
    membuka daftar penduduk dengan filter yang sesuai. Seluruh data = DATA DEMO.
    $stats, $regions, $recent (Resident), $activity (AuditLog)
--}}
@extends('layouts.app', ['title' => 'Database Desa'])

@section('content')
    @php
        $u = auth()->user();
        $pct = $stats['residents'] > 0 ? round($stats['complete'] / $stats['residents'] * 100) : 0;
        $list = fn (array $q = []) => route('staff.database.penduduk.index', $q);
    @endphp

    <x-ui.page-header title="Database Desa" description="Ringkasan data penduduk dan keluarga Desa Penambangan. Klik kartu untuk membuka daftar dengan filter yang sesuai."
        :breadcrumbs="[['Database Desa']]">
        <x-slot:actions>
            @if($u->hasPermission('resident.create'))
                <a href="{{ route('staff.database.penduduk.create') }}" class="btn-s btn-s-primary"><i data-lucide="user-plus" class="w-4 h-4" aria-hidden="true"></i> Tambah Penduduk</a>
                <a href="{{ route('staff.database.keluarga.create') }}" class="btn-s btn-s-outline"><i data-lucide="home" class="w-4 h-4" aria-hidden="true"></i> Tambah Keluarga</a>
            @endif
            @if($u->hasPermission('resident.export'))
                <a href="{{ route('staff.database.penduduk.export') }}" class="btn-s btn-s-outline"><i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i> Ekspor CSV</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.database._nav')

    <x-ui.alert type="info" class="mb-6">
        <strong>Data demonstrasi.</strong> Seluruh data penduduk, keluarga, dan pengenal (DEMO-PEND-…, DEMO-KK-…) pada modul ini adalah data contoh,
        bukan data kependudukan resmi. Daftar umum tidak menampilkan NIK/No. KK utuh.
    </x-ui.alert>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <x-ui.stat-card :value="number_format($stats['residents'], 0, ',', '.')" label="Penduduk aktif" icon="users" color="#1d6fd6" :href="$list()" />
        <x-ui.stat-card :value="number_format($stats['families'], 0, ',', '.')" label="Kartu Keluarga" icon="home" color="#0284c7" :href="route('staff.database.keluarga.index')" />
        <x-ui.stat-card :value="$stats['dusun']" label="Dusun" icon="map" color="#0f766e" :href="route('staff.database.index').'#wilayah'" />
        <x-ui.stat-card :value="$stats['rtrw']" label="Kombinasi RW/RT" icon="map-pin" color="#334155" :href="route('staff.database.index').'#wilayah'" />
        <x-ui.stat-card :value="$stats['recent']" label="Diperbarui 7 hari terakhir" icon="clock" color="#0ea5e9" :href="$list(['updated_from' => now()->subDays(7)->toDateString()])" />
        <x-ui.stat-card :value="$stats['complete']" label="Data lengkap" icon="check-circle-2" color="#10b981" :href="$list(['quality' => 'complete'])" :hint="$pct.'% dari penduduk aktif'" />
        <x-ui.stat-card :value="$stats['needs_verification']" label="Perlu verifikasi" icon="shield-question" color="#f59e0b" :href="$list(['data_status' => 'needs_verification'])" />
        <x-ui.stat-card :value="$stats['incomplete']" label="Field wajib kosong" icon="file-warning" color="#f97316" :href="$list(['quality' => 'incomplete'])" />
        <x-ui.stat-card :value="$stats['duplicates']" label="Potensi duplikat" icon="copy" color="#ef4444" :href="$list(['quality' => 'duplicate'])" hint="baris yang terlibat" />
        <x-ui.stat-card :value="$stats['archived']" label="Diarsipkan" icon="archive" color="#64748b" :href="$list(['status' => 'archived'])" />
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <section id="wilayah" class="panel p-5" aria-labelledby="wilayah-title">
                <h3 id="wilayah-title" class="font-display font-semibold text-base mb-1">Wilayah</h3>
                <p class="text-sm text-slate-500 mb-4">Sebaran penduduk aktif dan keluarga per dusun (dihitung dari database).</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr><th scope="col" class="py-2 pr-4">Dusun</th><th scope="col" class="py-2 pr-4 text-right">Penduduk</th><th scope="col" class="py-2 pr-4 text-right">KK</th><th scope="col" class="py-2 text-right">RW/RT</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse($regions as $region)
                                <tr>
                                    <td class="py-2.5 pr-4"><a class="font-semibold text-sky-700 hover:underline" href="{{ $list(['dusun' => $region['dusun']]) }}">{{ $region['dusun'] }}</a></td>
                                    <td class="py-2.5 pr-4 text-right tabular-nums">{{ number_format($region['residents'], 0, ',', '.') }}</td>
                                    <td class="py-2.5 pr-4 text-right tabular-nums">{{ number_format($region['families'], 0, ',', '.') }}</td>
                                    <td class="py-2.5 text-right tabular-nums">{{ $region['rtrw'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4"><x-ui.empty-state icon="map" title="Belum ada data wilayah" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel p-5" aria-labelledby="recent-title">
                <h3 id="recent-title" class="font-display font-semibold text-base mb-4">Data terbaru diperbarui</h3>
                <ul class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($recent as $resident)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('staff.database.penduduk.show', $resident) }}" class="font-semibold text-sky-700 hover:underline truncate block">{{ $resident->name }}</a>
                                <p class="text-xs text-slate-500">{{ $resident->demo_id }} · {{ $resident->dusun }} RW {{ $resident->rw }}/RT {{ $resident->rt }}</p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <x-ui.status-badge :status="'data_'.$resident->data_status" />
                                <p class="text-xs text-slate-400 mt-1">{{ $resident->updated_at?->diffForHumans() }}</p>
                            </div>
                        </li>
                    @empty
                        <li><x-ui.empty-state icon="users" title="Belum ada data penduduk" /></li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="panel p-5" aria-labelledby="quality-title">
                <h3 id="quality-title" class="font-display font-semibold text-base mb-3">Kelengkapan data</h3>
                <div class="h-2.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase data lengkap">
                    <div class="h-full rounded-full bg-emerald-600" style="width: {{ $pct }}%"></div>
                </div>
                <p class="text-sm mt-2 tabular-nums"><strong>{{ $pct }}%</strong> penduduk aktif berdata lengkap ({{ $stats['complete'] }} dari {{ $stats['residents'] }}).</p>
                <ul class="mt-4 text-sm space-y-1.5 tabular-nums">
                    <li class="flex justify-between"><span>KK tanpa kepala keluarga</span><strong>{{ $stats['families_without_head'] }}</strong></li>
                    <li class="flex justify-between"><span>KK tanpa anggota</span><strong>{{ $stats['families_without_members'] }}</strong></li>
                    <li class="flex justify-between"><span>RT/RW tidak sesuai KK</span><strong>{{ $stats['region_mismatch'] }}</strong></li>
                </ul>
                <a href="{{ route('staff.database.kualitas') }}" class="btn-s btn-s-outline mt-4 w-full justify-center"><i data-lucide="clipboard-check" class="w-4 h-4" aria-hidden="true"></i> Buka pemeriksaan kualitas data</a>
            </section>

            <section class="panel p-5" aria-labelledby="activity-title">
                <h3 id="activity-title" class="font-display font-semibold text-base mb-1">Aktivitas perubahan data</h3>
                <p class="text-xs text-slate-500 mb-3">Dari audit log. Hanya mencatat perubahan yang dilakukan melalui aplikasi ini.</p>
                <ul class="space-y-3">
                    @forelse($activity as $log)
                        <li class="text-sm">
                            <p class="font-medium">{{ $log->description }}</p>
                            <p class="text-xs text-slate-400">{{ $log->user_name ?? 'Sistem' }} · {{ $log->created_at->diffForHumans() }}</p>
                        </li>
                    @empty
                        <li class="text-sm text-slate-400">Belum ada perubahan data yang tercatat.</li>
                    @endforelse
                </ul>
                <a href="{{ route('staff.database.riwayat') }}" class="text-sm font-semibold text-sky-700 hover:underline mt-3 inline-block">Lihat semua riwayat</a>
            </section>
        </aside>
    </div>
@endsection
