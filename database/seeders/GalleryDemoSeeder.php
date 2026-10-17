<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use App\Models\MediaFile;
use App\Models\User;
use App\Support\SeedImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** 12 item galeri dummy (gambar SVG buatan sendiri, bebas hak cipta) di 5 kategori. */
class GalleryDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (GalleryItem::exists()) {
            return;
        }

        $user = User::where('email', 'berita@penambangan.test')->value('id');

        $items = [
            ['kegiatan-desa', 'Kerja Bakti RT 02 RW 01'], ['kegiatan-desa', 'Rapat Koordinasi Bulanan'], ['kegiatan-desa', 'Musyawarah Desa'],
            ['pembangunan', 'Progres Jalan Dusun A'], ['pembangunan', 'Pemasangan Drainase RT 03'], ['pembangunan', 'Penerangan Jalan Umum'],
            ['pelayanan', 'Loket Pelayanan Kantor Desa'], ['pelayanan', 'Sosialisasi Layanan Online'],
            ['sosial', 'Posyandu Balita'], ['sosial', 'Penyaluran Bantuan Sosial'],
            ['budaya', 'Karnaval Kemerdekaan'], ['budaya', 'Pentas Seni Karang Taruna'],
        ];

        foreach ($items as $index => [$category, $title]) {
            $path = SeedImage::store('seed/gallery/'.Str::slug($title).'.svg', $title, $index + 2);

            $media = MediaFile::firstOrCreate(['path' => $path], [
                'disk' => 'public', 'original_name' => basename($path), 'mime_type' => 'image/svg+xml',
                'size' => strlen(SeedImage::svg($title, $index + 2)), 'width' => 1200, 'height' => 750,
                'alt_text' => $title, 'category' => 'galeri', 'uploaded_by' => $user,
            ]);

            GalleryItem::create([
                'title' => $title,
                'category' => $category,
                'caption' => 'Dokumentasi contoh (data demo).',
                'media_id' => $media->id,
                'taken_at' => now()->subDays(3 + $index * 6)->toDateString(),
                'is_published' => true,
                'sort_order' => $index,
                'created_by' => $user,
            ]);
        }
    }
}
