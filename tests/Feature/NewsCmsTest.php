<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\NewsCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewsCmsTest extends TestCase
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
            'title' => 'Gotong Royong Warga RT 02',
            'category_id' => NewsCategory::where('slug', 'kegiatan')->value('id'),
            'content' => '<p>Warga bergotong royong membersihkan lingkungan bersama perangkat desa.</p>',
            'action' => 'save_draft',
        ];
    }

    public function test_operator_can_create_a_draft_with_automatic_fields(): void
    {
        $user = $this->loginAs('berita@penambangan.test');

        $this->post(route('staff.berita.store'), $this->payload())->assertRedirect();

        $news = News::firstOrFail();
        $this->assertSame('draft', $news->status);
        $this->assertSame('gotong-royong-warga-rt-02', $news->slug);
        $this->assertNotEmpty($news->excerpt);
        $this->assertNotEmpty($news->seo_title);
        $this->assertNotEmpty($news->meta_description);
        $this->assertGreaterThanOrEqual(1, $news->read_time);
        $this->assertSame($user->id, $news->created_by);
        $this->assertNull($news->published_at);
    }

    public function test_duplicate_titles_get_unique_slugs(): void
    {
        $this->loginAs('berita@penambangan.test');

        $this->post(route('staff.berita.store'), $this->payload());
        $this->post(route('staff.berita.store'), $this->payload());

        $this->assertSame(2, News::count());
        $this->assertSame(2, News::pluck('slug')->unique()->count());
    }

    public function test_html_from_editor_is_sanitized(): void
    {
        $this->loginAs('berita@penambangan.test');

        $this->post(route('staff.berita.store'), $this->payload([
            'content' => '<p onclick="x()">Halo</p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">klik</a>',
        ]));

        $content = News::firstOrFail()->content;
        $this->assertStringNotContainsString('<script', $content);
        $this->assertStringNotContainsString('onerror', $content);
        $this->assertStringNotContainsString('onclick', $content);
        $this->assertStringNotContainsString('javascript:', $content);
        $this->assertStringContainsString('Halo', $content);
    }

    public function test_title_and_category_are_required(): void
    {
        $this->loginAs('berita@penambangan.test');

        $this->post(route('staff.berita.store'), ['action' => 'save_draft'])->assertSessionHasErrors(['title', 'category_id']);
        $this->assertSame(0, News::count());
    }

    public function test_empty_content_cannot_be_submitted_or_published(): void
    {
        $this->loginAs('kades@penambangan.test');

        $this->post(route('staff.berita.store'), $this->payload(['content' => '<p><br></p>', 'action' => 'publish']))
            ->assertSessionHasErrors('content');
    }

    public function test_operator_cannot_publish(): void
    {
        $this->loginAs('berita@penambangan.test');

        $this->post(route('staff.berita.store'), $this->payload(['action' => 'publish']))->assertForbidden();
        $this->assertSame(0, News::count());
    }

    public function test_operator_can_submit_for_review_and_publishers_are_notified(): void
    {
        $this->loginAs('berita@penambangan.test');
        $this->post(route('staff.berita.store'), $this->payload(['action' => 'submit_review']));

        $this->assertSame('review', News::firstOrFail()->status);

        $kades = User::where('email', 'kades@penambangan.test')->first();
        $this->assertSame(1, $kades->unreadNotifications()->count());
    }

    public function test_kades_can_publish_and_news_becomes_public(): void
    {
        $this->loginAs('kades@penambangan.test');

        $this->post(route('staff.berita.store'), $this->payload(['action' => 'publish']))->assertRedirect();

        $news = News::firstOrFail();
        $this->assertSame('published', $news->status);
        $this->assertNotNull($news->published_at);
        $this->assertNotNull($news->published_by);

        auth()->logout();

        $this->get(route('public.berita.index'))->assertOk()->assertSee('Gotong Royong Warga RT 02');
        $this->get(route('public.berita.show', $news->slug))->assertOk()->assertSee('membersihkan lingkungan');
        $this->assertSame(1, $news->fresh()->views_count);
    }

    public function test_draft_review_and_archived_news_are_hidden_from_public(): void
    {
        $this->loginAs('kades@penambangan.test');
        foreach (['save_draft' => 'Berita Draft', 'submit_review' => 'Berita Review', 'archive' => 'Berita Arsip'] as $action => $title) {
            $this->post(route('staff.berita.store'), $this->payload(['title' => $title, 'action' => $action]));
        }
        auth()->logout();

        foreach (News::all() as $news) {
            $this->get(route('public.berita.show', $news->slug))->assertNotFound();
        }
        $this->get(route('public.berita.index'))->assertOk()->assertDontSee('Berita Draft')->assertDontSee('Berita Review')->assertDontSee('Berita Arsip');
    }

    public function test_scheduled_news_is_not_visible_before_its_time(): void
    {
        $this->loginAs('kades@penambangan.test');
        $this->post(route('staff.berita.store'), $this->payload(['title' => 'Berita Terjadwal', 'action' => 'publish', 'published_at' => now()->addDay()->format('Y-m-d\TH:i')]));
        auth()->logout();

        $this->get(route('public.berita.show', News::firstOrFail()->slug))->assertNotFound();
    }

    public function test_published_news_can_only_be_edited_by_publishers(): void
    {
        $this->loginAs('kades@penambangan.test');
        $this->post(route('staff.berita.store'), $this->payload(['action' => 'publish']));
        $news = News::firstOrFail();

        $this->loginAs('berita@penambangan.test');
        $this->put(route('staff.berita.update', $news->id), $this->payload(['title' => 'Diubah operator']))->assertForbidden();

        $this->loginAs('kades@penambangan.test');
        $this->put(route('staff.berita.update', $news->id), $this->payload(['title' => 'Diubah kades', 'action' => 'publish']))->assertRedirect();
        $this->assertSame('Diubah kades', $news->fresh()->title);
    }

    public function test_delete_requires_permission_and_is_a_soft_delete(): void
    {
        $this->loginAs('berita@penambangan.test');
        $this->post(route('staff.berita.store'), $this->payload());
        $news = News::firstOrFail();

        $this->delete(route('staff.berita.destroy', $news->id))->assertForbidden();

        $this->loginAs('kades@penambangan.test');
        $this->delete(route('staff.berita.destroy', $news->id))->assertRedirect();

        $this->assertSoftDeleted('news', ['id' => $news->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'delete', 'module' => 'berita']);
    }

    public function test_tags_are_synced_from_comma_separated_input(): void
    {
        $this->loginAs('berita@penambangan.test');
        $this->post(route('staff.berita.store'), $this->payload(['tags' => 'gotong royong, lingkungan, #desa']));

        $this->assertEqualsCanonicalizing(['desa', 'gotong royong', 'lingkungan'], News::firstOrFail()->tags->pluck('name')->all());
    }

    public function test_main_photo_upload_is_stored_with_random_name(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        $this->loginAs('berita@penambangan.test');
        $this->post(route('staff.berita.store'), $this->payload(['photo' => UploadedFile::fake()->image('Foto Asli.jpg', 1400, 900)]));

        $news = News::firstOrFail();
        $this->assertNotNull($news->image_path);
        $this->assertStringNotContainsString('Foto Asli', $news->image_path);
        Storage::disk('public')->assertExists($news->image_path);
    }

    public function test_news_publish_is_audited(): void
    {
        $this->loginAs('kades@penambangan.test');
        $this->post(route('staff.berita.store'), $this->payload(['action' => 'publish']));

        $this->assertDatabaseHas('audit_logs', ['action' => 'publish', 'module' => 'berita']);
    }
}
