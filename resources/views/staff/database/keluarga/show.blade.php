{{-- Detail keluarga: info KK, anggota, riwayat. $family, $canSensitive, $members, $history --}}
@extends('layouts.app', ['title' => 'Detail Keluarga'])

@section('content')
    @php
        $u = auth()->user();
        $row = 'flex justify-between gap-4 py-2.5 border-b border-slate-100 dark:border-white/10 text-sm';
        $hasHead = $members->contains(fn ($m) => $m->is_active && $m->family_relation === 'Kepala Keluarga');
    @endphp

    <x-ui.page-header :title="'Keluarga '.$family->demo_id" :description="'Kepala keluarga: '.$family->head_name"
        :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Data Keluarga', route('staff.database.keluarga.index')], [$family->demo_id]]">
        <x-slot:actions>
            @if($u->hasPermission('resident.create'))
                <a href="{{ route('staff.database.penduduk.create', ['family_id' => $family->id] + ($hasHead ? [] : ['relation' => 'Kepala Keluarga'])) }}" class="btn-s btn-s-primary">
                    <i data-lucide="user-plus" class="w-4 h-4" aria-hidden="true"></i> {{ $hasHead ? 'Tambah anggota' : 'Tambah kepala keluarga' }}
                </a>
            @endif
            @if($u->hasPermission('resident.edit'))
                <a href="{{ route('staff.database.keluarga.edit', $family) }}" class="btn-s btn-s-outline"><i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i> Ubah KK</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @unless($hasHead)
        <x-ui.alert type="warning" class="mb-4">Keluarga ini belum memiliki kepala keluarga aktif pada tabel penduduk.</x-ui.alert>
    @endunless

    <div class="grid lg:grid-cols-3 gap-6">
        <section class="panel p-5 lg:col-span-1" aria-labelledby="kk-info">
            <h3 id="kk-info" class="font-display font-bold text-lg mb-2">Informasi KK</h3>
            <div class="{{ $row }}"><span class="text-slate-500">ID KK (demo)</span><strong class="font-mono">{{ $family->demo_id }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">No. KK</span><strong class="font-mono">{{ $canSensitive ? $family->no_kk : $family->masked_no_kk }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Dusun</span><strong>{{ $family->dusun ?? '—' }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">RW / RT</span><strong>{{ $family->rw }} / {{ $family->rt }}</strong></div>
            <div class="py-2.5 text-sm"><span class="text-slate-500 block mb-1">Alamat</span><strong>{{ $family->address ?? '—' }}</strong></div>
        </section>

        <div class="lg:col-span-2 space-y-6">
            <section class="panel p-5" aria-labelledby="kk-members">
                <h3 id="kk-members" class="font-display font-bold text-lg mb-3">Anggota keluarga ({{ $members->where('is_active', true)->count() }} aktif)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Anggota keluarga</caption>
                        <thead class="text-left text-xs uppercase tracking-wide text-slate-500"><tr><th scope="col" class="py-2 pr-4">Nama</th><th scope="col" class="py-2 pr-4">ID</th><th scope="col" class="py-2 pr-4">Hubungan</th><th scope="col" class="py-2 pr-4">Umur</th><th scope="col" class="py-2">Status data</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @forelse($members as $member)
                                <tr class="{{ $member->is_active ? '' : 'opacity-60' }}">
                                    <td class="py-2 pr-4 font-semibold"><a href="{{ route('staff.database.penduduk.show', $member) }}" class="text-sky-700 hover:underline">{{ $member->name }}</a>@unless($member->is_active) <span class="text-xs text-slate-400">(arsip)</span>@endunless</td>
                                    <td class="py-2 pr-4 font-mono text-xs text-slate-500">{{ $member->demo_id }}</td>
                                    <td class="py-2 pr-4">{{ $member->family_relation ?? '—' }}</td>
                                    <td class="py-2 pr-4 tabular-nums">{{ $member->age !== null ? $member->age.' th' : '—' }}</td>
                                    <td class="py-2"><x-ui.status-badge :status="'data_'.$member->data_status" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="5"><x-ui.empty-state icon="users" title="Belum ada anggota" description="Tambahkan kepala keluarga terlebih dahulu." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel p-5" aria-labelledby="kk-history">
                <h3 id="kk-history" class="font-display font-bold text-lg mb-3">Riwayat perubahan KK</h3>
                @forelse($history as $log)
                    <article class="py-2.5 border-b border-slate-100 dark:border-white/10 last:border-0 text-sm">
                        <p class="font-semibold">{{ $log->description }}</p>
                        <p class="text-xs text-slate-400">{{ $log->user_name ?? 'Sistem' }} · {{ $log->created_at->format('d M Y H:i') }}</p>
                        @if(! empty($log->metadata['changes']))
                            <ul class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                @foreach($log->metadata['changes'] as $field => $change)
                                    <li><span class="font-semibold">{{ $field }}</span>: {{ $change['dari'] ?? '—' }} → {{ $change['menjadi'] ?? '—' }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-slate-400">Belum ada perubahan tercatat.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
