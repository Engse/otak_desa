{{--
    Import penduduk - langkah 2: pratinjau + konfirmasi. NIK disamarkan. Server memvalidasi ulang saat konfirmasi.
    $fileName, $parsed (rows, valid, invalid, fatal), $shown (maks 200 baris pertama)
--}}
@extends('layouts.app', ['title' => 'Pratinjau Import'])

@section('content')
    @php $total = count($parsed['rows']); @endphp

    <x-ui.page-header title="Pratinjau Import" :description="'Berkas: '.($fileName ?? 'tanpa nama').'. Periksa hasil validasi sebelum menyimpan.'"
        :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Import Data', route('staff.database.import.form')], ['Pratinjau']]" />

    @include('staff.database._nav')

    @if($parsed['fatal'])
        <x-ui.alert type="error" class="mb-5">{{ $parsed['fatal'] }}</x-ui.alert>
    @endif

    <div class="grid grid-cols-3 gap-4 mb-5 max-w-2xl">
        <x-ui.stat-card :value="$total" label="Baris terbaca" icon="list" color="#1d6fd6" />
        <x-ui.stat-card :value="$parsed['valid']" label="Valid (akan disimpan)" icon="check-circle-2" color="#10b981" />
        <x-ui.stat-card :value="$parsed['invalid']" label="Error (dilewati)" icon="alert-triangle" color="#ef4444" />
    </div>

    <div class="flex flex-wrap items-center gap-3 mb-5">
        @if($parsed['valid'] > 0)
            <x-ui.confirm-form :action="route('staff.database.import.commit')" label="Simpan {{ $parsed['valid'] }} baris valid" icon="database" 
                title="Simpan hasil import?" :message="$parsed['valid'].' penduduk baru akan ditambahkan dengan status “perlu verifikasi”. '.($parsed['invalid'] ? $parsed['invalid'].' baris error akan dilewati. ' : '').'Penyimpanan berjalan dalam satu transaksi dan tercatat di audit log.'" confirmLabel="Ya, simpan" />
        @endif
        <form method="POST" action="{{ route('staff.database.import.cancel') }}">
            @csrf @method('DELETE')
            <button type="submit" class="btn-s btn-s-outline"><i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i> Batalkan &amp; hapus berkas</button>
        </form>
    </div>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Pratinjau baris impor beserta hasil validasi</caption>
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">Baris</th><th scope="col" class="px-4 py-3">Hasil</th><th scope="col" class="px-4 py-3">Nama</th>
                        <th scope="col" class="px-4 py-3">NIK</th><th scope="col" class="px-4 py-3">Tgl lahir</th><th scope="col" class="px-4 py-3">Keluarga</th><th scope="col" class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($shown as $row)
                        <tr class="{{ $row['errors'] ? 'bg-red-50/60 dark:bg-red-900/10' : '' }}">
                            <td class="px-4 py-2.5 tabular-nums text-slate-500">{{ $row['line'] }}</td>
                            <td class="px-4 py-2.5">
                                @if($row['errors'])
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-red-700"><i data-lucide="x-circle" class="w-3.5 h-3.5" aria-hidden="true"></i> Error</span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700"><i data-lucide="check-circle-2" class="w-3.5 h-3.5" aria-hidden="true"></i> Valid</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 font-semibold">{{ $row['data']['name'] ?: '—' }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ \App\Support\ResidentOptions::mask($row['data']['nik']) ?: '—' }}</td>
                            <td class="px-4 py-2.5">{{ $row['data']['birth_date'] ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $row['data']['family_demo_id'] ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs text-red-700">
                                @foreach($row['errors'] as $message)<p>{{ $message }}</p>@endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-ui.empty-state icon="file-x" title="Tidak ada baris untuk ditampilkan" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($total > count($shown))
            <p class="px-4 py-3 text-xs text-slate-500 border-t border-slate-100 dark:border-white/10">Menampilkan {{ count($shown) }} dari {{ $total }} baris pertama. Seluruh baris tetap divalidasi saat disimpan.</p>
        @endif
    </div>
@endsection
