{{-- Daftar keluarga (KK demo). Filter & urutan di DATABASE. No. KK disamarkan di tabel. $families (paginator), $filters, $sort, $dir, *Options --}}
@extends('layouts.app', ['title' => 'Data Keluarga'])

@section('content')
    @php
        $u = auth()->user();
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $val = fn (string $k) => is_string($filters[$k] ?? null) ? $filters[$k] : '';
    @endphp

    <x-ui.page-header title="Data Keluarga" description="Daftar Kartu Keluarga demo beserta jumlah anggota aktif."
        :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Data Keluarga']]">
        <x-slot:actions>
            @if($u->hasPermission('resident.create'))
                <a href="{{ route('staff.database.keluarga.create') }}" class="btn-s btn-s-primary"><i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i> Tambah Keluarga</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.database._nav')

    <form method="GET" action="{{ route('staff.database.keluarga.index') }}" class="panel p-4 mb-5" aria-label="Filter data keluarga">
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label for="k-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari kepala keluarga atau ID KK</label>
                <input id="k-q" type="search" name="q" value="{{ $val('q') }}" placeholder="mis. Santoso atau DEMO-KK-0003" class="{{ $field }}">
            </div>
            <div>
                <label for="k-dusun" class="block text-xs font-semibold text-slate-500 mb-1">Dusun</label>
                <select id="k-dusun" name="dusun" class="{{ $field }}">
                    <option value="">Semua</option>
                    @foreach($dusunOptions as $d)<option value="{{ $d }}" @selected($val('dusun') === $d)>{{ $d }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="k-rw" class="block text-xs font-semibold text-slate-500 mb-1">RW</label>
                <select id="k-rw" name="rw" class="{{ $field }}">
                    <option value="">Semua</option>
                    @foreach($rwOptions as $o)<option value="{{ $o }}" @selected($val('rw') === (string) $o)>{{ $o }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="k-rt" class="block text-xs font-semibold text-slate-500 mb-1">RT</label>
                <select id="k-rt" name="rt" class="{{ $field }}">
                    <option value="">Semua</option>
                    @foreach($rtOptions as $o)<option value="{{ $o }}" @selected($val('rt') === (string) $o)>{{ $o }}</option>@endforeach
                </select>
            </div>
        </div>
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">
        <div class="flex flex-wrap items-center gap-2 mt-4">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i> Terapkan</button>
            <a href="{{ route('staff.database.keluarga.index') }}" class="btn-s btn-s-outline"><i data-lucide="rotate-ccw" class="w-4 h-4" aria-hidden="true"></i> Reset filter</a>
            <p class="text-sm text-slate-500 ml-auto" role="status">{{ number_format($families->total(), 0, ',', '.') }} keluarga ditemukan</p>
        </div>
    </form>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Daftar keluarga (data demo)</caption>
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3 w-12">No</th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="demo_id" label="ID KK" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="head_name" label="Kepala keluarga" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3">No. KK</th>
                        <th scope="col" class="px-4 py-3"><x-ui.sort-link column="dusun" label="Dusun" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3">RW/RT</th>
                        <th scope="col" class="px-4 py-3 text-right"><x-ui.sort-link column="members_count" label="Anggota" :sort="$sort" :dir="$dir" /></th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($families as $family)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                            <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $families->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-mono text-xs"><a href="{{ route('staff.database.keluarga.show', $family) }}" class="text-sky-700 hover:underline">{{ $family->demo_id }}</a></td>
                            <td class="px-4 py-3 font-semibold">{{ $family->head_name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $family->masked_no_kk }}</td>
                            <td class="px-4 py-3">{{ $family->dusun ?? '—' }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $family->rw }}/{{ $family->rt }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $family->members_count }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('staff.database.keluarga.show', $family) }}" class="btn-s btn-s-outline" aria-label="Detail {{ $family->demo_id }}"><i data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i></a>
                                    @if($u->hasPermission('resident.edit'))
                                        <a href="{{ route('staff.database.keluarga.edit', $family) }}" class="btn-s btn-s-outline" aria-label="Ubah {{ $family->demo_id }}"><i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">
                            <x-ui.empty-state icon="search-x" title="Tidak ada keluarga yang cocok" description="Ubah kata kunci atau reset filter.">
                                <x-slot:action><a href="{{ route('staff.database.keluarga.index') }}" class="btn-s btn-s-outline">Reset filter</a></x-slot:action>
                            </x-ui.empty-state>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($families->hasPages())
            <div class="px-4 py-4 border-t border-slate-100 dark:border-white/10">{{ $families->links() }}</div>
        @endif
    </div>
@endsection
