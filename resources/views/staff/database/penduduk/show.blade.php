{{--
    Detail penduduk bertab. Isi tab mengikuti hak akses: NIK/No. KK utuh hanya bila $canSensitive.
    $resident, $canSensitive, $familyMembers, $history (AuditLog), $services (LetterRequest), $archiveCount
--}}
@extends('layouts.app', ['title' => 'Detail Penduduk'])

@section('content')
    @php
        $u = auth()->user();
        $tabs = [
            'identitas' => 'Identitas', 'keluarga' => 'Keluarga', 'wilayah' => 'Wilayah', 'pendidikan' => 'Pendidikan & Pekerjaan',
            'pelayanan' => 'Riwayat Pelayanan', 'arsip' => 'Arsip Dokumen', 'perubahan' => 'Riwayat Perubahan', 'verifikasi' => 'Verifikasi',
        ];
        $initial = array_key_exists((string) request('tab'), $tabs) ? request('tab') : 'identitas';
        $missing = $resident->missingFields();
        $fieldLabels = \App\Support\ResidentOptions::REQUIRED_FIELDS + ['nik' => 'NIK', 'name' => 'Nama', 'gender' => 'Jenis kelamin', 'rt' => 'RT', 'rw' => 'RW'];
        $row = 'flex justify-between gap-4 py-2.5 border-b border-slate-100 dark:border-white/10 text-sm';
    @endphp

    <x-ui.page-header :title="$resident->name" :description="$resident->demo_id.' · '.($resident->is_active ? 'Penduduk aktif' : 'Diarsipkan')"
        :breadcrumbs="[['Database Desa', route('staff.database.index')], ['Data Penduduk', route('staff.database.penduduk.index')], [$resident->demo_id]]">
        <x-slot:actions>
            @if($resident->is_active && $u->hasPermission('resident.edit'))
                <a href="{{ route('staff.database.penduduk.edit', $resident) }}" class="btn-s btn-s-primary"><i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i> Ubah</a>
            @endif
            @if($u->hasPermission('resident.delete'))
                @if($resident->is_active)
                    <x-ui.confirm-form :action="route('staff.database.penduduk.archive', $resident)" method="PATCH" label="Arsipkan" icon="archive" danger reason
                        title="Arsipkan penduduk?" :message="$resident->name.' ('.$resident->demo_id.') tidak akan ikut statistik dan daftar aktif. Data tetap tersimpan dan dapat dipulihkan.'" confirmLabel="Ya, arsipkan" />
                @else
                    <x-ui.confirm-form :action="route('staff.database.penduduk.restore', $resident)" method="PATCH" label="Pulihkan" icon="undo-2"
                        title="Pulihkan penduduk?" message="Kembalikan penduduk ini ke daftar aktif?" confirmLabel="Ya, pulihkan" />
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @unless($resident->is_active)
        <x-ui.alert type="warning" class="mb-4">
            Diarsipkan {{ $resident->archived_at?->format('d M Y H:i') }}@if($resident->archive_reason) — alasan: {{ $resident->archive_reason }}@endif.
            Penduduk ini tidak dihitung dalam statistik.
        </x-ui.alert>
    @endunless

    <div x-data="{ tab: '{{ $initial }}' }">
        <div class="-mx-1 overflow-x-auto mb-4">
            <div role="tablist" aria-label="Rincian penduduk" class="flex gap-1 px-1 min-w-max">
                @foreach($tabs as $id => $text)
                    <button type="button" role="tab" id="tab-{{ $id }}" aria-controls="panel-{{ $id }}" :aria-selected="tab === '{{ $id }}'"
                            @click="tab = '{{ $id }}'"
                            :class="tab === '{{ $id }}' ? 'bg-sky-600 text-white shadow' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-white/10'"
                            class="px-4 py-2 rounded-xl text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-sky-500">{{ $text }}</button>
                @endforeach
            </div>
        </div>

        <section x-show="tab === 'identitas'" x-cloak role="tabpanel" id="panel-identitas" aria-labelledby="tab-identitas" class="panel p-5 max-w-3xl">
            <div class="{{ $row }}"><span class="text-slate-500">Nama</span><strong>{{ $resident->name }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">ID penduduk (demo)</span><strong class="font-mono">{{ $resident->demo_id }}</strong></div>
            <div class="{{ $row }}">
                <span class="text-slate-500">NIK</span>
                <strong class="font-mono">{{ $canSensitive ? $resident->nik : $resident->masked_nik }}</strong>
            </div>
            @unless($canSensitive)<p class="text-xs text-slate-400 py-2">NIK utuh hanya tampil untuk petugas dengan izin khusus; akses tercatat di audit log.</p>@endunless
            <div class="{{ $row }}"><span class="text-slate-500">Jenis kelamin</span><strong>{{ \App\Support\ResidentOptions::GENDERS[$resident->gender] ?? $resident->gender }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Tempat, tanggal lahir</span><strong>{{ $resident->birth_place ?? '—' }}, {{ $resident->birth_date?->translatedFormat('d F Y') ?? '—' }}@if($resident->age !== null) ({{ $resident->age }} th)@endif</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Agama</span><strong>{{ $resident->religion ?? '—' }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Status perkawinan</span><strong>{{ $resident->marital_status ?? '—' }}</strong></div>
        </section>

        <section x-show="tab === 'keluarga'" x-cloak role="tabpanel" id="panel-keluarga" aria-labelledby="tab-keluarga" class="panel p-5">
            @if($resident->family)
                <div class="grid sm:grid-cols-2 gap-x-8 max-w-3xl">
                    <div class="{{ $row }}"><span class="text-slate-500">Keluarga</span><a class="font-semibold text-sky-700 hover:underline" href="{{ route('staff.database.keluarga.show', $resident->family) }}">{{ $resident->family->demo_id }}</a></div>
                    <div class="{{ $row }}"><span class="text-slate-500">Kepala keluarga</span><strong>{{ $resident->family->head_name }}</strong></div>
                    <div class="{{ $row }}"><span class="text-slate-500">No. KK</span><strong class="font-mono">{{ $canSensitive ? $resident->family->no_kk : $resident->family->masked_no_kk }}</strong></div>
                    <div class="{{ $row }}"><span class="text-slate-500">Hubungan</span><strong>{{ $resident->family_relation ?? '—' }}</strong></div>
                </div>
                <h3 class="font-display font-bold mt-5 mb-2">Anggota keluarga ({{ $familyMembers->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Anggota keluarga</caption>
                        <thead class="text-left text-xs uppercase tracking-wide text-slate-500"><tr><th scope="col" class="py-2 pr-4">Nama</th><th scope="col" class="py-2 pr-4">Hubungan</th><th scope="col" class="py-2 pr-4">JK</th><th scope="col" class="py-2">Umur</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach($familyMembers as $member)
                                <tr>
                                    <td class="py-2 pr-4"><a href="{{ route('staff.database.penduduk.show', $member) }}" class="text-sky-700 hover:underline {{ $member->id === $resident->id ? 'font-bold' : '' }}">{{ $member->name }}</a></td>
                                    <td class="py-2 pr-4">{{ $member->family_relation ?? '—' }}</td>
                                    <td class="py-2 pr-4">{{ $member->gender }}</td>
                                    <td class="py-2">{{ $member->age !== null ? $member->age.' th' : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-ui.empty-state icon="home" title="Belum dikaitkan dengan keluarga" description="Kaitkan penduduk ini ke sebuah KK melalui menu Ubah.">
                    @if($resident->is_active && $u->hasPermission('resident.edit'))
                        <x-slot:action><a href="{{ route('staff.database.penduduk.edit', $resident) }}" class="btn-s btn-s-primary">Kaitkan keluarga</a></x-slot:action>
                    @endif
                </x-ui.empty-state>
            @endif
        </section>

        <section x-show="tab === 'wilayah'" x-cloak role="tabpanel" id="panel-wilayah" aria-labelledby="tab-wilayah" class="panel p-5 max-w-3xl">
            <div class="{{ $row }}"><span class="text-slate-500">Dusun</span><strong>{{ $resident->dusun ?? '—' }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">RW / RT</span><strong>RW {{ $resident->rw }} / RT {{ $resident->rt }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Alamat (dari KK)</span><strong class="text-right">{{ $resident->family?->address ?? '—' }}</strong></div>
            @if($resident->dusun)
                <a href="{{ route('staff.database.penduduk.index', ['dusun' => $resident->dusun, 'rw' => $resident->rw, 'rt' => $resident->rt]) }}" class="text-sm font-semibold text-sky-700 hover:underline mt-3 inline-block">Lihat penduduk lain di RW {{ $resident->rw }}/RT {{ $resident->rt }}</a>
            @endif
        </section>

        <section x-show="tab === 'pendidikan'" x-cloak role="tabpanel" id="panel-pendidikan" aria-labelledby="tab-pendidikan" class="panel p-5 max-w-3xl">
            <div class="{{ $row }}"><span class="text-slate-500">Pendidikan terakhir</span><strong>{{ $resident->education ?? '—' }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Pekerjaan</span><strong>{{ $resident->occupation ?? '—' }}</strong></div>
        </section>

        <section x-show="tab === 'pelayanan'" x-cloak role="tabpanel" id="panel-pelayanan" aria-labelledby="tab-pelayanan" class="panel p-5">
            <p class="text-xs text-slate-400 mb-3">Permohonan layanan surat yang diajukan dengan NIK penduduk ini.</p>
            @if($services->isEmpty())
                <x-ui.empty-state icon="file-text" title="Belum ada permohonan layanan" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Riwayat permohonan layanan</caption>
                        <thead class="text-left text-xs uppercase tracking-wide text-slate-500"><tr><th scope="col" class="py-2 pr-4">Nomor</th><th scope="col" class="py-2 pr-4">Jenis surat</th><th scope="col" class="py-2 pr-4">Status</th><th scope="col" class="py-2">Diajukan</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach($services as $service)
                                <tr>
                                    <td class="py-2 pr-4 font-mono text-xs">
                                        @if($u->hasPermission('service.manage'))<a class="text-sky-700 hover:underline" href="{{ route('staff.pelayanan.show', $service) }}">{{ $service->request_number }}</a>@else{{ $service->request_number }}@endif
                                    </td>
                                    <td class="py-2 pr-4">{{ $service->letterType?->name ?? '—' }}</td>
                                    <td class="py-2 pr-4"><x-ui.status-badge :status="$service->status" /></td>
                                    <td class="py-2 text-slate-500">{{ $service->submitted_at?->format('d M Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section x-show="tab === 'arsip'" x-cloak role="tabpanel" id="panel-arsip" aria-labelledby="tab-arsip" class="panel p-5 max-w-3xl">
            <p class="text-sm"><strong>{{ $archiveCount }}</strong> dokumen arsip tercatat untuk penduduk ini.</p>
            @if($archiveCount > 0 && $canSensitive)
                <a href="{{ route('staff.arsip.show', $resident->nik) }}" class="btn-s btn-s-outline mt-3"><i data-lucide="folder-open" class="w-4 h-4" aria-hidden="true"></i> Buka arsip (akses dicatat)</a>
            @elseif($archiveCount > 0)
                <p class="text-xs text-slate-400 mt-2">Isi arsip hanya dapat dibuka oleh petugas dengan izin khusus melalui menu Arsip Masyarakat.</p>
            @endif
        </section>

        <section x-show="tab === 'perubahan'" x-cloak role="tabpanel" id="panel-perubahan" aria-labelledby="tab-perubahan" class="panel p-5">
            <p class="text-xs text-slate-400 mb-3">Dari audit log. Nilai NIK pada riwayat selalu disamarkan.</p>
            @forelse($history as $log)
                <article class="py-3 border-b border-slate-100 dark:border-white/10 last:border-0">
                    <p class="text-sm font-semibold">{{ $log->description }}</p>
                    <p class="text-xs text-slate-400">{{ $log->user_name ?? 'Sistem' }} · {{ $log->created_at->format('d M Y H:i') }}</p>
                    @if(! empty($log->metadata['changes']))
                        <ul class="mt-1.5 text-xs text-slate-600 dark:text-slate-300 space-y-0.5">
                            @foreach($log->metadata['changes'] as $field => $change)
                                <li><span class="font-semibold">{{ $fieldLabels[$field] ?? $field }}</span>: {{ $change['dari'] ?? '—' }} → {{ $change['menjadi'] ?? '—' }}</li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @empty
                <x-ui.empty-state icon="history" title="Belum ada perubahan tercatat" description="Hanya perubahan yang dilakukan melalui aplikasi ini yang tercatat." />
            @endforelse
        </section>

        <section x-show="tab === 'verifikasi'" x-cloak role="tabpanel" id="panel-verifikasi" aria-labelledby="tab-verifikasi" class="panel p-5 max-w-3xl">
            <div class="{{ $row }}"><span class="text-slate-500">Status data</span><x-ui.status-badge :status="'data_'.$resident->data_status" /></div>
            @if($resident->verified_at)
                <div class="{{ $row }}"><span class="text-slate-500">Diverifikasi</span><strong>{{ $resident->verified_at->format('d M Y H:i') }} oleh {{ $resident->verifier?->name ?? '—' }}</strong></div>
            @endif
            <div class="py-3 text-sm">
                <p class="text-slate-500 mb-1">Kelengkapan field wajib</p>
                @if($missing)
                    <p class="font-semibold text-amber-700">Belum lengkap — kosong: {{ implode(', ', $missing) }}.</p>
                @else
                    <p class="font-semibold text-emerald-700">Lengkap.</p>
                @endif
            </div>
            @if($resident->is_active && $u->hasPermission('resident.edit'))
                @if($resident->data_status === 'verified')
                    <x-ui.confirm-form :action="route('staff.database.penduduk.verify', $resident)" method="PATCH" label="Batalkan verifikasi" icon="x-circle"
                        title="Batalkan verifikasi?" message="Status data kembali menjadi “perlu verifikasi”." confirmLabel="Ya, batalkan">
                        <input type="hidden" name="status" value="needs_verification">
                    </x-ui.confirm-form>
                @else
                    <x-ui.confirm-form :action="route('staff.database.penduduk.verify', $resident)" method="PATCH" label="Tandai terverifikasi" icon="badge-check"
                        title="Tandai terverifikasi?" message="Pastikan data sudah diperiksa terhadap dokumen sumber. Tindakan ini tercatat di audit log." confirmLabel="Ya, verifikasi">
                        <input type="hidden" name="status" value="verified">
                    </x-ui.confirm-form>
                @endif
            @endif
        </section>
    </div>
@endsection
