{{--
    Form tambah/ubah keluarga. $family (->exists menentukan mode), $canSensitive.
    Nama kepala keluarga hanya diisi saat tambah; saat ubah diturunkan dari data penduduk (kepala keluarga).
    Mengubah wilayah KK ikut memperbarui wilayah seluruh anggotanya (satu transaksi).
--}}
@extends('layouts.app', ['title' => $family->exists ? 'Ubah Keluarga' : 'Tambah Keluarga'])

@section('content')
    @php
        $editing = $family->exists;
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $label = 'block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5';
        $err = 'text-xs text-red-600 mt-1';
    @endphp

    <x-ui.page-header :title="$editing ? 'Ubah Keluarga' : 'Tambah Keluarga'" :description="$editing ? $family->demo_id.' · '.$family->head_name : 'Setelah KK dibuat, tambahkan kepala keluarga dan anggotanya.'"
        :breadcrumbs="array_values(array_filter([
            ['Database Desa', route('staff.database.index')],
            ['Data Keluarga', route('staff.database.keluarga.index')],
            $editing ? [$family->demo_id, route('staff.database.keluarga.show', $family)] : null,
            [$editing ? 'Ubah' : 'Tambah'],
        ]))" />

    <form id="family-form" method="POST" novalidate class="panel p-5 space-y-4 max-w-3xl"
          action="{{ $editing ? route('staff.database.keluarga.update', $family) : route('staff.database.keluarga.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif
        <p class="text-xs text-slate-500"><span class="text-red-500">*</span> wajib diisi</p>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="no_kk" class="{{ $label }}">No. KK @if(! $editing || $canSensitive)<span class="text-red-500">*</span>@endif</label>
                @if($editing && ! $canSensitive)
                    <input id="no_kk" type="text" value="{{ $family->masked_no_kk }}" disabled class="{{ $field }} bg-slate-50 text-slate-500">
                    <p class="text-xs text-slate-400 mt-1">No. KK utuh hanya dapat diubah oleh petugas berizin khusus.</p>
                @else
                    <input id="no_kk" name="no_kk" type="text" inputmode="numeric" maxlength="16" autocomplete="off" required value="{{ old('no_kk', $family->no_kk) }}" class="{{ $field }} font-mono">
                    <p class="text-xs text-slate-400 mt-1">16 digit. Data demo memakai awalan 99.</p>
                @endif
                @error('no_kk')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="head_name" class="{{ $label }}">Nama kepala keluarga @unless($editing)<span class="text-red-500">*</span>@endunless</label>
                <input id="head_name" name="head_name" type="text" maxlength="120" required value="{{ old('head_name', $family->head_name) }}" @if($editing) readonly @endif class="{{ $field }} {{ $editing ? 'bg-slate-50 text-slate-500' : '' }}">
                @if($editing)<p class="text-xs text-slate-400 mt-1">Ubah melalui data penduduk yang berstatus “Kepala Keluarga”.</p>@endif
                @error('head_name')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="address" class="{{ $label }}">Alamat</label>
                <input id="address" name="address" type="text" maxlength="255" value="{{ old('address', $family->address) }}" class="{{ $field }}">
                @error('address')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="dusun" class="{{ $label }}">Dusun <span class="text-red-500">*</span></label>
                <input id="dusun" name="dusun" type="text" maxlength="60" required value="{{ old('dusun', $family->dusun) }}" class="{{ $field }}">
                @error('dusun')<p class="{{ $err }}">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="rw" class="{{ $label }}">RW <span class="text-red-500">*</span></label>
                    <input id="rw" name="rw" type="text" inputmode="numeric" maxlength="3" required value="{{ old('rw', $family->rw) }}" class="{{ $field }}">
                    @error('rw')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rt" class="{{ $label }}">RT <span class="text-red-500">*</span></label>
                    <input id="rt" name="rt" type="text" inputmode="numeric" maxlength="3" required value="{{ old('rt', $family->rt) }}" class="{{ $field }}">
                    @error('rt')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        @if($editing)
            <x-ui.alert type="info">Bila dusun, RT, atau RW diubah, wilayah seluruh anggota keluarga ikut diperbarui.</x-ui.alert>
        @endif

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="save" class="w-4 h-4" aria-hidden="true"></i> {{ $editing ? 'Simpan perubahan' : 'Simpan keluarga' }}</button>
            <a href="{{ $editing ? route('staff.database.keluarga.show', $family) : route('staff.database.keluarga.index') }}" class="btn-s btn-s-outline">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('family-form');
        if (!form) return;
        var dirty = false, submitting = false;
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('submit', function () { submitting = true; });
        window.addEventListener('beforeunload', function (e) {
            if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; }
        });
    })();
</script>
@endpush
