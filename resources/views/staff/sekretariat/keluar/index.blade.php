{{-- Surat keluar: ringkasan per status persetujuan, pencarian & filter di DATABASE, tabel. $letters, $filters, $counts (approval_status => jumlah) --}}
@extends('layouts.app', ['title' => 'Surat Keluar'])

@section('content')
    @php
        $u = auth()->user();
        $val = fn (string $k) => is_string($filters[$k] ?? null) ? $filters[$k] : '';
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $n = fn (string $k) => (int) ($counts[$k] ?? 0);
    @endphp

    <x-ui.page-header title="Surat Keluar" description="Draf, persetujuan, penomoran otomatis, dan pengiriman surat keluar."
        :breadcrumbs="[['Sekretariat'], ['Surat Keluar']]">
        <x-slot:actions>
            @if($u->hasPermission('mail.manage'))
                <a href="{{ route('staff.sekretariat.keluar.create') }}" class="btn-s btn-s-primary"><i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i> Buat Surat Keluar</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.sekretariat._nav')

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-ui.stat-card :value="$counts->sum()" label="Semua surat keluar" icon="send" color="#1d6fd6" :href="route('staff.sekretariat.keluar.index')" />
        <x-ui.stat-card :value="$n('draft')" label="Draft" icon="file-pen" color="#64748b" :href="route('staff.sekretariat.keluar.index', ['approval' => 'draft'])" />
        <x-ui.stat-card :value="$n('submitted')" label="Menunggu persetujuan" icon="hourglass" color="#f59e0b" :href="route('staff.sekretariat.keluar.index', ['approval' => 'submitted'])" />
        <x-ui.stat-card :value="$n('approved')" label="Disetujui" icon="badge-check" color="#10b981" :href="route('staff.sekretariat.keluar.index', ['approval' => 'approved'])" />
    </div>

    <form method="GET" action="{{ route('staff.sekretariat.keluar.index') }}" class="panel p-4 mb-5" aria-label="Pencarian surat keluar">
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label for="o-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari nomor surat, tujuan, atau perihal</label>
                <input id="o-q" type="search" name="q" value="{{ $val('q') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="o-ap" class="block text-xs font-semibold text-slate-500 mb-1">Persetujuan</label>
                <select id="o-ap" name="approval" class="{{ $field }}">
                    <option value="">Semua</option>
                    @foreach(\App\Models\OutgoingLetter::APPROVAL as $code => $text)<option value="{{ $code }}" @selected($val('approval') === $code)>{{ $text }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="o-dl" class="block text-xs font-semibold text-slate-500 mb-1">Pengiriman</label>
                <select id="o-dl" name="delivery" class="{{ $field }}">
                    <option value="">Semua</option>
                    @foreach(\App\Models\OutgoingLetter::DELIVERY as $code => $text)<option value="{{ $code }}" @selected($val('delivery') === $code)>{{ $text }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="o-from" class="block text-xs font-semibold text-slate-500 mb-1">Dari</label>
                    <input id="o-from" type="date" name="from" value="{{ $val('from') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="o-to" class="block text-xs font-semibold text-slate-500 mb-1">Sampai</label>
                    <input id="o-to" type="date" name="to" value="{{ $val('to') }}" class="{{ $field }}">
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 mt-4">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i> Terapkan</button>
            <a href="{{ route('staff.sekretariat.keluar.index') }}" class="btn-s btn-s-outline"><i data-lucide="rotate-ccw" class="w-4 h-4" aria-hidden="true"></i> Reset</a>
            <p class="text-sm text-slate-500 ml-auto" role="status">{{ number_format($letters->total(), 0, ',', '.') }} surat ditemukan</p>
        </div>
    </form>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Daftar surat keluar</caption>
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">No. surat</th><th scope="col" class="px-4 py-3">Tujuan</th><th scope="col" class="px-4 py-3">Perihal</th>
                        <th scope="col" class="px-4 py-3">Tanggal</th><th scope="col" class="px-4 py-3">Pembuat</th><th scope="col" class="px-4 py-3">Persetujuan</th>
                        <th scope="col" class="px-4 py-3">Pengiriman</th><th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($letters as $letter)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                            <td class="px-4 py-3 font-mono text-xs font-semibold"><a class="text-sky-700 hover:underline" href="{{ route('staff.sekretariat.keluar.show', $letter) }}">{{ $letter->letter_number ?? 'Belum bernomor' }}</a></td>
                            <td class="px-4 py-3">{{ $letter->destination }}</td>
                            <td class="px-4 py-3 max-w-xs"><p class="font-semibold truncate">{{ $letter->subject }}</p></td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $letter->letter_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ $letter->creator?->name ?? '—' }}</td>
                            <td class="px-4 py-3"><x-ui.status-badge :status="'mail_'.$letter->approval_status" /></td>
                            <td class="px-4 py-3"><x-ui.status-badge :status="'mail_'.$letter->delivery_status" /></td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('staff.sekretariat.keluar.show', $letter) }}" class="btn-s btn-s-outline" aria-label="Detail surat keluar {{ $letter->letter_number ?? '#'.$letter->id }}"><i data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i> Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8">
                            <x-ui.empty-state icon="send" title="Tidak ada surat keluar yang cocok" description="Ubah pencarian/filter, atau buat surat keluar baru.">
                                <x-slot:action><a href="{{ route('staff.sekretariat.keluar.index') }}" class="btn-s btn-s-outline">Reset filter</a></x-slot:action>
                            </x-ui.empty-state>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($letters->hasPages())<div class="px-4 py-4 border-t border-slate-100 dark:border-white/10">{{ $letters->links() }}</div>@endif
    </div>
@endsection
