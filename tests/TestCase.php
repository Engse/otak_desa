<?php

namespace Tests;

use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Services\DocumentIngestionService;
use Database\Seeders\DocumentCategorySeeder;
use Database\Seeders\LetterTypeSeeder;
use Database\Seeders\NewsCategorySeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\StaffRoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tidak pernah menulis ke storage sungguhan saat pengujian.
        Storage::fake('local');
        Storage::fake('public');
    }

    /** Peran, izin, kategori, jenis surat, dan akun demo (kades@/staff@/berita@... penambangan.test). */
    protected function seedBasics(): void
    {
        $this->seed([
            StaffRoleSeeder::class, PermissionSeeder::class, DocumentCategorySeeder::class,
            NewsCategorySeeder::class, LetterTypeSeeder::class, UserSeeder::class,
        ]);
    }

    protected function loginAs(string $email): User
    {
        $user = User::where('email', $email)->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    /** Dokumen dengan berkas teks privat + indeks RAG (chunk & embedding). */
    protected function makeDocument(array $attributes = [], string $text = "=== Halaman 1 ===\nIsi dokumen uji."): Document
    {
        $path = 'documents/test/'.Str::random(8).'.txt';
        Storage::disk('local')->put($path, $text);

        $title = $attributes['title'] ?? 'Dokumen Uji';

        $document = Document::create($attributes + [
            'category_id' => DocumentCategory::first()->id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'description' => 'Deskripsi dokumen uji',
            'file_path' => $path,
            'file_name' => 'uji.txt',
            'file_type' => 'txt',
            'file_size' => strlen($text),
            'period' => 'Tahun 2026',
            'year' => 2026,
            'access_level' => 'public',
            'status' => 'published',
            'uploaded_by' => User::first()->id,
            'published_at' => now(),
        ]);

        app(DocumentIngestionService::class)->ingest($document);

        return $document;
    }
}
