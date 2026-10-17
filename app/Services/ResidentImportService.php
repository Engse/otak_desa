<?php

namespace App\Services;

use App\Models\Family;
use App\Models\Resident;
use App\Support\ResidentOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Import penduduk dari CSV: parse -> validasi per baris -> (konfirmasi petugas) -> simpan dalam SATU transaksi.
 *
 * Hanya CSV (koma atau titik-koma; UTF-8). XLSX BELUM didukung karena tidak ada pustaka spreadsheet di
 * dependensi project dan tidak ada akses jaringan untuk menambahkannya.
 *
 * Keluarga dirujuk lewat ID DEMO keluarga (kolom id_keluarga, mis. DEMO-KK-0001), bukan No. KK,
 * sehingga berkas impor tidak perlu memuat nomor KK.
 */
class ResidentImportService
{
    public const MAX_ROWS = 1000;

    /** Kolom CSV (kunci) -> kolom database. */
    public const COLUMNS = [
        'nik' => 'nik',
        'nama' => 'name',
        'jenis_kelamin' => 'gender',
        'tempat_lahir' => 'birth_place',
        'tanggal_lahir' => 'birth_date',
        'agama' => 'religion',
        'pendidikan' => 'education',
        'pekerjaan' => 'occupation',
        'status_kawin' => 'marital_status',
        'hubungan_keluarga' => 'family_relation',
        'id_keluarga' => 'family_demo_id',
        'rt' => 'rt',
        'rw' => 'rw',
        'dusun' => 'dusun',
    ];

    /** Isi berkas contoh yang bisa diunduh (data fiktif; NIK diawali 99). */
    public static function templateRows(): array
    {
        return [
            array_keys(self::COLUMNS),
            ['9900000000009001', 'Contoh Nama Satu', 'L', 'Sidoarjo', '1990-05-17', 'Islam', 'SMA/Sederajat', 'Wiraswasta', 'Kawin', 'Kepala Keluarga', 'DEMO-KK-0001', '01', '01', 'Dusun A'],
            ['9900000000009002', 'Contoh Nama Dua', 'P', 'Surabaya', '1992-11-03', 'Islam', 'Sarjana (S1)', 'Guru', 'Kawin', 'Istri/Suami', 'DEMO-KK-0001', '01', '01', 'Dusun A'],
        ];
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, valid: int, invalid: int, fatal: ?string}
     *                                                                                                  rows[]: ['line' => int, 'data' => array, 'errors' => string[]]
     */
    public function parse(string $absolutePath): array
    {
        $result = ['rows' => [], 'valid' => 0, 'invalid' => 0, 'fatal' => null];

        $handle = @fopen($absolutePath, 'r');
        if (! $handle) {
            $result['fatal'] = 'Berkas tidak dapat dibaca.';

            return $result;
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            $result['fatal'] = 'Berkas kosong.';

            return $result;
        }
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv(rtrim($firstLine, "\r\n"), $delimiter, '"', '\\'));
        $missing = array_diff(array_keys(self::COLUMNS), $header);
        if ($missing) {
            fclose($handle);
            $result['fatal'] = 'Kolom wajib tidak ditemukan pada header: '.implode(', ', $missing).'. Unduh berkas contoh untuk format yang benar.';

            return $result;
        }

        $families = Family::pluck('id', 'demo_id');
        $familyRegion = Family::get(['id', 'rt', 'rw', 'dusun'])->keyBy('id');
        $familiesWithHead = Resident::active()->where('family_relation', 'Kepala Keluarga')->whereNotNull('family_id')->pluck('family_id')->flip();
        $seenNik = [];
        $line = 1;

        while (($cells = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $line++;
            if ($cells === [null] || (count($cells) === 1 && trim((string) $cells[0]) === '')) {
                continue; // baris kosong
            }

            if (count($result['rows']) >= self::MAX_ROWS) {
                $result['fatal'] = 'Maksimal '.self::MAX_ROWS.' baris data per impor. Pecah berkas menjadi beberapa bagian.';
                break;
            }

            $raw = [];
            foreach ($header as $i => $name) {
                if (isset(self::COLUMNS[$name])) {
                    $raw[self::COLUMNS[$name]] = trim((string) ($cells[$i] ?? ''));
                }
            }

            $data = $this->normalize($raw);
            $errors = $this->validateRow($data);

            if (! $errors) {
                if (isset($seenNik[$data['nik']])) {
                    $errors[] = "NIK sama dengan baris {$seenNik[$data['nik']]} pada berkas ini.";
                }
                $seenNik[$data['nik']] ??= $line;

                if ($data['family_demo_id'] !== null) {
                    $familyId = $families[$data['family_demo_id']] ?? null;
                    if (! $familyId) {
                        $errors[] = "ID keluarga {$data['family_demo_id']} tidak ditemukan.";
                    } else {
                        $data['family_id'] = $familyId;
                        $region = $familyRegion[$familyId];
                        if ($region->rt !== $data['rt'] || $region->rw !== $data['rw']) {
                            $errors[] = "RT/RW harus sama dengan keluarga {$data['family_demo_id']} (RW {$region->rw} RT {$region->rt}).";
                        }
                        if ($data['family_relation'] === 'Kepala Keluarga') {
                            if (isset($familiesWithHead[$familyId])) {
                                $errors[] = "Keluarga {$data['family_demo_id']} sudah memiliki kepala keluarga.";
                            } else {
                                $familiesWithHead[$familyId] = true;
                            }
                        }
                    }
                }
            }

            $errors ? $result['invalid']++ : $result['valid']++;
            $result['rows'][] = ['line' => $line, 'data' => $data, 'errors' => $errors];
        }

        fclose($handle);

        if (! $result['rows'] && ! $result['fatal']) {
            $result['fatal'] = 'Tidak ada baris data pada berkas.';
        }

        return $result;
    }

