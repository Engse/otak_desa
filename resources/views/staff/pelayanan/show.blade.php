{{--
    Detail & verifikasi satu pengajuan surat (Modul 2) - menggabungkan
    fungsi "detail" + "verifikasi" dalam satu halaman kerja staff.
    $letterRequest - model LetterRequest (with('letterType','attachments','logs','applicant'))
--}}
@extends('layouts.app', ['title' => 'Verifikasi Pengajuan'])

@section('content')
<div class="grid lg:grid-cols-3 gap-5">

    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-start justify-between flex-wrap gap-3">
                <div>
                    <p class="text-xs font-mono text-gray-400">{{ $letterRequest->request_number }}</p>
                    <h1 class="text-lg font-bold text-gray-800 dark:text-gray-100 mt-1">{{ $letterRequest->letterType->name ?? '-' }}</h1>
                </div>
                <x-ui.status-badge :status="$letterRequest->status" />
            </div>

            <div class="grid sm:grid-cols-2 gap-4 mt-5 text-sm">
                <div><p class="text-gray-400">Nama Pemohon</p><p class="font-medium text-gray-800 dark:text-gray-100">{{ $letterRequest->applicant_name }}</p></div>
                <div><p class="text-gray-400">NIK</p><p class="font-medium text-gray-800 dark:text-gray-100">{{ $letterRequest->nik }}</p></div>
                <div><p class="text-gray-400">No. HP/WhatsApp</p><p class="font-medium text-gray-800 dark:text-gray-100">{{ $letterRequest->phone_number }}</p></div>
                <div><p class="text-gray-400">Email</p><p class="font-medium text-gray-800 dark:text-gray-100">{{ $letterRequest->applicant_email ?: '—' }}
                    @if($letterRequest->applicant_email && ! $letterRequest->applicant?->hasVerifiedEmail()) <span class="text-xs font-normal text-amber-600">(belum terverifikasi)</span> @endif</p></div>
                <div><p class="text-gray-400">Alamat</p><p class="font-medium text-gray-800 dark:text-gray-100">{{ $letterRequest->address ?: '-' }}</p></div>
            </div>
            @if($letterRequest->purpose)
                <div class="mt-4 pt-4 border-t border-gray-50 dark:border-gray-700">
                    <p class="text-gray-400 text-sm">Keperluan</p>
                    <p class="text-sm text-gray-700 dark:text-gray-200 mt-1">{{ $letterRequest->purpose }}</p>
                </div>
            @endif
        </div>

        @if($letterRequest->ai_check_result)
            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800 rounded-lg p-5">
                <h3 class="text-sm font-semibold text-blue-800 dark:text-blue-300 flex items-center gap-2 mb-2">
                    <i data-lucide="sparkles" class="w-4 h-4"></i> Hasil Pengecekan AI
                </h3>
                <p class="text-sm text-blue-700 dark:text-blue-200 leading-relaxed">{{ $letterRequest->ai_check_result }}</p>
            </div>
        @endif

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h3 class="font-semibold text-gray-700 dark:text-gray-200 mb-4">Dokumen Persyaratan</h3>
            <div class="space-y-2">
                @forelse($letterRequest->attachments as $attachment)
                    <a href="{{ route('staff.pelayanan.attachment', $attachment) }}" target="_blank"
                       class="flex items-center gap-3 p-3 rounded-lg border border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition">
                        <i data-lucide="file-text" class="w-5 h-5 text-gray-400 flex-shrink-0"></i>
                        <span class="text-sm text-gray-700 dark:text-gray-200">{{ $attachment->document_name }}</span>
                        <i data-lucide="external-link" class="w-3.5 h-3.5 text-gray-300 ml-auto"></i>
                    </a>
                @empty
                    <p class="text-sm text-gray-400">Tidak ada dokumen terlampir.</p>
                @endforelse
            </div>
        </div>

        {{-- Update status --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h3 class="font-semibold text-gray-700 dark:text-gray-200 mb-4">Perbarui Status</h3>
            <form action="{{ route('staff.pelayanan.update-status', $letterRequest) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <x-form.select name="status" label="Status Baru" required :selected="$letterRequest->status" :options="[
                    'submitted' => 'Diajukan', 'verified' => 'Diverifikasi', 'processing' => 'Diproses',
                    'needs_revision' => 'Perlu Perbaikan', 'approved' => 'Disetujui', 'completed' => 'Selesai', 'rejected' => 'Ditolak',
                ]" />
                <x-form.textarea name="note" label="Catatan untuk pemohon" :rows="2" hint="Wajib bila status \"Perlu Perbaikan\". Tercatat di riwayat dan dikirim sebagai notifikasi." />
                <x-form.textarea name="rejection_reason" label="Alasan penolakan" :rows="2" hint="Wajib bila status \"Ditolak\"." />
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-5 py-2.5 rounded-lg transition">Simpan & Kirim Notifikasi</button>
            </form>
        </div>
    </div>

    {{-- Riwayat --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6 h-fit">
        <h3 class="font-semibold text-gray-700 dark:text-gray-200 mb-4">Riwayat Pelayanan</h3>
        <div class="space-y-4 border-l-2 border-gray-100 dark:border-gray-700 ml-2 pl-4">
            @forelse($letterRequest->logs as $log)
                <div class="relative">
                    <span class="absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ ucfirst(str_replace('_', ' ', $log->status)) }}</p>
                    @if($log->note)<p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $log->note }}</p>@endif
                    <p class="text-xs text-gray-400 mt-1">
                        {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                        &middot; {{ $log->changedByUser->name ?? 'Sistem/AI' }}
                    </p>
                </div>
            @empty
                <p class="text-sm text-gray-400">Belum ada riwayat.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
