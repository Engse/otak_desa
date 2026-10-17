<?php

namespace Database\Seeders;

use App\Models\Resident;
use App\Models\ResidentArchive;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Arsip warga DUMMY (berkas teks palsu di penyimpanan privat, bukan dokumen kependudukan asli). */
class ArchiveDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (ResidentArchive::exists()) {
            return;
        }

        $archivist = User::where('email', 'administrasi@penambangan.test')->value('id') ?? User::value('id');

        foreach (Resident::orderBy('id')->limit(4)->get() as $resident) {
            foreach (['Kartu Keluarga (KK)', 'Kartu Tanda Penduduk (KTP)'] as $document) {
                $path = 'archives/seed/'.$resident->nik.'-'.strtolower(preg_replace('/[^A-Za-z]/', '', $document)).'.txt';
                Storage::disk('local')->put($path, "ARSIP DUMMY - {$document} atas nama {$resident->name}. Bukan dokumen kependudukan asli.");

                ResidentArchive::create([
                    'nik' => $resident->nik,
                    'resident_name' => $resident->name,
                    'document_name' => $document,
                    'file_path' => $path,
                    'file_type' => 'txt',
                    'description' => 'Arsip contoh (data demo).',
                    'archived_by' => $archivist,
                    'archived_at' => now()->subDays(mt_rand(5, 60)),
                ]);
            }
        }
    }
}
