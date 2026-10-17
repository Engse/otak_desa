{{-- Detail surat keluar + alur persetujuan. $letter, $canManage, $canApprove (sudah memperhitungkan larangan menyetujui surat sendiri), $ownLetter --}}
@extends('layouts.app', ['title' => 'Detail Surat Keluar'])

@section('content')
    @php $row = 'flex justify-between gap-4 py-2.5 border-b border-slate-100 dark:border-white/10 text-sm'; @endphp

    <x-ui.page-header :title="$letter->letter_number ?? 'Surat keluar #'.$letter->id" :description="$letter->subject"
        :breadcrumbs="[['Sekretariat'], ['Surat Keluar', route('staff.sekretariat.keluar.index')], [$letter->letter_number ?? '#'.$letter->id]]">
        <x-slot:actions>
            @if($canManage && $letter->isEditable())
                <a href="{{ route('staff.sekretariat.keluar.edit', $letter) }}" class="btn-s btn-s-outline"><i data-lucide="pencil" class="w-4 h-4" aria-hidden="true"></i> Ubah</a>
                <x-ui.confirm-form :action="route('staff.sekretariat.keluar.submit', $letter)" method="PATCH" label="Ajukan persetujuan" icon="send"
                    title="Ajukan untuk persetujuan?" message="Setelah diajukan, surat dikunci sampai disetujui atau ditolak." confirmLabel="Ya, ajukan" />
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @include('staff.sekretariat._nav')

    @if($letter->approval_status === 'rejected')
        <x-ui.alert type="warning" class="mb-4"><strong>Ditolak</strong>@if($letter->approver) oleh {{ $letter->approver->name }}@endif: {{ $letter->rejection_reason }}. Perbaiki lalu ajukan kembali.</x-ui.alert>
    @endif
    @error('rejection_reason')<x-ui.alert type="error" class="mb-4">{{ $message }}</x-ui.alert>@enderror

    <div class="grid lg:grid-cols-3 gap-6">
        <section class="panel p-5 lg:col-span-2" aria-labelledby="o-info">
            <h3 id="o-info" class="font-display font-bold text-lg mb-2">Informasi surat</h3>
            <div class="{{ $row }}"><span class="text-slate-500">Nomor surat</span><strong class="font-mono">{{ $letter->letter_number ?? 'Diberikan saat disetujui' }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Tujuan</span><strong>{{ $letter->destination }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Perihal</span><strong class="text-right">{{ $letter->subject }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Tanggal surat</span><strong>{{ $letter->letter_date->translatedFormat('d F Y') }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Pembuat</span><strong>{{ $letter->creator?->name ?? '—' }}</strong></div>
            <div class="{{ $row }}"><span class="text-slate-500">Persetujuan</span><x-ui.status-badge :status="'mail_'.$letter->approval_status" /></div>
            @if($letter->approval_status === 'approved')
                <div class="{{ $row }}"><span class="text-slate-500">Disetujui</span><strong>{{ $letter->approved_at?->format('d M Y H:i') }} oleh {{ $letter->approver?->name ?? '—' }}</strong></div>
            @endif
            <div class="{{ $row }}"><span class="text-slate-500">Pengiriman</span><span class="text-right"><x-ui.status-badge :status="'mail_'.$letter->delivery_status" />@if($letter->sent_at) <span class="text-xs text-slate-400 block">{{ $letter->sent_at->format('d M Y H:i') }}</span>@endif</span></div>
            <div class="{{ $row }}">
                <span class="text-slate-500">Berkas</span>
                @if($letter->attachment_path)
                    <a class="font-semibold text-sky-700 hover:underline inline-flex items-center gap-1" href="{{ route('staff.sekretariat.keluar.attachment', $letter) }}"><i data-lucide="paperclip" class="w-4 h-4" aria-hidden="true"></i> {{ $letter->attachment_name }}</a>
                @else
                    <strong>Tidak ada</strong>
                @endif
            </div>
            @if($letter->notes)<p class="text-sm mt-3"><span class="text-slate-500">Catatan:</span> {{ $letter->notes }}</p>@endif
        </section>

        <aside class="space-y-6">
            @if($letter->approval_status === 'submitted')
                <section class="panel p-5" aria-labelledby="o-approve">
                    <h3 id="o-approve" class="font-display font-bold text-lg mb-3">Persetujuan</h3>
                    @if($canApprove)
                        <div class="flex flex-col gap-2 items-stretch">
                            <x-ui.confirm-form :action="route('staff.sekretariat.keluar.approve', $letter)" method="PATCH" label="Setujui" icon="badge-check"
                                title="Setujui surat?" message="Surat akan mendapat nomor resmi dan dapat dikirim. Tindakan ini tercatat di audit log." confirmLabel="Ya, setujui" />
                            <x-ui.confirm-form :action="route('staff.sekretariat.keluar.reject', $letter)" method="PATCH" label="Tolak" icon="x-circle" danger
                                title="Tolak surat?" message="Surat dikembalikan kepada pembuat. Alasan penolakan wajib diisi." confirmLabel="Ya, tolak">
                                <div>
                                    <label for="rej-reason" class="block text-sm font-semibold mb-1.5">Alasan penolakan <span class="text-red-500">*</span></label>
                                    <textarea id="rej-reason" name="rejection_reason" rows="3" required minlength="5" maxlength="1000" class="w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm"></textarea>
                                </div>
                            </x-ui.confirm-form>
                        </div>
                    @elseif($ownLetter)
                        <p class="text-sm text-slate-500">Anda pembuat surat ini, sehingga tidak dapat menyetujuinya sendiri. Menunggu pejabat berwenang.</p>
                    @else
                        <p class="text-sm text-slate-500">Menunggu persetujuan pejabat berwenang.</p>
                    @endif
                </section>
            @endif

            @if($letter->approval_status === 'approved' && $canManage)
                <section class="panel p-5" aria-labelledby="o-send">
                    <h3 id="o-send" class="font-display font-bold text-lg mb-3">Pengiriman</h3>
                    @if($letter->delivery_status === 'not_sent')
                        <x-ui.confirm-form :action="route('staff.sekretariat.keluar.send', $letter)" method="PATCH" label="Tandai terkirim" icon="send"
                            title="Tandai surat terkirim?" message="Gunakan setelah surat benar-benar dikirim ke tujuan." confirmLabel="Ya, tandai terkirim" />
                    @else
                        <p class="text-sm text-emerald-700 font-semibold">Surat sudah terkirim.</p>
                    @endif
                </section>
            @endif
        </aside>
    </div>
@endsection
