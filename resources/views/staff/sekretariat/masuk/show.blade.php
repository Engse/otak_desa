{{-- Detail surat masuk: data, lampiran, aksi alur (sesuai izin & status), disposisi terkait, riwayat status. --}}
@extends('layouts.app', ['title' => 'Detail Surat Masuk'])

@section('content')
    @php
        $row = 'flex justify-between gap-4 py-2.5 border-b border-slate-100 dark:border-white/10 text-sm';
        $next = \App\Models\IncomingLetter::TRANSITIONS[$letter->status] ?? [];
        $nextLabels = [
            'pending_disposition' => ['Verifikasi & siap disposisi', 'badge-check', 'Surat diperiksa Sekretariat dan siap didisposisikan.'],
            'in_progress' => ['Mulai proses', 'play', 'Tandai surat sedang ditindaklanjuti.'],
            'done' => ['Tandai selesai', 'check-circle-2', 'Pastikan seluruh disposisi sudah selesai dan hasilnya ditinjau.'],
            'archived' => ['Arsipkan', 'archive', 'Surat dipindahkan ke arsip dan tidak dapat diubah lagi.'],
        ];
        $open = in_array($letter->status, \App\Models\IncomingLetter::OPEN, true);
    @endphp

    <x-ui.page-header :title="$letter->agenda_number" :description="$letter->subject"
        :breadcrumbs="[['Sekretariat'], ['Surat Masuk', route('staff.sekretariat.masuk.index')], [$letter->agenda_number]]">
        <x-slot:actions>
            @if($canManage && $open)
                <a href="{{ route('staff.kantor.disposisi.create', ['related_type' => 'incoming_letter', 'related_id' => $letter->id]) }}" class="btn-s btn-s-primary"><i data-lucide="git-fork" class="w-4 h-4" aria-hidden="true"></i> Buat disposisi</a>
                <a href="{{ route('staff.sekretariat.masuk.edit', $letter) }}" class="btn-s btn-s-outline"><i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i> Ubah</a>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.sekretariat._nav')

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <section class="panel p-5" aria-labelledby="d-info">
                <div class="flex items-center justify-between mb-2">
                    <h3 id="d-info" class="font-display font-bold text-lg">Informasi surat</h3>
                    <x-ui.status-badge :status="'mail_'.$letter->status" />
                </div>
                <div class="{{ $row }}"><span class="text-slate-500">Nomor agenda</span><strong class="font-mono">{{ $letter->agenda_number }}</strong></div>
                <div class="{{ $row }}"><span class="text-slate-500">Nomor surat</span><strong>{{ $letter->letter_number }}</strong></div>
                <div class="{{ $row }}"><span class="text-slate-500">Pengirim</span><strong>{{ $letter->sender }}</strong></div>
                <div class="{{ $row }}"><span class="text-slate-500">Perihal</span><strong class="text-right">{{ $letter->subject }}</strong></div>
                <div class="{{ $row }}"><span class="text-slate-500">Tanggal surat</span><strong>{{ $letter->letter_date->translatedFormat('d F Y') }}</strong></div>
                <div class="{{ $row }}"><span class="text-slate-500">Tanggal diterima</span><strong>{{ $letter->received_date->translatedFormat('d F Y') }}</strong></div>
                <div class="{{ $row }}"><span class="text-slate-500">Prioritas</span><x-ui.status-badge :status="'prio_'.$letter->priority" /></div>
                <div class="{{ $row }}"><span class="text-slate-500">Tindakan dibutuhkan</span><strong>{{ $letter->required_action ?? '—' }}</strong></div>
                <div class="{{ $row }}"><span class="text-slate-500">Penerima</span><strong>{{ $letter->recipient?->name ?? '—' }}</strong></div>
                <div class="{{ $row }}"><span class="text-slate-500">Dicatat oleh</span><strong>{{ $letter->creator?->name ?? '—' }}</strong></div>
                <div class="{{ $row }}">
                    <span class="text-slate-500">Lampiran</span>
                    @if($letter->attachment_path)
                        <a class="font-semibold text-sky-700 hover:underline inline-flex items-center gap-1" href="{{ route('staff.sekretariat.masuk.attachment', $letter) }}"><i data-lucide="paperclip" class="w-4 h-4" aria-hidden="true"></i> {{ $letter->attachment_name }}</a>
                    @else
                        <strong>Tidak ada</strong>
                    @endif
                </div>
                @if($letter->notes)<p class="text-sm mt-3"><span class="text-slate-500">Catatan:</span> {{ $letter->notes }}</p>@endif
            </section>

            <section class="panel p-5" aria-labelledby="d-disp">
                <h3 id="d-disp" class="font-display font-bold text-lg mb-3">Disposisi ({{ $dispositions->count() }})</h3>
                @forelse($dispositions as $disposition)
                    <article class="py-3 border-b border-slate-100 dark:border-white/10 last:border-0">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold">{{ $disposition->subject }}</p>
                                <p class="text-xs text-slate-500">{{ $disposition->fromUser?->name ?? '—' }} → {{ $disposition->toUser?->name ?? '—' }}@if($disposition->due_date) · tenggat {{ $disposition->due_date->translatedFormat('d M Y') }}@endif</p>
                                @if($disposition->instruction)<p class="text-xs text-slate-400 mt-1">{{ $disposition->instruction }}</p>@endif
                            </div>
                            <x-ui.status-badge :status="$disposition->status" />
                        </div>
                    </article>
                @empty
                    <x-ui.empty-state icon="git-fork" title="Belum ada disposisi" :description="$canManage && $open ? 'Buat disposisi untuk menugaskan petugas menindaklanjuti surat ini.' : 'Surat ini belum didisposisikan kepada petugas.'" />
                @endforelse
            </section>
        </div>

        <aside class="space-y-6">
            @if($canManage && $next)
                <section class="panel p-5" aria-labelledby="d-actions">
                    <h3 id="d-actions" class="font-display font-bold text-lg mb-3">Tindak lanjut</h3>
                    <div class="flex flex-col gap-2 items-stretch">
                        @foreach($next as $to)
                            @php [$text, $icon, $hint] = $nextLabels[$to]; @endphp
                            <x-ui.confirm-form :action="route('staff.sekretariat.masuk.transition', $letter)" method="PATCH" :label="$text" :icon="$icon"
                                :title="$text.'?'" :message="$hint" confirmLabel="Ya, lanjutkan">
                                <input type="hidden" name="status" value="{{ $to }}">
                                <div>
                                    <label for="note-{{ $to }}" class="block text-sm font-semibold mb-1.5">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                                    <input id="note-{{ $to }}" name="note" type="text" maxlength="500" class="w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm">
                                </div>
                            </x-ui.confirm-form>
                        @endforeach
                    </div>
                    @error('status')<p class="text-xs text-red-600 mt-3" role="alert">{{ $message }}</p>@enderror
                </section>
            @elseif($errors->has('status'))
                <x-ui.alert type="error">{{ $errors->first('status') }}</x-ui.alert>
            @endif

            <section class="panel p-5" aria-labelledby="d-log">
                <h3 id="d-log" class="font-display font-bold text-lg mb-3">Riwayat status</h3>
                <ol class="space-y-3">
                    @foreach($logs as $log)
                        <li class="text-sm">
                            <p class="font-semibold">{{ \App\Models\IncomingLetter::STATUSES[$log->to_status] ?? $log->to_status }}@if($log->from_status) <span class="font-normal text-slate-400">dari {{ \App\Models\IncomingLetter::STATUSES[$log->from_status] ?? $log->from_status }}</span>@endif</p>
                            @if($log->note)<p class="text-xs text-slate-500">{{ $log->note }}</p>@endif
                            <p class="text-xs text-slate-400">{{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->format('d M Y H:i') }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
@endsection
