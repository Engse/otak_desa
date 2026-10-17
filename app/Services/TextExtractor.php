<?php

namespace App\Services;

use Symfony\Component\Process\Process;

/**
 * Ekstraksi teks dari berkas dokumen.
 *  - TXT/MD/CSV : langsung (mendukung penanda "=== Halaman N ===" untuk nomor halaman)
 *  - DOCX       : membaca word/document.xml lewat ZipArchive
 *  - PDF/JPG/PNG: memanggil python/extract_text.py (PyMuPDF/pypdf + Tesseract OCR)
 *                 bila Python tersedia; kalau tidak, dokumen tetap terindeks
 *                 lewat metadata (judul, kategori, deskripsi) - status "metadata_only".
 */
class TextExtractor
{
    /** @return array{status:string,pages:array<int,array{page:?int,text:string}>} */
    public function extract(string $absolutePath, string $extension): array
    {
        $extension = strtolower($extension);

        try {
            if (in_array($extension, ['txt', 'md', 'csv'], true)) {
                return $this->fromText($absolutePath);
            }

            if ($extension === 'docx') {
                return $this->fromDocx($absolutePath);
            }

            if (in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                return $this->fromPython($absolutePath);
            }
        } catch (\Throwable $e) {
            report($e);

            return ['status' => 'failed', 'pages' => []];
        }

        return ['status' => 'metadata_only', 'pages' => []];
    }

    private function fromText(string $path): array
    {
        $raw = (string) file_get_contents($path);

        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        $pattern = '/^={2,}\s*Halaman\s+(\d+)\s*={2,}\s*$/mi';

        if (! preg_match_all($pattern, $raw, $matches, PREG_OFFSET_CAPTURE)) {
            return ['status' => 'extracted', 'pages' => [['page' => null, 'text' => trim($raw)]]];
        }

        $pages = [];
        $count = count($matches[0]);

        $before = trim(substr($raw, 0, $matches[0][0][1]));
        if ($before !== '') {
            $pages[] = ['page' => null, 'text' => $before];
        }

        for ($i = 0; $i < $count; $i++) {
            $start = $matches[0][$i][1] + strlen($matches[0][$i][0]);
            $end = $i + 1 < $count ? $matches[0][$i + 1][1] : strlen($raw);
            $pages[] = [
                'page' => (int) $matches[1][$i][0],
                'text' => trim(substr($raw, $start, $end - $start)),
            ];
        }

        return ['status' => 'extracted', 'pages' => $pages];
    }

    private function fromDocx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            return ['status' => 'metadata_only', 'pages' => []];
        }

        $zip = new \ZipArchive();

        if ($zip->open($path) !== true) {
            return ['status' => 'failed', 'pages' => []];
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            return ['status' => 'failed', 'pages' => []];
        }

        $xml = preg_replace('/<\/w:p>/', "\n\n", $xml) ?? $xml;
        $xml = preg_replace('/<w:br[^>]*\/>/', "\n", $xml) ?? $xml;
        $xml = preg_replace('/<w:tab\s*\/>/', "\t", $xml) ?? $xml;
        $text = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');

        return ['status' => 'extracted', 'pages' => [['page' => null, 'text' => trim($text)]]];
    }

    private function fromPython(string $path): array
    {
        $script = base_path('python/extract_text.py');

        if (! is_file($script)) {
            return ['status' => 'metadata_only', 'pages' => []];
        }

        try {
            $process = new Process([(string) config('ai.python_bin', 'python3'), $script, $path]);
            $process->setTimeout(90);
            $process->run();
        } catch (\Throwable $e) {
            return ['status' => 'metadata_only', 'pages' => []];
        }

        if (! $process->isSuccessful()) {
            return ['status' => 'metadata_only', 'pages' => []];
        }

        $data = json_decode($process->getOutput(), true);

        if (! is_array($data) || empty($data['pages']) || ! is_array($data['pages'])) {
            return ['status' => 'metadata_only', 'pages' => []];
        }

        $pages = [];
        foreach ($data['pages'] as $page) {
            $pages[] = [
                'page' => isset($page['page']) ? (int) $page['page'] : null,
                'text' => (string) ($page['text'] ?? ''),
            ];
        }

        return ['status' => (string) ($data['status'] ?? 'extracted'), 'pages' => $pages];
    }
}
