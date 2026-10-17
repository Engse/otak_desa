{{--
    Form tambah/ubah penduduk (satu view). $resident (Resident; ->exists menentukan mode), $families, $canSensitive.
    - Tanda * = wajib. Error per field dari ResidentRequest.
    - Memilih keluarga mengisi otomatis dusun/RT/RW (validasi server tetap berjalan).
    - Peringatan sebelum meninggalkan halaman bila ada perubahan yang belum disimpan.
    - NIK utuh tidak dikirim ke browser bagi petugas tanpa izin resident.sensitive (saat mengubah).
--}}
@extends('layouts.app', ['title' => $resident->exists ? 'Ubah Penduduk' : 'Tambah Penduduk'])

@section('content')
    @php
        $editing = $resident->exists;
        $field = 'w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-900/60 dark:text-slate-100 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none';
        $v = fn (string $k, $default = null) => old($k, $resident->{$k} ?? $default);
        $birth = old('birth_date', $resident->birth_date?->toDateString());
        // Nilai lama di luar daftar baku tetap ditampilkan agar tidak hilang diam-diam saat disimpan.
        $opts = function (array $list, ?string $current) {
            return ($current && ! in_array($current, $list, true)) ? array_merge([$current], $list) : $list;
        };
        $label = 'block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5';
        $err = 'text-xs text-red-600 mt-1';
    @endphp

    <x-ui.page-header :title="$editing ? 'Ubah Penduduk' : 'Tambah Penduduk'"
        :description="$editing ? $resident->name.' · '.$resident->demo_id : 'Data baru berstatus “perlu verifikasi” sampai ditinjau petugas.'"
        :breadcrumbs="array_values(array_filter([
            ['Database Desa', route('staff.database.index')],
            ['Data Penduduk', route('staff.database.penduduk.index')],
            $editing ? [$resident->demo_id, route('staff.database.penduduk.show', $resident)] : null,
            [$editing ? 'Ubah' : 'Tambah'],
        ]))" />

    <form id="resident-form" method="POST" novalidate
          action="{{ $editing ? route('staff.database.penduduk.update', $resident) : route('staff.database.penduduk.store') }}" class="space-y-6 max-w-4xl">
        @csrf
        @if($editing) @method('PUT') @endif

        <p class="text-xs text-slate-500"><span class="text-red-500">*</span> wajib diisi</p>

        <fieldset class="panel p-5">
            <legend class="font-display font-bold text-lg px-1">Identitas</legend>
            <div class="grid sm:grid-cols-2 gap-4 mt-3">
                <div>
                    <label for="nik" class="{{ $label }}">NIK @if(! $editing || $canSensitive)<span class="text-red-500">*</span>@endif</label>
                    @if($editing && ! $canSensitive)
                        <input id="nik" type="text" value="{{ $resident->masked_nik }}" disabled class="{{ $field }} bg-slate-50 text-slate-500" aria-describedby="nik-hint">
                        <p id="nik-hint" class="text-xs text-slate-400 mt-1">NIK utuh hanya dapat diubah oleh petugas berizin khusus.</p>
                    @else
                        <input id="nik" name="nik" type="text" inputmode="numeric" maxlength="16" autocomplete="off" required value="{{ old('nik', $resident->nik) }}" class="{{ $field }} font-mono" aria-describedby="nik-hint">
                        <p id="nik-hint" class="text-xs text-slate-400 mt-1">16 digit. Data demo memakai awalan 99.</p>
                    @endif
                    @error('nik')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="name" class="{{ $label }}">Nama lengkap <span class="text-red-500">*</span></label>
                    <input id="name" name="name" type="text" required maxlength="120" value="{{ $v('name') }}" class="{{ $field }}">
                    @error('name')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="gender" class="{{ $label }}">Jenis kelamin <span class="text-red-500">*</span></label>
                    <select id="gender" name="gender" required class="{{ $field }}">
                        <option value="">Pilih…</option>
                        @foreach(\App\Support\ResidentOptions::GENDERS as $code => $text)<option value="{{ $code }}" @selected($v('gender') === $code)>{{ $text }}</option>@endforeach
                    </select>
                    @error('gender')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="birth_date" class="{{ $label }}">Tanggal lahir</label>
                    <input id="birth_date" name="birth_date" type="date" max="{{ now()->toDateString() }}" value="{{ $birth }}" class="{{ $field }}">
                    @error('birth_date')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="birth_place" class="{{ $label }}">Tempat lahir</label>
                    <input id="birth_place" name="birth_place" type="text" maxlength="80" value="{{ $v('birth_place') }}" class="{{ $field }}">
                    @error('birth_place')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="religion" class="{{ $label }}">Agama</label>
                    <select id="religion" name="religion" class="{{ $field }}">
                        <option value="">Pilih…</option>
                        @foreach($opts(\App\Support\ResidentOptions::RELIGIONS, $resident->religion) as $o)<option value="{{ $o }}" @selected($v('religion') === $o)>{{ $o }}</option>@endforeach
                    </select>
                    @error('religion')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="marital_status" class="{{ $label }}">Status perkawinan</label>
                    <select id="marital_status" name="marital_status" class="{{ $field }}">
                        <option value="">Pilih…</option>
                        @foreach($opts(\App\Support\ResidentOptions::MARITAL, $resident->marital_status) as $o)<option value="{{ $o }}" @selected($v('marital_status') === $o)>{{ $o }}</option>@endforeach
                    </select>
                    @error('marital_status')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="panel p-5">
            <legend class="font-display font-bold text-lg px-1">Keluarga &amp; wilayah</legend>
            <div class="grid sm:grid-cols-2 gap-4 mt-3">
                <div class="sm:col-span-2">
                    <label for="family_id" class="{{ $label }}">Keluarga (KK)</label>
                    <select id="family_id" name="family_id" class="{{ $field }}">
                        <option value="">— belum dikaitkan —</option>
                        @foreach($families as $f)
                            <option value="{{ $f->id }}" data-rt="{{ $f->rt }}" data-rw="{{ $f->rw }}" data-dusun="{{ $f->dusun }}" @selected((string) $v('family_id') === (string) $f->id)>
                                {{ $f->demo_id }} — {{ $f->head_name }} (RW {{ $f->rw }}/RT {{ $f->rt }})
                            </option>
                        @endforeach
                    </select>
                    @error('family_id')<p class="{{ $err }}">{{ $message }}</p>@enderror
                    <p class="text-xs text-slate-400 mt-1">Memilih keluarga mengisi dusun, RT, dan RW otomatis. Wilayah penduduk harus sama dengan keluarganya.</p>
                </div>
                <div>
                    <label for="family_relation" class="{{ $label }}">Hubungan dalam keluarga</label>
                    <select id="family_relation" name="family_relation" class="{{ $field }}">
                        <option value="">Pilih…</option>
                        @foreach($opts(\App\Support\ResidentOptions::RELATIONS, $resident->family_relation) as $o)<option value="{{ $o }}" @selected($v('family_relation') === $o)>{{ $o }}</option>@endforeach
                    </select>
                    @error('family_relation')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="dusun" class="{{ $label }}">Dusun</label>
                    <input id="dusun" name="dusun" type="text" maxlength="60" value="{{ $v('dusun') }}" class="{{ $field }}">
                    @error('dusun')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rw" class="{{ $label }}">RW <span class="text-red-500">*</span></label>
                    <input id="rw" name="rw" type="text" inputmode="numeric" maxlength="3" required value="{{ $v('rw') }}" class="{{ $field }}">
                    @error('rw')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="rt" class="{{ $label }}">RT <span class="text-red-500">*</span></label>
                    <input id="rt" name="rt" type="text" inputmode="numeric" maxlength="3" required value="{{ $v('rt') }}" class="{{ $field }}">
                    @error('rt')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="panel p-5">
            <legend class="font-display font-bold text-lg px-1">Pendidikan &amp; pekerjaan</legend>
            <div class="grid sm:grid-cols-2 gap-4 mt-3">
                <div>
                    <label for="education" class="{{ $label }}">Pendidikan terakhir</label>
                    <select id="education" name="education" class="{{ $field }}">
                        <option value="">Pilih…</option>
                        @foreach($opts(\App\Support\ResidentOptions::EDUCATIONS, $resident->education) as $o)<option value="{{ $o }}" @selected($v('education') === $o)>{{ $o }}</option>@endforeach
                    </select>
                    @error('education')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="occupation" class="{{ $label }}">Pekerjaan</label>
                    <input id="occupation" name="occupation" type="text" maxlength="80" value="{{ $v('occupation') }}" class="{{ $field }}">
                    @error('occupation')<p class="{{ $err }}">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        @if($errors->has('confirm_duplicate') || old('confirm_duplicate'))
            <div class="panel p-5 border-l-4 border-amber-400" role="alert">
                <p class="text-sm text-amber-800 dark:text-amber-300 font-semibold mb-2">Kemungkinan data ganda</p>
                @error('confirm_duplicate')<p class="text-sm text-slate-700 dark:text-slate-200 mb-3">{{ $message }}</p>@enderror
                <label class="inline-flex items-center gap-2 text-sm font-semibold">
                    <input type="checkbox" name="confirm_duplicate" value="1" @checked(old('confirm_duplicate')) class="rounded border-slate-300">
                    Tetap simpan — ini orang yang berbeda
                </label>
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-s btn-s-primary"><i data-lucide="save" class="w-4 h-4" aria-hidden="true"></i> {{ $editing ? 'Simpan perubahan' : 'Simpan penduduk' }}</button>
            <a href="{{ $editing ? route('staff.database.penduduk.show', $resident) : route('staff.database.penduduk.index') }}" class="btn-s btn-s-outline" data-leave>Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('resident-form');
        if (!form) return;

        // Pilih keluarga -> isi dusun/RT/RW otomatis.
        var family = document.getElementById('family_id');
        family.addEventListener('change', function () {
            var opt = family.options[family.selectedIndex];
            if (!opt || !opt.value) return;
            ['rt', 'rw', 'dusun'].forEach(function (k) {
                var el = document.getElementById(k);
                if (el && opt.dataset[k]) el.value = opt.dataset[k];
            });
        });

        // Peringatan keluar halaman bila ada perubahan yang belum disimpan.
        var dirty = false, submitting = false;
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('change', function () { dirty = true; });
        form.addEventListener('submit', function () { submitting = true; });
        window.addEventListener('beforeunload', function (e) {
            if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; }
        });
    })();
</script>
@endpush
