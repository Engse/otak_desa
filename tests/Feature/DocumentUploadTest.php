<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    private function payload(array $override = []): array
    {
        return $override + [
            'title' => 'APBDes Uji 2026',
            'category_id' => DocumentCategory::where('slug', 'apbdes')->value('id'),
            'description' => 'Dokumen uji',
            'period' => 'Tahun 2026',
            'tags' => 'anggaran, uji',
            'access_level' => 'public',
            'status' => 'published',
            'file' => UploadedFile::fake()->createWithContent('apbdes.txt', "=== Halaman 1 ===\nAnggaran pembangunan jalan Rp 350.000.000.\n=== Halaman 2 ===\nPenanggung jawab kegiatan adalah Dewi Lestari."),
        ];
    }

    public function test_authorized_staff_can_upload_and_document_is_indexed(): void
    {
        $this->loginAs('administrasi@penambangan.test');

        $this->post(route('staff.knowledge.store'), $this->payload())->assertRedirect();

        $document = Document::firstOrFail();
        $this->assertSame('txt', $document->file_type);
        $this->assertSame(2026, $document->year);
        $this->assertSame(['anggaran', 'uji'], $document->tags);
        $this->assertSame('extracted', $document->extraction_status);
        $this->assertSame(2, $document->page_count);
        $this->assertGreaterThan(0, $document->chunks()->count());
        $this->assertTrue($document->chunks()->where('page_number', 2)->exists());
        $this->assertNotNull($document->chunks()->first()->embedding);
    }

    public function test_file_is_stored_privately_with_random_name(): void
    {
        $this->loginAs('administrasi@penambangan.test');
        $this->post(route('staff.knowledge.store'), $this->payload());

        $document = Document::firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        Storage::disk('public')->assertMissing($document->file_path);
        $this->assertStringNotContainsString('apbdes.txt', $document->file_path);
    }

    public function test_dangerous_or_unsupported_file_types_are_rejected(): void
    {
        $this->loginAs('administrasi@penambangan.test');

        foreach (['evil.php' => 'application/x-php', 'run.exe' => 'application/x-msdownload', 'page.html' => 'text/html'] as $name => $mime) {
            $this->post(route('staff.knowledge.store'), $this->payload(['file' => UploadedFile::fake()->create($name, 10, $mime)]))
                ->assertSessionHasErrors('file');
        }

        $this->assertSame(0, Document::count());
    }

    public function test_file_over_10mb_is_rejected(): void
    {
        $this->loginAs('administrasi@penambangan.test');

        $this->post(route('staff.knowledge.store'), $this->payload(['file' => UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf')]))
            ->assertSessionHasErrors('file');
    }

    public function test_staff_without_upload_permission_is_forbidden(): void
    {
        $this->loginAs('berita@penambangan.test');

        $this->post(route('staff.knowledge.store'), $this->payload())->assertForbidden();
        $this->get(route('staff.knowledge.index'))->assertForbidden();
    }

    public function test_public_document_can_be_downloaded_by_anyone(): void
    {
        $document = $this->makeDocument();

        $this->get(route('public.knowledge.file', $document->slug))->assertOk();
        $this->get(route('public.knowledge.show', $document->slug))->assertOk()->assertSee('Dokumen Uji');
    }

    public function test_internal_document_is_not_reachable_from_public_routes(): void
    {
        $document = $this->makeDocument(['title' => 'Dokumen Internal', 'access_level' => 'staff']);

        $this->get(route('public.knowledge.file', $document->slug))->assertNotFound();
        $this->get(route('public.knowledge.show', $document->slug))->assertNotFound();
        $this->get(route('public.knowledge.index'))->assertDontSee('Dokumen Internal');
    }

    public function test_draft_document_is_not_public(): void
    {
        $document = $this->makeDocument(['status' => 'draft']);

        $this->get(route('public.knowledge.show', $document->slug))->assertNotFound();
    }

    public function test_guest_cannot_download_through_staff_route(): void
    {
        $document = $this->makeDocument(['access_level' => 'staff']);

        $this->get(route('staff.knowledge.file', $document->id))->assertRedirect(route('public.home'));
    }

    public function test_kades_only_document_is_forbidden_to_regular_staff(): void
    {
        $document = $this->makeDocument(['access_level' => 'kades', 'title' => 'Catatan Kades']);

        $this->loginAs('administrasi@penambangan.test');
        $this->get(route('staff.knowledge.file', $document->id))->assertForbidden();
        $this->get(route('staff.knowledge.show', $document->id))->assertForbidden();

        $this->loginAs('kades@penambangan.test');
        $this->get(route('staff.knowledge.file', $document->id))->assertOk();
    }

    public function test_download_and_view_are_audited(): void
    {
        $document = $this->makeDocument(['access_level' => 'staff']);

        $this->loginAs('administrasi@penambangan.test');
        $this->get(route('staff.knowledge.file', $document->id))->assertOk();

        $this->assertDatabaseHas('audit_logs', ['action' => 'download', 'module' => 'dokumen', 'record_id' => (string) $document->id]);
    }

    public function test_replacing_the_file_bumps_the_version_and_reindexes(): void
    {
        $this->loginAs('administrasi@penambangan.test');
        $this->post(route('staff.knowledge.store'), $this->payload());
        $document = Document::firstOrFail();

        $this->put(route('staff.knowledge.update', $document->id), [
            'title' => 'APBDes Uji 2026 Revisi', 'category_id' => $document->category_id, 'access_level' => 'public', 'status' => 'published',
            'file' => UploadedFile::fake()->createWithContent('revisi.txt', "=== Halaman 1 ===\nTarget baru drainase RT 03."),
        ])->assertRedirect();

        $document->refresh();
        $this->assertSame(2, $document->version);
        $this->assertTrue($document->chunks()->where('content', 'like', '%drainase%')->exists());
    }

    public function test_deleting_requires_permission(): void
    {
        $document = $this->makeDocument();

        $this->loginAs('administrasi@penambangan.test');
        $this->delete(route('staff.knowledge.destroy', $document->id))->assertForbidden();

        $this->loginAs('ppid@penambangan.test');
        $this->delete(route('staff.knowledge.destroy', $document->id))->assertRedirect();
        $this->assertSoftDeleted('documents', ['id' => $document->id]);
    }
}
