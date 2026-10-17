<?php

namespace Database\Seeders;

use App\Models\LetterType;
use Illuminate\Database\Seeder;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Surat Keterangan Domisili', 'code' => 'SKD', 'processing_days' => 1, 'requirements' => ['KTP', 'KK']],
            ['name' => 'Surat Keterangan Tidak Mampu (SKTM)', 'code' => 'SKTM', 'processing_days' => 2, 'requirements' => ['KTP', 'KK', 'Surat Pengantar RT/RW']],
            ['name' => 'Surat Keterangan Usaha (SKU)', 'code' => 'SKU', 'processing_days' => 3, 'requirements' => ['KTP', 'KK', 'Foto Lokasi Usaha']],
            ['name' => 'Surat Pengantar Nikah', 'code' => 'N1', 'processing_days' => 2, 'requirements' => ['KTP', 'KK', 'Akta Kelahiran']],
            ['name' => 'Surat Pengantar SKCK', 'code' => 'SKCK', 'processing_days' => 1, 'requirements' => ['KTP', 'KK']],
            ['name' => 'Surat Keterangan Kelahiran', 'code' => 'SKL', 'processing_days' => 2, 'requirements' => ['Surat Keterangan Bidan/RS', 'KK']],
            ['name' => 'Surat Keterangan Kematian', 'code' => 'SKM', 'processing_days' => 1, 'requirements' => ['KTP Almarhum/ah', 'KK']],
        ];

        foreach ($types as $type) {
            LetterType::updateOrCreate(['code' => $type['code']], $type + ['is_active' => true]);
        }
    }
}
