<?php

namespace App\Http\Requests;

use App\Models\Family;
use App\Models\Resident;
use App\Support\ResidentOptions;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi tambah/ubah penduduk (satu kelas untuk store & update).
 *
 * Aturan antar-field (relasi keluarga & wilayah, kepala keluarga ganda, duplikasi) dijalankan di
 * withValidator() SETELAH aturan dasar lolos, sehingga pesan error tidak bertumpuk.
 */
class ResidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Izin dijaga middleware 'permission:' pada route (resident.create / resident.edit).
        return true;
    }

    /** Penduduk yang sedang diubah (null saat tambah). */
    public function resident(): ?Resident
    {
        $route = $this->route('resident');

        return $route instanceof Resident ? $route : null;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['rt', 'rw'] as $key) {
            $value = trim((string) $this->input($key));
            if ($value !== '' && ctype_digit($value) && strlen($value) <= 3) {
                $merge[$key] = str_pad($value, 2, '0', STR_PAD_LEFT);
            }
        }
        if (is_string($this->input('name'))) {
            $merge['name'] = preg_replace('/\s+/', ' ', trim($this->input('name')));
        }
        if (is_string($this->input('nik'))) {
            $merge['nik'] = preg_replace('/\D/', '', $this->input('nik'));
        }
        // Normalkan ke Y-m-d (rule "date" menerima format bebas; pencarian duplikat butuh format pasti).
        if (is_string($this->input('birth_date')) && trim($this->input('birth_date')) !== '') {
            try {
                $merge['birth_date'] = Carbon::parse($this->input('birth_date'))->toDateString();
            } catch (\Throwable) {
                // biarkan apa adanya: rule "date" akan menolaknya dengan pesan yang jelas
            }
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        $current = $this->resident();

        // NIK: wajib saat tambah. Saat ubah, hanya pemegang izin resident.sensitive yang boleh
        // mengirimnya (formulir tidak menampilkan NIK utuh kepada petugas tanpa izin itu).
        $nik = ['required', 'digits:16', Rule::unique('residents', 'nik')->ignore($current?->id)];
        if ($current && ! $this->user()?->hasPermission('resident.sensitive')) {
            $nik = ['prohibited'];
        }

        return [
            'nik' => $nik,
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['required', Rule::in(array_keys(ResidentOptions::GENDERS))],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'religion' => ['nullable', Rule::in(ResidentOptions::RELIGIONS)],
            'education' => ['nullable', Rule::in(ResidentOptions::EDUCATIONS)],
            'occupation' => ['nullable', 'string', 'max:80'],
            'marital_status' => ['nullable', Rule::in(ResidentOptions::MARITAL)],
            'family_id' => ['nullable', 'integer', 'exists:families,id'],
            'family_relation' => ['nullable', Rule::in(ResidentOptions::RELATIONS)],
            'rt' => ['required', 'regex:/^\d{1,3}$/'],
            'rw' => ['required', 'regex:/^\d{1,3}$/'],
            'dusun' => ['nullable', 'string', 'max:60'],
            'confirm_duplicate' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'name' => 'nama',
            'gender' => 'jenis kelamin',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'religion' => 'agama',
            'education' => 'pendidikan',
            'occupation' => 'pekerjaan',
            'marital_status' => 'status perkawinan',
            'family_id' => 'keluarga',
            'family_relation' => 'hubungan keluarga',
            'rt' => 'RT',
            'rw' => 'RW',
            'dusun' => 'dusun',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $current = $this->resident();
            $family = $this->filled('family_id') ? Family::find($this->integer('family_id')) : null;

            // 1. Wilayah penduduk harus sama dengan wilayah keluarganya.
            if ($family) {
                if ($family->rt !== $this->input('rt') || $family->rw !== $this->input('rw')) {
                    $v->errors()->add('rt', "RT/RW harus sama dengan keluarga {$family->demo_id} (RW {$family->rw} RT {$family->rt}).");
                } elseif ($this->filled('dusun') && $family->dusun && $family->dusun !== $this->input('dusun')) {
                    $v->errors()->add('dusun', "Dusun harus sama dengan keluarga {$family->demo_id} ({$family->dusun}).");
                }
            }

            // 2. Satu keluarga hanya boleh punya satu kepala keluarga aktif.
            if ($family && $this->input('family_relation') === 'Kepala Keluarga') {
                $other = Resident::active()->where('family_id', $family->id)
                    ->where('family_relation', 'Kepala Keluarga')
                    ->when($current, fn ($q) => $q->where('id', '<>', $current->id))
                    ->first();
                if ($other) {
                    $v->errors()->add('family_relation', "Keluarga ini sudah memiliki kepala keluarga ({$other->name}).");
                }
            }

            // 3. Pencegahan duplikasi: nama + tanggal lahir + jenis kelamin sama (kecuali dikonfirmasi).
            if (! $this->boolean('confirm_duplicate') && $this->filled('birth_date')) {
                $duplicate = Resident::active()
                    ->whereRaw('LOWER(name) = ?', [Str::lower((string) $this->input('name'))])
                    ->whereDate('birth_date', $this->input('birth_date'))
                    ->where('gender', $this->input('gender'))
                    ->when($current, fn ($q) => $q->where('id', '<>', $current->id))
                    ->first();
                if ($duplicate) {
                    $v->errors()->add('confirm_duplicate', "Penduduk dengan nama, tanggal lahir, dan jenis kelamin yang sama sudah ada ({$duplicate->demo_id}). Centang \"Tetap simpan\" bila ini orang yang berbeda.");
                }
            }
        });
    }
}
