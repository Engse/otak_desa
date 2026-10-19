{{--
    Pemeriksaan Kualitas Data. Temuan dihitung dari database. Ini bahan tinjauan petugas, BUKAN penentu keabsahan data.
    $stats, $incomplete, $duplicates, $mismatches, $noHead, $emptyFamilies, $invalidNiks, $invalidBirthDates
--}}
@extends('layouts.app', ['title' => 'Kualitas Data'])

@section('content')
    @php
        $pct = $stats['residents'] > 0 ? round($stats['complete'] / $stats['residents'] * 100) : 0;
        $th = 'text-left text-xs uppercase tracking-wide text-slate-500';
    @endphp

    <x-ui.page-header title="Pemeriksaan Kualitas Data" description="Temuan otomatis untuk ditinjau petugas. Seluruh data adalah data demo; sebagian kekurangan sengaja ada pada seeder agar fitur ini dapat didemokan."
        :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Kualitas Data']]">
        <x-slot:actions>
            @if(auth()->user()->hasPermission('resident.export'))
                <a href="{{ route('staff.database.kualitas.export') }}"
                   class="btn-s btn-s-outline"
                   title="Unduh seluruh temuan sebagai CSV">
                    <i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i> Ekspor CSV
                </a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.database._nav')

    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <x-ui.stat-card :value="$pct.'%'" label="Data lengkap" icon="check-circle-2" color="#10b981" :href="route('staff.database.penduduk.index', ['quality' => 'complete'])" :hint="$stats['complete'].' dari '.$stats['residents']" />
        <x-ui.stat-card :value="$stats['incomplete']" label="Field wajib kosong" icon="file-warning" color="#f97316" :href="route('staff.database.penduduk.index', ['quality' => 'incomplete'])" />
        <x-ui.stat-card :value="$stats['duplicates']" label="Baris potensi duplikat" icon="copy" color="#ef4444" :href="route('staff.database.penduduk.index', ['quality' => 'duplicate'])" />
        <x-ui.stat-card :value="$stats['needs_verification']" label="Perlu verifikasi" icon="shield-question" color="#f59e0b" :href="route('staff.database.penduduk.index', ['data_status' => 'needs_verification'])" />
        <x-ui.stat-card :value="$stats['invalid_nik']" label="NIK tidak valid" icon="alert-triangle" color="#dc2626" hint="Bukan 16 digit angka" />
        <x-ui.stat-card :value="$stats['invalid_birth_date']" label="Tgl. lahir tidak valid" icon="calendar-x" color="#9333ea" hint="Di luar rentang wajar" />
    </div>

    <div class="space-y-6">

        {{-- Field wajib kosong --}}
        <section class="panel p-5" aria-labelledby="q-incomplete">
            <h3 id="q-incomplete" class="font-display font-bold text-lg">Field wajib kosong ({{ $stats['incomplete'] }})</h3>
            <p class="text-xs text-slate-500 mb-3">Field wajib: {{ implode(', ', \App\Support\ResidentOptions::REQUIRED_FIELDS) }}. Menampilkan hingga 50 penduduk.</p>
            @if($incomplete->isEmpty())
                <x-ui.empty-state icon="check-circle-2" title="Tidak ada data yang kosong" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Penduduk dengan field wajib kosong</caption>
                        <thead class="{{ $th }}"><tr><th scope="col" class="py-2 pr-4">Nama</th><th scope="col" class="py-2 pr-4">ID</th><th scope="col" class="py-2">Field kosong</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach($incomplete as $resident)
                                <tr>
                                    <td class="py-2 pr-4 font-semibold"><a class="text-sky-700 hover:underline" href="{{ route('staff.database.penduduk.show', $resident) }}">{{ $resident->name }}</a></td>
                                    <td class="py-2 pr-4 font-mono text-xs text-slate-500">{{ $resident->demo_id }}</td>
                                    <td class="py-2 text-amber-700">{{ implode(', ', $resident->missingFields()) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- NIK Tidak Valid (DATA SCIENCE) --}}
        <section class="panel p-5" aria-labelledby="q-nik">
            <h3 id="q-nik" class="font-display font-bold text-lg flex items-center gap-2">
                NIK Tidak Valid ({{ $stats['invalid_nik'] }})
                <span class="text-xs font-normal bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full">Data Science</span>
            </h3>
            <p class="text-xs text-slate-500 mb-3">NIK yang valid harus tepat 16 digit angka sesuai format Dukcapil. Data di bawah perlu diperiksa dan diperbarui.</p>
            @if($invalidNiks->isEmpty())
                <x-ui.empty-state icon="check-circle-2" title="Semua NIK berformat valid" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Penduduk dengan NIK tidak valid</caption>
                        <thead class="{{ $th }}"><tr><th scope="col" class="py-2 pr-4">Nama</th><th scope="col" class="py-2 pr-4">ID</th><th scope="col" class="py-2">NIK (disamarkan)</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach($invalidNiks as $resident)
                                <tr>
                                    <td class="py-2 pr-4 font-semibold"><a class="text-sky-700 hover:underline" href="{{ route('staff.database.penduduk.show', $resident) }}">{{ $resident->name }}</a></td>
                                    <td class="py-2 pr-4 font-mono text-xs text-slate-500">{{ $resident->demo_id }}</td>
                                    <td class="py-2 font-mono text-rose-700">{{ $resident->masked_nik }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Tanggal Lahir Tidak Valid (DATA SCIENCE) --}}
        <section class="panel p-5" aria-labelledby="q-bdate">
            <h3 id="q-bdate" class="font-display font-bold text-lg flex items-center gap-2">
                Tanggal Lahir Tidak Masuk Akal ({{ $stats['invalid_birth_date'] }})
                <span class="text-xs font-normal bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full">Data Science</span>
            </h3>
            <p class="text-xs text-slate-500 mb-3">Tanggal lahir yang valid: antara 1 Januari 1900 sampai hari ini. Temuan di bawah kemungkinan salah input.</p>
            @if($invalidBirthDates->isEmpty())
                <x-ui.empty-state icon="check-circle-2" title="Semua tanggal lahir dalam rentang wajar" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Penduduk dengan tanggal lahir tidak valid</caption>
                        <thead class="{{ $th }}"><tr><th scope="col" class="py-2 pr-4">Nama</th><th scope="col" class="py-2 pr-4">ID</th><th scope="col" class="py-2 pr-4">Tanggal Lahir</th><th scope="col" class="py-2">Umur Terhitung</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach($invalidBirthDates as $resident)
                                <tr>
                                    <td class="py-2 pr-4 font-semibold"><a class="text-sky-700 hover:underline" href="{{ route('staff.database.penduduk.show', $resident) }}">{{ $resident->name }}</a></td>
                                    <td class="py-2 pr-4 font-mono text-xs text-slate-500">{{ $resident->demo_id }}</td>
                                    <td class="py-2 pr-4 text-purple-700 font-mono">{{ $resident->birth_date?->format('d-m-Y') ?? '—' }}</td>
                                    <td class="py-2 text-purple-700">{{ $resident->age !== null ? $resident->age.' tahun' : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Potensi Duplikat --}}
        <section class="panel p-5" aria-labelledby="q-dup">
            <h3 id="q-dup" class="font-display font-bold text-lg">Potensi duplikat ({{ count($duplicates) }} kelompok)</h3>
            <p class="text-xs text-slate-500 mb-3">Nama (tanpa beda huruf besar/kecil), tanggal lahir, dan jenis kelamin sama. Perlu ditinjau manual; bisa saja orang yang berbeda.</p>
            @forelse($duplicates as $group)
                <div class="rounded-xl border border-slate-200 dark:border-white/10 p-3 mb-3">
                    <p class="font-semibold text-sm">{{ $group['name'] }} · {{ $group['gender'] }} · lahir {{ $group['birth_date'] }}</p>
                    <ul class="mt-1 text-sm space-y-0.5">
                        @foreach($group['members'] as $member)
                            <li><a class="text-sky-700 hover:underline" href="{{ route('staff.database.penduduk.show', $member) }}">{{ $member->demo_id }}</a>
                                <span class="text-slate-500">— {{ $member->family?->demo_id ?? 'tanpa KK' }}, RW {{ $member->rw }}/RT {{ $member->rt }}, {{ $member->family_relation ?? '—' }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <x-ui.empty-state icon="check-circle-2" title="Tidak ada potensi duplikat" />
            @endforelse
        </section>

        <div class="grid lg:grid-cols-2 gap-6">
            <section class="panel p-5" aria-labelledby="q-mismatch">
                <h3 id="q-mismatch" class="font-display font-bold text-lg">RT/RW tidak sesuai KK ({{ $stats['region_mismatch'] }})</h3>
                <ul class="mt-3 text-sm divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($mismatches as $resident)
                        <li class="py-2"><a class="font-semibold text-sky-700 hover:underline" href="{{ route('staff.database.penduduk.show', $resident) }}">{{ $resident->name }}</a>
                            <span class="text-slate-500">RW {{ $resident->rw }}/RT {{ $resident->rt }} ≠ KK {{ $resident->family?->demo_id }} (RW {{ $resident->family?->rw }}/RT {{ $resident->family?->rt }})</span></li>
                    @empty
                        <li class="py-6 text-center text-slate-400">Tidak ada temuan.</li>
                    @endforelse
                </ul>
            </section>

            <section class="panel p-5" aria-labelledby="q-nohead">
                <h3 id="q-nohead" class="font-display font-bold text-lg">KK tanpa kepala keluarga ({{ $stats['families_without_head'] }})</h3>
                <ul class="mt-3 text-sm divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($noHead as $family)
                        <li class="py-2"><a class="font-semibold text-sky-700 hover:underline" href="{{ route('staff.database.keluarga.show', $family) }}">{{ $family->demo_id }}</a>
                            <span class="text-slate-500">{{ $family->head_name }} · {{ $family->residents_count }} anggota</span></li>
                    @empty
                        <li class="py-6 text-center text-slate-400">Tidak ada temuan.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <section class="panel p-5" aria-labelledby="q-empty">
            <h3 id="q-empty" class="font-display font-bold text-lg">KK tanpa anggota ({{ $stats['families_without_members'] }})</h3>
            <ul class="mt-3 text-sm divide-y divide-slate-100 dark:divide-white/10">
                @forelse($emptyFamilies as $family)
                    <li class="py-2"><a class="font-semibold text-sky-700 hover:underline" href="{{ route('staff.database.keluarga.show', $family) }}">{{ $family->demo_id }}</a> <span class="text-slate-500">{{ $family->head_name }}</span></li>
                @empty
                    <li class="py-6 text-center text-slate-400">Tidak ada temuan.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
