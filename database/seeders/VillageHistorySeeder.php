<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VillageHistory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Riwayat pembangunan Desa Penambangan, Kecamatan Balongbendo, Kabupaten
 * Sidoarjo - dirangkum dari arsip BPD Desa Penambangan, pemberitaan resmi
 * Pemkab Sidoarjo, dan liputan media seputar program TMMD & revitalisasi
 * sungai desa (ditulis ulang, bukan kutipan langsung sumber).
 */
class VillageHistorySeeder extends Seeder
{
    public function run(): void
    {
        $author = User::where('role', 'kades')->first() ?? User::first();

        $histories = [
            [
                'title' => 'Berdirinya Pasar Penambangan (Pasar Surungan)',
                'year' => '1912',
                'category' => 'sejarah',
                'description' => 'Pasar Penambangan, yang oleh warga sekitar lebih dikenal dengan nama Pasar Surungan, mulai berdiri di atas lahan seluas kurang lebih 3.400 meter persegi di tepi Kali Surabaya dan Kali Pelayaran. Berdasarkan catatan surat tanah (kretek) yang masih tersimpan, keberadaannya menjadikan pasar ini salah satu pasar tradisional tertua di Kabupaten Sidoarjo. Nama "Surungan" dipercaya berasal dari kebiasaan pedagang dan pembeli yang menyeberangi sungai dengan tambang (rakit) dan kerap berhenti sejenak di tengah sungai.',
                'order_number' => 1,
            ],
            [
                'title' => 'Masuk Nominasi Program Revitalisasi Sungai SIDO RESIK',
                'year' => '2023',
                'category' => 'prestasi',
                'description' => 'Desa Penambangan terpilih sebagai salah satu dari 10 nominasi dalam program Revitalisasi Fungsi Kali (SIDO RESIK) yang digagas Pemerintah Kabupaten Sidoarjo. Aliran Kali Mangetan yang jernih dan memiliki spot menyerupai arum jeram mendorong pemerintah desa bersama pengurus RT/RW, PKK, dan Karang Taruna mengembangkan kawasan tersebut menjadi destinasi wisata sungai bernama Mangetan Kanal.',
                'order_number' => 2,
            ],
            [
                'title' => 'Pelaksanaan TNI Manunggal Membangun Desa (TMMD) ke-120',
                'year' => '2024',
                'period' => '8 Mei – 6 Juni 2024',
                'category' => 'pembangunan',
                'description' => 'Selama 30 hari, Desa Penambangan menjadi lokasi pelaksanaan TMMD ke-120 Tahun Anggaran 2024. Sekitar 150 personel gabungan TNI, Polri, dan instansi Pemerintah Kabupaten Sidoarjo dikerahkan untuk mempercepat pembangunan infrastruktur desa, dengan puluhan rumah warga turut menjadi tempat tinggal sementara satuan tugas selama program berlangsung.',
                'order_number' => 3,
            ],
            [
                'title' => 'Peresmian Pasar Wisata Surungan',
                'year' => '2025',
                'category' => 'pembangunan',
                'description' => 'Pasar Surungan yang telah berdiri lebih dari seabad diresmikan kembali sebagai Pasar Wisata Surungan oleh Kepala Dinas Pemuda, Olahraga, Kebudayaan, dan Pariwisata Kabupaten Sidoarjo. Peresmian ini menandai babak baru pelestarian pasar bersejarah tersebut sekaligus penguatan potensi wisata sungai dan ekonomi lokal warga Desa Penambangan.',
                'order_number' => 4,
            ],
        ];

        foreach ($histories as $history) {
            VillageHistory::updateOrCreate(
                ['slug' => Str::slug($history['title'])],
                $history + ['slug' => Str::slug($history['title']), 'created_by' => $author?->id]
            );
        }
    }
}
