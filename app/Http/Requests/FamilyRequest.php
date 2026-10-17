<?php

namespace App\Http\Requests;

use App\Models\Family;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi tambah/ubah keluarga (KK DEMO). Izin dijaga middleware pada route. */
class FamilyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function family(): ?Family
    {
        $route = $this->route('family');

        return $route instanceof Family ? $route : null;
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
        if (is_string($this->input('no_kk'))) {
            $merge['no_kk'] = preg_replace('/\D/', '', $this->input('no_kk'));
        }
        if (is_string($this->input('head_name'))) {
            $merge['head_name'] = preg_replace('/\s+/', ' ', trim($this->input('head_name')));
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        $current = $this->family();

        // Seperti NIK: No. KK utuh hanya boleh dikirim ulang oleh pemegang resident.sensitive saat mengubah.
        $noKk = ['required', 'digits:16', Rule::unique('families', 'no_kk')->ignore($current?->id)];
        if ($current && ! $this->user()?->hasPermission('resident.sensitive')) {
            $noKk = ['prohibited'];
        }

        return [
            'no_kk' => $noKk,
            'head_name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'rt' => ['required', 'regex:/^\d{1,3}$/'],
            'rw' => ['required', 'regex:/^\d{1,3}$/'],
            'dusun' => ['required', 'string', 'max:60'],
        ];
    }

    public function attributes(): array
    {
        return [
            'no_kk' => 'No. KK',
            'head_name' => 'nama kepala keluarga',
            'address' => 'alamat',
            'rt' => 'RT',
            'rw' => 'RW',
            'dusun' => 'dusun',
        ];
    }
}
