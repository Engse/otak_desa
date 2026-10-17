{{-- Form catat/ubah surat masuk. $letter (->exists = mode ubah), $staff (daftar penerima). Nomor agenda dibuat otomatis. --}}
@extends('layouts.app', ['title' => $letter->exists ? 'Ubah Surat Masuk' : 'Catat Surat Masuk'])

@section('content')
    @php
        $editing = $letter->exists;
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $label = 'block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5';
        $err = 'text-xs text-red-600 mt-1';
        $v = fn (string $k) => old($k, $letter->{$k});
        $date = fn (string $k) => old($k, $letter->{$k}?->toDateString());
    @endphp

    <x-ui.page-header :title="$editing ? 'Ubah Surat Masuk' : 'Catat Surat Masuk'" :description="$editing ? $letter->agenda_number : 'Nomor agenda dibuat otomatis saat disimpan.'"
        :breadcrumbs="array_values(array_filter([
            ['Sekretariat'], ['Surat Masuk', route('staff.sekretariat.masuk.index')],
            $editing ? [$letter->agenda_number, route('staff.sekretariat.masuk.show', $letter)] : null,
            [$editing ? 'Ubah' : 'Catat'],
        ]))" />

    <form id="letter-form" method="POST" enctype="multipart/form-data" novalidate class="panel p-5 space-y-5 max-w-4xl"
          action="{{ $editing ? route('staff.sekretariat.masuk.update', $letter) : route('staff.sekretariat.masuk.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <p class="text-xs text-slate-500"><span class="text-red-500">*</span> wajib diisi</p>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="letter_number" class="{{ $label }}">Nomor surat <span class="text-red-500">*</span></label>
                <input id="letter_number" name="letter_number" type="text" maxlength="100" required value="{{ $v('letter_number') }}" class="{{ $field }}">
                @error('letter_number')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="sender" class="{{ $label }}">Pengirim <span class="text-red-500">*</span></label>
                <input id="sender" name="sender" type="text" maxlength="150" required value="{{ $v('sender') }}" class="{{ $field }}">
                @error('sender')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="subject" class="{{ $label }}">Perihal <span class="text-red-500">*</span></label>
                <input id="subject" name="subject" type="text" maxlength="255" required value="{{ $v('subject') }}" class="{{ $field }}">
                @error('subject')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="letter_date" class="{{ $label }}">Tanggal surat <span class="text-red-500">*</span></label>
                <input id="letter_date" name="letter_date" type="date" required max="{{ now()->toDateString() }}" value="{{ $date('letter_date') }}" class="{{ $field }}">
                @error('letter_date')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="received_date" class="{{ $label }}">Tanggal diterima <span class="text-red-500">*</span></label>
                <input id="received_date" name="received_date" type="date" required max="{{ now()->toDateString() }}" value="{{ $date('received_date') }}" class="{{ $field }}">
                @error('received_date')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="priority" class="{{ $label }}">Prioritas <span class="text-red-500">*</span></label>
                <select id="priority" name="priority" required class="{{ $field }}">
                    @foreach(\App\Models\IncomingLetter::PRIORITIES as $code => $text)<option value="{{ $code }}" @selected($v('priority') === $code)>{{ $text }}</option>@endforeach
                </select>
                @error('priority')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="recipient_id" class="{{ $label }}">Penerima</label>
                <select id="recipient_id" name="recipient_id" class="{{ $field }}">
                    <option value="">— belum ditentukan —</option>
                    @foreach($staff as $person)<option value="{{ $person->id }}" @selected((string) $v('recipient_id') === (string) $person->id)>{{ $person->name }}</option>@endforeach
                </select>
                @error('recipient_id')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="required_action" class="{{ $label }}">Tindakan yang dibutuhkan</label>
                <input id="required_action" name="required_action" type="text" maxlength="150" value="{{ $v('required_action') }}" placeholder="mis. Untuk konfirmasi, Untuk dihadiri, Untuk dilaporkan" class="{{ $field }}">
                @error('required_action')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="notes" class="{{ $label }}">Catatan</label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000" class="{{ $field }}">{{ $v('notes') }}</textarea>
                @error('notes')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="attachment" class="{{ $label }}">Lampiran</label>
                <input id="attachment" name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="{{ $field }}">
                <p class="text-xs text-slate-400 mt-1">PDF, JPG, PNG, DOC, DOCX. Maks 5 MB. Disimpan privat dan hanya dapat diunduh petugas berizin.@if($editing && $letter->attachment_name) Lampiran saat ini: {{ $letter->attachment_name }} (mengunggah berkas baru akan menggantinya).@endif</p>
                @error('attachment')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="save" class="w-4 h-4" aria-hidden="true"></i> {{ $editing ? 'Simpan perubahan' : 'Simpan surat' }}</button>
            <a href="{{ $editing ? route('staff.sekretariat.masuk.show', $letter) : route('staff.sekretariat.masuk.index') }}" class="btn-s btn-s-outline">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('letter-form');
        if (!form) return;
        var dirty = false, submitting = false;
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('change', function () { dirty = true; });
        form.addEventListener('submit', function () { submitting = true; });
        window.addEventListener('beforeunload', function (e) { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });
    })();
</script>
@endpush
