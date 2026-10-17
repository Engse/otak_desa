{{-- Form buat/ubah surat keluar. $letter (->exists = mode ubah). Nomor surat diberikan otomatis saat disetujui. --}}
@extends('layouts.app', ['title' => $letter->exists ? 'Ubah Surat Keluar' : 'Buat Surat Keluar'])

@section('content')
    @php
        $editing = $letter->exists;
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $label = 'block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5';
        $err = 'text-xs text-red-600 mt-1';
    @endphp

    <x-ui.page-header :title="$editing ? 'Ubah Surat Keluar' : 'Buat Surat Keluar'" :description="$editing ? 'Surat ditolak atau masih draft dapat diubah.' : 'Tersimpan sebagai draft. Nomor surat diberikan saat disetujui.'"
        :breadcrumbs="array_values(array_filter([
            ['Sekretariat'], ['Surat Keluar', route('staff.sekretariat.keluar.index')],
            $editing ? ['#'.$letter->id, route('staff.sekretariat.keluar.show', $letter)] : null,
            [$editing ? 'Ubah' : 'Buat'],
        ]))" />

    @if($editing && $letter->approval_status === 'rejected')
        <x-ui.alert type="warning" class="mb-4 max-w-4xl"><strong>Ditolak:</strong> {{ $letter->rejection_reason }}</x-ui.alert>
    @endif

    <form id="out-form" method="POST" enctype="multipart/form-data" novalidate class="panel p-5 space-y-5 max-w-4xl"
          action="{{ $editing ? route('staff.sekretariat.keluar.update', $letter) : route('staff.sekretariat.keluar.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <p class="text-xs text-slate-500"><span class="text-red-500">*</span> wajib diisi</p>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="destination" class="{{ $label }}">Tujuan <span class="text-red-500">*</span></label>
                <input id="destination" name="destination" type="text" maxlength="150" required value="{{ old('destination', $letter->destination) }}" class="{{ $field }}">
                @error('destination')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="letter_date" class="{{ $label }}">Tanggal surat <span class="text-red-500">*</span></label>
                <input id="letter_date" name="letter_date" type="date" required value="{{ old('letter_date', $letter->letter_date?->toDateString()) }}" class="{{ $field }}">
                @error('letter_date')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="subject" class="{{ $label }}">Perihal <span class="text-red-500">*</span></label>
                <input id="subject" name="subject" type="text" maxlength="255" required value="{{ old('subject', $letter->subject) }}" class="{{ $field }}">
                @error('subject')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="{{ $label }}">Catatan</label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000" class="{{ $field }}">{{ old('notes', $letter->notes) }}</textarea>
                @error('notes')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="attachment" class="{{ $label }}">Berkas surat / lampiran</label>
                <input id="attachment" name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="{{ $field }}">
                <p class="text-xs text-slate-400 mt-1">PDF, JPG, PNG, DOC, DOCX. Maks 5 MB. Disimpan privat.@if($editing && $letter->attachment_name) Saat ini: {{ $letter->attachment_name }} (unggahan baru menggantinya).@endif</p>
                @error('attachment')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="save" class="w-4 h-4" aria-hidden="true"></i> {{ $editing ? 'Simpan perubahan' : 'Simpan draft' }}</button>
            <a href="{{ $editing ? route('staff.sekretariat.keluar.show', $letter) : route('staff.sekretariat.keluar.index') }}" class="btn-s btn-s-outline">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('out-form');
        if (!form) return;
        var dirty = false, submitting = false;
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('change', function () { dirty = true; });
        form.addEventListener('submit', function () { submitting = true; });
        window.addEventListener('beforeunload', function (e) { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });
    })();
</script>
@endpush
