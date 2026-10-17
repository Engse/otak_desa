{{--
    Form tambah/ubah kegiatan (satu view). $event (->exists menentukan mode), $categories (saran kategori).
    - Mengubah waktu = menjadwal ulang; perubahan langsung tampil di Agenda publik (bila kegiatan publik), dashboard, dan pencarian.
    - Kategori berupa teks bebas dengan saran, sehingga kategori lama (mis. "Posyandu") tidak hilang saat disimpan.
    - Peringatan sebelum meninggalkan halaman bila ada perubahan yang belum disimpan.
--}}
@extends('layouts.app', ['title' => $event->exists ? 'Ubah Kegiatan' : 'Tambah Kegiatan'])

@section('content')
    @php
        $editing = $event->exists;
        $fmt = fn ($d) => $d?->format('Y-m-d\TH:i');
        $isPublic = (bool) old('is_public', $event->is_public);
        $backUrl = $editing
            ? route('staff.kantor.kalender.index', ['month' => $event->start_at->month, 'year' => $event->start_at->year])
            : route('staff.kantor.kalender.index');
    @endphp

    <x-ui.page-header :title="$editing ? 'Ubah Kegiatan' : 'Tambah Kegiatan'"
        :description="$editing ? 'Ubah detail atau jadwal kegiatan. Perubahan langsung berlaku di seluruh aplikasi.' : 'Kegiatan baru akan tampil di kalender kantor; centang publik agar warga ikut melihatnya.'"
        :breadcrumbs="array_values(array_filter([
            ['Kantor'], ['Kalender Kegiatan', route('staff.kantor.kalender.index')],
            $editing ? [$event->title] : null,
            [$editing ? 'Ubah' : 'Tambah'],
        ]))" />

    @if($editing && $event->is_public)
        <x-ui.alert type="info" class="mb-4 max-w-3xl">Kegiatan ini <strong>publik</strong>: perubahan waktu, lokasi, atau judul langsung terlihat warga di halaman Agenda.</x-ui.alert>
    @endif

    <form id="event-form" method="POST" novalidate class="panel p-6 space-y-5 max-w-3xl"
          action="{{ $editing ? route('staff.kantor.kalender.update', $event) : route('staff.kantor.kalender.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <p class="text-xs text-slate-500"><span class="text-red-500">*</span> wajib diisi</p>

        <x-form.input name="title" label="Judul kegiatan" :value="$event->title" required maxlength="255" />
        <x-form.textarea name="description" label="Deskripsi" :rows="3" :value="$event->description" maxlength="5000" />

        <div class="grid sm:grid-cols-2 gap-4">
            <x-form.input name="start_at" type="datetime-local" label="Mulai" :value="$fmt($event->start_at)" required />
            <x-form.input name="end_at" type="datetime-local" label="Selesai (opsional)" :value="$fmt($event->end_at)" />
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <x-form.input name="location" label="Lokasi" :value="$event->location" maxlength="255" />
            <div>
                <x-form.input name="category" label="Kategori" :value="$event->category" list="category-suggestions" maxlength="100" autocomplete="off"
                    hint="Pilih dari saran atau ketik kategori baru." />
                <datalist id="category-suggestions">
                    @foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach
                </datalist>
            </div>
        </div>

        <div>
            <input type="hidden" name="is_public" value="0">
            <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                <input type="checkbox" name="is_public" value="1" @checked($isPublic) class="rounded border-slate-300">
                Tampilkan ke warga di halaman Agenda publik
            </label>
        </div>

        @if($editing)
            <p class="text-xs text-slate-400 border-t border-slate-100 dark:border-white/10 pt-4">
                Dibuat oleh {{ $event->creator?->name ?? '—' }} · {{ $event->created_at?->translatedFormat('d M Y H:i') }}
                @if($event->updater) <br>Terakhir diubah oleh {{ $event->updater->name }} · {{ $event->updated_at?->diffForHumans() }}@endif
            </p>
        @endif

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="save" class="w-4 h-4" aria-hidden="true"></i> {{ $editing ? 'Simpan perubahan' : 'Simpan kegiatan' }}</button>
            <a href="{{ $backUrl }}" class="btn-s btn-s-outline">Batal</a>
        </div>
    </form>

    @if($editing)
        <section class="panel p-6 mt-6 max-w-3xl border-l-4 border-red-300" aria-labelledby="danger-title">
            <h3 id="danger-title" class="font-display font-bold text-lg text-red-700 mb-1">Hapus kegiatan</h3>
            <p class="text-sm text-slate-500 mb-3">Bila kegiatan dibatalkan, hapus dari kalender. Tindakan ini tidak dapat dibatalkan, tetapi data kegiatan tersimpan di audit log.</p>
            <x-ui.confirm-form :action="route('staff.kantor.kalender.destroy', $event)" method="DELETE" label="Hapus kegiatan ini" icon="trash-2" danger
                title="Hapus kegiatan?" :message="'“'.$event->title.'” ('.$event->start_at->translatedFormat('d M Y H:i').') akan dihapus dari kalender'.($event->is_public ? ' dan dari Agenda publik warga' : '').'.'"
                confirmLabel="Ya, hapus" />
        </section>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('event-form');
        if (!form) return;
        var dirty = false, submitting = false;
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('change', function () { dirty = true; });
        form.addEventListener('submit', function () { submitting = true; });
        window.addEventListener('beforeunload', function (e) { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });
    })();
</script>
@endpush
