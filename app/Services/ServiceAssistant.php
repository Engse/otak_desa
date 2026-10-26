<?php

namespace App\Services;

use App\Models\LetterType;

/**
 * DESA SERVICE AI (berbasis data terstruktur, tanpa mengarang):
 *  - answer()        : jawab persyaratan/lama proses layanan dari katalog layanan.
 *  - completeness()  : cek kelengkapan berkas terhadap persyaratan jenis surat.
 *  - classify()      : klasifikasi jenis berkas dari nama/isi teks (aturan kata kunci).
 * Semua jawaban bersumber dari tabel letter_types, bukan dari pengetahuan umum.
 */
class ServiceAssistant
{
    private const GENERIC_WORDS = ['surat', 'keterangan', 'pengantar', 'ajukan', 'buat', 'bikin', 'untuk'];

    /** @return array{reply:string,sources:array<int,array<string,mixed>>,found:bool}|null */
    public function answer(string $question): ?array
    {
        $q = mb_strtolower($question);
        $types = LetterType::where('is_active', true)->orderBy('name')->get();

        if ($types->isEmpty()) {
            return null;
        }

        $best = null;
        $bestScore = 0;

        foreach ($types as $type) {
            $score = 0;
            $name = mb_strtolower(preg_replace('/\(.*?\)/u', '', $type->name) ?? $type->name);

            foreach (preg_split('/[^\p{L}\p{N}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                if (mb_strlen($word) >= 4 && ! in_array($word, self::GENERIC_WORDS, true) && str_contains($q, $word)) {
                    $score += 2;
                }
            }

            if (preg_match('/\b'.preg_quote(mb_strtolower($type->code), '/').'\b/u', $q)) {
                $score += 3;
            }

            if ($score > $bestScore) {
                $best = $type;
                $bestScore = $score;
            }
        }

        if ($best) {
            $requirements = collect((array) $best->requirements);
            $lines = $requirements->isNotEmpty()
                ? $requirements->values()->map(fn ($r, $i) => ($i + 1).'. '.$r)->implode("\n")
                : 'Persyaratan belum dicantumkan. Silakan hubungi kantor desa.';

            $days = $best->processing_days;
            $daysText = $days ? "\n\n⏱️ Estimasi selesai: **{$days} hari kerja** (setelah berkas lengkap)." : '';

            return [
                'reply' => "**Persyaratan {$best->name}:**\n{$lines}{$daysText}\n\nAjukan di menu **Layanan → Permohonan Surat**.",
                'sources' => [[
                    'title' => 'Katalog Layanan — '.$best->name,
                    'url' => route('public.layanan.ajukan', ['jenis' => $best->code]),
                ]],
                'found' => true,
            ];
        }

        if (preg_match('/(layanan|surat)\s+apa|jenis\s+(layanan|surat)|daftar\s+(layanan|surat)/u', $q)) {
            $list = $types->map(fn ($t) => '- '.$t->name)->implode("\n");

            return [
                'reply' => "Layanan surat yang tersedia:\n{$list}\n\nTanyakan \"persyaratan\" untuk salah satu jenis surat di atas.",
                'sources' => [['title' => 'Katalog Layanan Desa', 'url' => route('public.layanan.index')]],
                'found' => true,
            ];
        }

        return null;
    }

    /**
     * @param  array<int, string>  $uploadedLabels  label berkas yang diunggah (mis. KTP, KK)
     * @return array{complete:bool,missing:array<int,string>,text:string}
     */
    public function completeness(LetterType $type, array $uploadedLabels): array
    {
        $uploaded = array_map('mb_strtolower', $uploadedLabels);
        $missing = [];

        foreach ((array) $type->requirements as $requirement) {
            $needle = mb_strtolower(strtok((string) $requirement, ' ') ?: (string) $requirement);
            $found = false;
            foreach ($uploaded as $label) {
                if (str_contains($label, $needle)) {
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $missing[] = (string) $requirement;
            }
        }

        $text = $missing
            ? 'Pemeriksaan otomatis (berbasis aturan): berkas belum lengkap. Belum terlampir: '.implode(', ', $missing).'.'
            : 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.';

        return ['complete' => $missing === [], 'missing' => $missing, 'text' => $text];
    }

    /** Klasifikasi sederhana jenis berkas dari nama file/isi teks. */
    public function classify(string $filename, ?string $text = null): string
    {
        $haystack = mb_strtolower($filename.' '.mb_substr((string) $text, 0, 600));
        $rules = [
            'KTP' => ['ktp', 'nomor induk kependudukan', 'e-ktp'],
            'KK' => ['kartu keluarga', ' kk ', '_kk', 'kk_', 'kk.'],
            'Akta Kelahiran' => ['akta', 'kelahiran'],
            'Surat Pengantar RT/RW' => ['pengantar', 'rt', 'rw'],
            'Foto Lokasi Usaha' => ['usaha', 'lokasi', 'toko'],
        ];

        foreach ($rules as $label => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains(' '.$haystack, $keyword)) {
                    return $label;
                }
            }
        }

        return 'Dokumen Pendukung';
    }
}