    /**
     * Simpan hanya baris valid, semuanya dalam satu transaksi (gagal satu = batal semua).
     *
     * @param  array<int, array<string, mixed>>  $rows  hasil parse()['rows']
     * @return array{created: int, skipped: int}
     */
    public function commit(array $rows): array
    {
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, &$created, &$skipped) {
            foreach ($rows as $row) {
                if ($row['errors']) {
                    $skipped++;

                    continue;
                }

                $attributes = $row['data'];
                unset($attributes['family_demo_id']);

                $resident = Resident::create($attributes + ['is_active' => true, 'data_status' => 'needs_verification']);
                $resident->update(['demo_id' => Resident::demoIdFor($resident->id)]);
                $created++;
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** @param  array<string, string>  $raw */
    private function normalize(array $raw): array
    {
        $blank = fn (?string $v): ?string => ($v === null || trim($v) === '') ? null : trim($v);

        $rt = preg_replace('/\D/', '', $raw['rt'] ?? '');
        $rw = preg_replace('/\D/', '', $raw['rw'] ?? '');

        return [
            'nik' => preg_replace('/\D/', '', $raw['nik'] ?? ''),
            'name' => preg_replace('/\s+/', ' ', trim($raw['name'] ?? '')),
            'gender' => strtoupper(trim($raw['gender'] ?? '')),
            'birth_place' => $blank($raw['birth_place'] ?? null),
            'birth_date' => $blank($raw['birth_date'] ?? null),
            'religion' => $blank($raw['religion'] ?? null),
            'education' => $blank($raw['education'] ?? null),
            'occupation' => $blank($raw['occupation'] ?? null),
            'marital_status' => $blank($raw['marital_status'] ?? null),
            'family_relation' => $blank($raw['family_relation'] ?? null),
            'family_demo_id' => $blank($raw['family_demo_id'] ?? null),
            'family_id' => null,
            'rt' => $rt !== '' && strlen($rt) <= 3 ? str_pad($rt, 2, '0', STR_PAD_LEFT) : ($raw['rt'] ?? ''),
            'rw' => $rw !== '' && strlen($rw) <= 3 ? str_pad($rw, 2, '0', STR_PAD_LEFT) : ($raw['rw'] ?? ''),
            'dusun' => $blank($raw['dusun'] ?? null),
        ];
    }

    /** @return string[] */
    private function validateRow(array $data): array
    {
        $validator = Validator::make($data, [
            'nik' => ['required', 'digits:16', 'unique:residents,nik'],
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['required', 'in:L,P'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'religion' => ['nullable', 'in:'.implode(',', ResidentOptions::RELIGIONS)],
            'education' => ['nullable', 'in:'.implode(',', ResidentOptions::EDUCATIONS)],
            'occupation' => ['nullable', 'string', 'max:80'],
            'marital_status' => ['nullable', 'in:'.implode(',', ResidentOptions::MARITAL)],
            'family_relation' => ['nullable', 'in:'.implode(',', ResidentOptions::RELATIONS)],
            'family_demo_id' => ['nullable', 'string', 'max:20'],
            'rt' => ['required', 'regex:/^\d{1,3}$/'],
            'rw' => ['required', 'regex:/^\d{1,3}$/'],
            'dusun' => ['nullable', 'string', 'max:60'],
        ], [], [
            'nik' => 'NIK', 'name' => 'nama', 'gender' => 'jenis kelamin', 'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir', 'religion' => 'agama', 'education' => 'pendidikan', 'occupation' => 'pekerjaan',
            'marital_status' => 'status kawin', 'family_relation' => 'hubungan keluarga', 'family_demo_id' => 'id keluarga',
            'rt' => 'RT', 'rw' => 'RW', 'dusun' => 'dusun',
        ]);

        return $validator->errors()->all();
    }
}
