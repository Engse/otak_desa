{{--
    Daftar penduduk. Pencarian, filter, urutan, dan halaman dijalankan di DATABASE (query string -> Resident::filter).
    NIK/No. KK TIDAK ditampilkan di tabel umum; pengenal yang dipakai adalah ID demo (DEMO-PEND-xxxx).
    $residents (paginator), $filters, $sort, $dir, $dusunOptions, $rwOptions, $rtOptions, $activeFilters
--}}
@extends('layouts.app', ['title' => 'Data Penduduk'])

@section('content')
    @php
        $u = auth()->user();
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $val = fn (string $k) => is_string($filters[$k] ?? null) ? $filters[$k] : '';
        $exportQuery = array_filter($filters, fn ($v) => is_string($v) && $v !== '');
        $archivedView = $val('status') === 'archived';
    @endphp

    <x-ui.page-header title="Data Penduduk" description="Cari, saring, dan kelola data penduduk (data demo). Daftar ini tidak menampilkan NIK utuh."
        :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Data Penduduk']]">
        <x-slot:actions>
            @if($u->hasPermission('resident.export'))
                <a href="{{ route('staff.database.penduduk.export', $exportQuery) }}" class="btn-s btn-s-outline"
                   title="Mengekspor {{ number_format($residents->total(), 0, ',', '.') }} baris sesuai filter saat ini (tanpa NIK/No. KK)">
                    <i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i> Ekspor hasil filter
                </a>
            @endif
            @if($u->hasPermission('resident.create'))
                <a href="{{ route('staff.database.penduduk.create') }}" class="btn-s btn-s-primary"><i data-lucide="user-plus" class="w-4 h-4" aria-hidden="true"></i> Tambah Penduduk</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.database._nav')

    <form method="GET" action="{{ route('staff.database.penduduk.index') }}" class="panel p-4 mb-5" aria-label="Filter data penduduk">
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="sm:col-span-2">
                <label for="f-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari nama atau ID penduduk</label>
                <input id="f-q" type="search" name="q" value="{{ $val('q') }}" placeholder="mis. Budi atau DEMO-PEND-0012" class="{{ $field }}">
            </div>
            <div>
                <label for="f-dusun" class="block text-xs font-semibold text-slate-500 mb-1">Dusun</label>
                <select id="f-dusun" name="dusun" class="{{ $field }}">
                    <option value="">Semua dusun</option>
                    @foreach($dusunOptions as $d)<option value="{{ $d }}" @selected($val('dusun') === $d)>{{ $d }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="f-rw" class="block text-xs font-semibold text-slate-500 mb-1">RW</label>
                    <select id="f-rw" name="rw" class="{{ $field }}">
                        <option value="">Semua</option>
                        @foreach($rwOptions as $o)<option value="{{ $o }}" @selected($val('rw') === (string) $o)>{{ $o }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="f-rt" class="block text-xs font-semibold text-slate-500 mb-1">RT</label>
                    <select id="f-rt" name="rt" class="{{ $field }}">
                        <option value="">Semua</option>
                        @foreach($rtOptions as $o)<option value="{{ $o }}" @selected($val('rt') === (string) $o)>{{ $o }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="f-gender" class="block text-xs font-semibold text-slate-500 mb-1">Jenis kelamin</label>
                <select id="f-gender" name="gender" class="{{ $field }}">
                    <option value="">Semua</option>
                    @foreach(\App\Support\ResidentOptions::GENDERS as $code => $label)<option value="{{ $code }}" @selected($val('gender') === $code)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="f-age" class="block text-xs font-semibold text-slate-500 mb-1">Kelompok umur</label>
                <select id="f-age" name="age_group" class="{{ $field }}">
                    <option value="">Semua umur</option>
                    @foreach(\App\Support\ResidentOptions::AGE_GROUPS as $code => $g)<option value="{{ $code }}" @selected($val('age_group') === $code)>{{ $g[0] }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="f-ds" class="block text-xs font-semibold text-slate-500 mb-1">Status data</label>
                <select id="f-ds" name="data_status" class="{{ $field }}">
                    <option value="">Semua status</option>
                    @foreach(\App\Support\ResidentOptions::DATA_STATUSES as $code => $label)<option value="{{ $code }}" @selected($val('data_status') === $code)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="f-quality" class="block text-xs font-semibold text-slate-500 mb-1">Kualitas data</label>
                <select id="f-quality" name="quality" class="{{ $field }}">
                    <option value="">Semua</option>
                    <option value="complete" @selected($val('quality') === 'complete')>Data lengkap</option>
                    <option value="incomplete" @selected($val('quality') === 'incomplete')>Field wajib kosong</option>
                    <option value="duplicate" @selected($val('quality') === 'duplicate')>Potensi duplikat</option>
                </select>
            </div>
            <div>
                <label for="f-status" class="block text-xs font-semibold text-slate-500 mb-1">Keberadaan</label>
                <select id="f-status" name="status" class="{{ $field }}">
                    <option value="" @selected($val('status') === '')>Aktif saja</option>
                    <option value="archived" @selected($val('status') === 'archived')>Diarsipkan</option>
                    <option value="all" @selected($val('status') === 'all')>Aktif + diarsipkan</option>
                </select>
            </div>
            <div>
                <label for="f-from" class="block text-xs font-semibold text-slate-500 mb-1">Diperbarui dari</label>
                <input id="f-from" type="date" name="updated_from" value="{{ $val('updated_from') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="f-to" class="block text-xs font-semibold text-slate-500 mb-1">Diperbarui sampai</label>
                <input id="f-to" type="date" name="updated_to" value="{{ $val('updated_to') }}" class="{{ $field }}">
            </div>
        </div>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <div class="flex flex-wrap items-center gap-2 mt-4">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i> Terapkan</button>
            <a href="{{ route('staff.database.penduduk.index') }}" class="btn-s btn-s-outline"><i data-lucide="rotate-ccw" class="w-4 h-4" aria-hidden="true"></i> Reset filter</a>
            <p class="text-sm text-slate-500 ml-auto" role="status">
                {{ number_format($residents->total(), 0, ',', '.') }} penduduk ditemukan @if($activeFilters) · {{ $activeFilters }} filter aktif @endif
            </p>
        </div>
    </form>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Daftar penduduk (data demo)</caption>
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 w-12">No</th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="name" label="Nama" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="demo_id" label="ID Penduduk" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="gender" label="JK" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="birth_date" label="Umur" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="dusun" label="Dusun" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3">RT/RW</th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="data_status" label="Status data" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="updated_at" label="Diperbarui" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($residents as $resident)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5 {{ $resident->is_active ? '' : 'opacity-70' }}">
                            <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $residents->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-semibold">
                                <a href="{{ route('staff.database.penduduk.show', $resident) }}" class="text-sky-700 hover:underline">{{ $resident->name }}</a>
                                @unless($resident->is_active)<span class="ml-1"><x-ui.status-badge status="archived" /></span>@endunless
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $resident->demo_id }}</td>
                            <td class="px-4 py-3">{{ $resident->gender }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $resident->age !== null ? $resident->age.' th' : '—' }}</td>
                            <td class="px-4 py-3">{{ $resident->dusun ?? '—' }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $resident->rt }}/{{ $resident->rw }}</td>
                            <td class="px-4 py-3"><x-ui.status-badge :status="'data_'.$resident->data_status" /></td>
                            <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $resident->updated_at?->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                    <a href="{{ route('staff.database.penduduk.show', $resident) }}" class="btn-s btn-s-outline" aria-label="Detail {{ $resident->name }}"><i data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i></a>
                                    <a href="{{ route('staff.database.penduduk.show', ['resident' => $resident, 'tab' => 'perubahan']) }}" class="btn-s btn-s-outline" aria-label="Riwayat {{ $resident->name }}"><i data-lucide="history" class="w-4 h-4" aria-hidden="true"></i></a>
                                    @if($resident->is_active && $u->hasPermission('resident.edit'))
                                        <a href="{{ route('staff.database.penduduk.edit', $resident) }}" class="btn-s btn-s-outline" aria-label="Edit {{ $resident->name }}"><i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i></a>
                                    @endif
                                    @if($u->hasPermission('resident.delete'))
                                        @if($resident->is_active)
                                            <x-ui.confirm-form :action="route('staff.database.penduduk.archive', $resident)" method="PATCH" label="Arsipkan" icon="archive" danger reason
                                                title="Arsipkan penduduk?" :message="'Penduduk '.$resident->name.' ('.$resident->demo_id.') tidak akan ikut statistik dan daftar aktif. Data tetap tersimpan dan dapat dipulihkan.'" confirmLabel="Ya, arsipkan" />
                                        @else
                                            <x-ui.confirm-form :action="route('staff.database.penduduk.restore', $resident)" method="PATCH" label="Pulihkan" icon="undo-2"
                                                title="Pulihkan penduduk?" :message="'Kembalikan '.$resident->name.' ke daftar penduduk aktif?'" confirmLabel="Ya, pulihkan" />
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10">
                            <x-ui.empty-state icon="search-x" title="Tidak ada penduduk yang cocok" description="Ubah kata kunci atau reset filter untuk melihat seluruh data.">
                                <x-slot:action><a href="{{ route('staff.database.penduduk.index') }}" class="btn-s btn-s-outline">Reset filter</a></x-slot:action>
                            </x-ui.empty-state>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($residents->hasPages())
            <div class="px-4 py-4 border-t border-slate-100 dark:border-white/10">{{ $residents->links() }}</div>
        @endif
    </div>
@endsection
