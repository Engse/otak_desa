<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\DataQualityService;
use App\Support\Csv;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pemeriksaan Kualitas Data: temuan nyata yang dihitung dari database (bukan angka tetap).
 * Ditambahkan: NIK tidak valid, tanggal lahir tidak masuk akal, dan ekspor laporan CSV.
 */
class DataQualityController extends Controller
{
    public function index(DataQualityService $quality)
    {
        return view('staff.database.kualitas', [
            'stats'         => $quality->summary(),
            'incomplete'    => $quality->incompleteResidents(),
            'duplicates'    => $quality->duplicateGroups(),
            'mismatches'    => $quality->regionMismatches(),
            'noHead'        => $quality->familiesWithoutHead(),
            'emptyFamilies' => $quality->familiesWithoutMembers(),
            // Tambahan: validasi data science
            'invalidNiks'      => $quality->invalidNiks(),
            'invalidBirthDates' => $quality->invalidBirthDates(),
        ]);
    }

    /** Ekspor laporan kualitas data ke CSV (semua temuan dalam satu file). */
    public function export(DataQualityService $quality): StreamedResponse
    {
        $rows    = $quality->exportReport();
        $filename = 'kualitas-data-demo-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM — agar Excel baca UTF-8
            fputcsv($out, ['Kategori', 'ID Penduduk', 'Nama', 'Masalah Terdeteksi', 'Waktu Diperiksa'], ',', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($out, Csv::row(array_values($row)), ',', '"', '\\');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
