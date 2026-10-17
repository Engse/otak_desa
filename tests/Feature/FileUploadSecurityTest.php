<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileUploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
        $this->loginAs('berita@penambangan.test');
    }

    private function upload($file)
    {
        return $this->post(route('staff.media.store'), ['file' => $file], ['Accept' => 'application/json']);
    }

    public function test_script_disguised_as_image_is_rejected(): void
    {
        $this->upload(UploadedFile::fake()->createWithContent('evil.jpg', '<?php system($_GET["c"]); ?>'))->assertStatus(422);

        $this->assertSame(0, MediaFile::count());
    }

    public function test_svg_and_other_non_raster_images_are_rejected(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->upload(UploadedFile::fake()->createWithContent('x.svg', $svg))->assertStatus(422);
        $this->upload(UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'))->assertStatus(422);
        $this->assertSame(0, MediaFile::count());
    }

    public function test_oversized_images_are_rejected(): void
    {
        $this->upload(UploadedFile::fake()->create('besar.jpg', 5000, 'image/jpeg'))->assertStatus(422);
    }

    public function test_valid_image_is_renamed_and_recorded(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        $response = $this->upload(UploadedFile::fake()->image('Foto Kegiatan Penting.png', 800, 600))->assertOk()->assertJsonPath('ok', true);

        $media = MediaFile::firstOrFail();
        $this->assertMatchesRegularExpression('#^media/\d{4}/\d{2}/[0-9a-f\-]{36}\.png$#', $media->path);
        $this->assertSame('image/png', $media->mime_type);
        $this->assertSame(800, $media->width);
        Storage::disk('public')->assertExists($media->path);
        $this->assertNotNull($response->json('files.0.url'));
    }

    public function test_media_upload_requires_news_permission(): void
    {
        $this->loginAs('staff@penambangan.test');

        $this->upload(UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg'))->assertForbidden();
    }

    public function test_media_in_use_cannot_be_deleted(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        $this->loginAs('kades@penambangan.test');
        $this->upload(UploadedFile::fake()->image('a.jpg', 600, 400));
        $media = MediaFile::firstOrFail();
        \App\Models\News::create(['title' => 'T', 'slug' => 't', 'excerpt' => 'e', 'content' => 'c', 'category' => 'Lainnya', 'image_path' => $media->path, 'status' => 'draft', 'source_type' => 'internal']);

        $this->delete(route('staff.media.destroy', $media->id))->assertSessionHas('error');
        $this->assertSame(1, MediaFile::count());
    }

    public function test_private_files_are_not_served_from_the_public_storage_url(): void
    {
        $document = $this->makeDocument(['access_level' => 'staff']);

        $this->get('/storage/'.$document->file_path)->assertNotFound();
        Storage::disk('public')->assertMissing($document->file_path);
    }
}
