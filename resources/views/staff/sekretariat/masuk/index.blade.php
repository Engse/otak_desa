{{--
    Surat masuk: kartu ringkasan, tab status (dengan jumlah), pencarian & filter di DATABASE, tabel, paginasi.
    $letters (paginator), $filters, $counts (status => jumlah)
--}}
@extends('layouts.app', ['title' => 'Surat Masuk'])

@section('content')
    @php
        $u = auth()->user();
        $val = fn (string $k) => is_string($filters[$k] ?? null) ? $filters[$k] : '';
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $count = fn (string ...$s) => collect($s)->sum(fn ($k) => (int) ($counts[$k] ?? 0));
        $current = $val('status');
        $tabs = [
            '' => ['Semua', $counts->sum()],
            'open' => ['Perlu tindak lanjut', $count('new', 'pending_disposition', 'in_progress')],
            'new' => ['Baru diterima', $count('new')],
            'pending_disposition' => ['Menunggu disposisi', $count('pending_disposition')],
            'in_progress' => ['Diproses', $count('in_progress')],
            'done' => ['Selesai', $count('done')],
            'archived' => ['Diarsipkan', $count('archived')],
        ];
        $tabUrl = fn (string $status) => route('staff.sekretariat.masuk.index', array_filter(array_merge(collect($filters)->only(['q', 'priority', 'from', 'to'])->all(), ['status' => $status]), fn ($v) => is_string($v) && $v !== ''));
    @endphp

    <x-ui.page-header title="Surat Masuk" description="Pencatatan surat masuk, disposisi ke petugas, dan pemantauan tindak lanjut."
        :breadcrumbs="[['Sekretariat'], ['Surat Masuk']]">
        <x-slot:actions>
            @if($u->hasPermission('mail.manage'))
                <a href="{{ route('staff.sekretariat.masuk.create') }}" class="btn-s btn-s-primary"><i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i> Catat Surat Masuk</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.sekretariat._nav')

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-ui.stat-card :value="$counts->sum()" label="Semua surat masuk" icon="inbox" color="#1d6fd6" :href="route('staff.sekretariat.masuk.index')" />
        <x-ui.stat-card :value="$count('new')" label="Baru diterima" icon="mail-plus" color="#0fb4cf" :href="route('staff.sekretariat.masuk.index', ['status' => 'new'])" />
        <x-ui.stat-card :value="$count('pending_disposition')" label="Menunggu disposisi" icon="hourglass" color="#f59e0b" :href="route('staff.sekretariat.masuk.index', ['status' => 'pending_disposition'])" />
        <x-ui.stat-card :value="$count('in_progress')" label="Sedang diproses" icon="loader" color="#6366f1" :href="route('staff.sekretariat.masuk.index', ['status' => 'in_progress'])" />
    </div>

    <div class="-mx-1 overflow-x-auto mb-4">
        <div class="flex gap-1 px-1 min-w-max" role="tablist" aria-label="Filter status surat">
            @foreach($tabs as $key => [$label, $total])
                <a href="{{ $tabUrl((string) $key) }}" role="tab" aria-selected="{{ $current === (string) $key ? 'true' : 'false' }}"
                   class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ $current === (string) $key ? 'bg-sky-600 text-white shadow' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-white/10' }}">
                    {{ $label }} <span class="text-xs px-1.5 py-0.5 rounded-full {{ $current === (string) $key ? 'bg-white/25' : 'bg-slate-100 dark:bg-white/10' }}">{{ $total }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('staff.sekretariat.masuk.index') }}" class="panel p-4 mb-5" aria-label="Pencarian surat masuk">
        <input type="hidden" name="status" value="{{ $current }}">
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label for="m-q" class="block text-xs font-semibold text-slate-500 mb-1">Cari nomor agenda, nomor surat, pengirim, atau perihal</label>
                <input id="m-q" type="search" name="q" value="{{ $val('q') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="m-prio" class="block text-xs font-semibold text-slate-500 mb-1">Prioritas</label>
                <select id="m-prio" name="priority" class="{{ $field }}">
                    <option value="">Semua</option>
                    @foreach(\App\Models\IncomingLetter::PRIORITIES as $code => $label)<option value="{{ $code }}" @selected($val('priority') === $code)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="m-from" class="block text-xs font-semibold text-slate-500 mb-1">Diterima dari</label>
                <input id="m-from" type="date" name="from" value="{{ $val('from') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="m-to" class="block text-xs font-semibold text-slate-500 mb-1">Diterima sampai</label>
                <input id="m-to" type="date" name="to" value="{{ $val('to') }}" class="{{ $field }}">
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 mt-4">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i> Terapkan</button>
            <a href="{{ route('staff.sekretariat.masuk.index') }}" class="btn-s btn-s-outline"><i data-lucide="rotate-ccw" class="w-4 h-4" aria-hidden="true"></i> Reset</a>
            <p class="text-sm text-slate-500 ml-auto" role="status">{{ number_format($letters->total(), 0, ',', '.') }} surat ditemukan</p>
        </div>
    </form>

    <div class="panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Daftar surat masuk</caption>
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">No. agenda</th><th scope="col" class="px-4 py-3">No. surat</th><th scope="col" class="px-4 py-3">Pengirim</th>
                        <th scope="col" class="px-4 py-3">Perihal</th><th scope="col" class="px-4 py-3">Tgl surat</th><th scope="col" class="px-4 py-3">Tgl diterima</th>
                        <th scope="col" class="px-4 py-3">Prioritas</th><th scope="col" class="px-4 py-3">Penerima</th><th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @forelse($letters as $letter)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-white/5">
                            <td class="px-4 py-3 font-mono text-xs font-semibold"><a class="text-sky-700 hover:underline" href="{{ route('staff.sekretariat.masuk.show', $letter) }}">{{ $letter->agenda_number }}</a></td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $letter->letter_number }}</td>
                            <td class="px-4 py-3">{{ $letter->sender }}</td>
                            <td class="px-4 py-3 max-w-xs"><p class="font-semibold truncate">{{ $letter->subject }}</p>@if($letter->required_action)<p class="text-xs text-slate-400 truncate">Tindakan: {{ $letter->required_action }}</p>@endif</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $letter->letter_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $letter->received_date->format('d M Y') }}</td>
                            <td class="px-4 py-3"><x-ui.status-badge :status="'prio_'.$letter->priority" /></td>
                            <td class="px-4 py-3">{{ $letter->recipient?->name ?? '—' }}</td>
                            <td class="px-4 py-3"><x-ui.status-badge :status="'mail_'.$letter->status" /></td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('staff.sekretariat.masuk.show', $letter) }}" class="btn-s btn-s-outline" aria-label="Detail surat {{ $letter->agenda_number }}"><i data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i> Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="10">
                            <x-ui.empty-state icon="inbox" title="Tidak ada surat masuk yang cocok" description="Ubah pencarian/filter, atau catat surat masuk baru.">
                                <x-slot:action><a href="{{ route('staff.sekretariat.masuk.index') }}" class="btn-s btn-s-outline">Reset filter</a></x-slot:action>
                            </x-ui.empty-state>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($letters->hasPages())<div class="px-4 py-4 border-t border-slate-100 dark:border-white/10">{{ $letters->links() }}</div>@endif
    </div>
@endsection
