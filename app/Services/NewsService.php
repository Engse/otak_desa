<?php

namespace App\Services;

use App\Models\MediaFile;
use App\Models\News;
use App\Models\NewsTag;
use App\Models\User;
use App\Notifications\GeneralNotice;
use App\Support\HtmlSanitizer;
use App\Support\Text;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Logika CMS berita: field turunan otomatis (slug, excerpt, SEO, waktu baca),
 * sanitasi HTML, foto utama/thumbnail, tag, galeri, workflow status, notifikasi.
 */
class NewsService
{
    public function __construct(private MediaService $media)
    {
    }

    /**
     * @param  array<string, mixed>  $data  input tervalidasi dari form
     * @return array<string, mixed> atribut siap simpan (tanpa status/gambar)
     */
    public function prepare(array $data, ?News $existing = null, ?User $user = null): array
    {
        $content = $this->convertInlineImages((string) ($data['content'] ?? ''), $user);
        $content = HtmlSanitizer::clean($content);
        $plain = Text::plain($content);
        $title = trim((string) $data['title']);

        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        if ($excerpt === '') {
            $excerpt = Text::excerpt($plain, 220);
        }

        $seoTitle = trim((string) ($data['seo_title'] ?? ''));
        if ($seoTitle === '') {
            $seoTitle = Str::limit($title, 55, '').' | Desa Penambangan';
        }

        $meta = trim((string) ($data['meta_description'] ?? ''));
        if ($meta === '') {
            $meta = Text::excerpt($plain, 155);
        }

        return [
            'title' => $title,
            // Slug lama dipertahankan bila kolom slug dikosongkan saat edit (URL tidak boleh berubah diam-diam).
            'slug' => $this->uniqueSlug((string) (($data['slug'] ?? '') ?: ($existing?->slug ?: $title)), $existing?->id),
            'content' => $content,
            'excerpt' => Str::limit($excerpt, 500, ''),
            'seo_title' => Str::limit($seoTitle, 120, ''),
            'meta_description' => Str::limit($meta, 200, ''),
            'read_time' => Text::readTime($plain),
            'category_id' => $data['category_id'] ?? null,
            'author_name' => ($data['author_name'] ?? null) ?: null,
            'image_alt' => ($data['image_alt'] ?? null) ?: null,
            'image_caption' => ($data['image_caption'] ?? null) ?: null,
            'ai_generated' => (bool) ($data['ai_generated'] ?? false),
        ];
    }

    public function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug(Str::limit($base, 90, ''));
        $slug = $slug !== '' ? $slug : 'berita';
        $candidate = $slug;
        $counter = 2;

        while (
            News::withTrashed()->where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = $slug.'-'.$counter++;
        }

        return $candidate;
    }

    /**
     * Foto utama: file unggahan > pilihan Media Library > tetap (nilai lama).
     *
     * @return array<string, mixed>
     */
    public function resolveImage(?UploadedFile $photo, ?int $mediaId, ?User $user, ?News $existing = null): array
    {
        $path = null;

        if ($photo) {
            $path = $this->media->store($photo, $user, 'berita')->path;
        } elseif ($mediaId) {
            $path = MediaFile::find($mediaId)?->path;
        }

        if (! $path) {
            return [];
        }

        return [
            'image_path' => $path,
            'thumbnail_path' => $this->media->thumbnail($path) ?? $path,
        ];
    }

    /** @param  array<int, int|string>  $ids
     * @return array<int, array{path:string,alt:?string}> */
    public function resolveGallery(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (! $ids) {
            return [];
        }

        $files = MediaFile::whereIn('id', $ids)->get()->keyBy('id');
        $gallery = [];

        foreach ($ids as $id) {
            if ($files->has($id)) {
                $gallery[] = ['path' => $files[$id]->path, 'alt' => $files[$id]->alt_text];
            }
        }

        return $gallery;
    }

    /** @param  string|array<int,string>|null  $tags */
    public function syncTags(News $news, string|array|null $tags): void
    {
        $names = is_array($tags) ? $tags : preg_split('/[,;\n]+/u', (string) $tags);
        $ids = [];

        foreach (array_slice(array_filter(array_map('trim', $names ?: [])), 0, 12) as $name) {
            $name = Str::limit(ltrim($name, '#'), 60, '');
            $slug = Str::slug($name);

            if ($slug === '') {
                continue;
            }

            $ids[] = NewsTag::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
        }

        $news->tags()->sync($ids);
    }

    /** Atribut status/tanggal sesuai aksi tombol. */
    public function statusAttributes(string $action, User $user, ?News $existing, ?string $requestedPublishedAt): array
    {
        $publishedAt = $requestedPublishedAt ? \Illuminate\Support\Carbon::parse($requestedPublishedAt) : null;

        return match ($action) {
            'publish' => [
                'status' => 'published',
                'published_by' => $user->id,
                'published_at' => $publishedAt ?? $existing?->published_at ?? now(),
            ],
            'submit_review' => ['status' => 'review', 'published_at' => $publishedAt ?? $existing?->published_at],
            'archive' => ['status' => 'archived'],
            'return_draft' => ['status' => 'draft', 'reviewed_by' => $user->id],
            default => ['status' => 'draft', 'published_at' => $publishedAt ?? $existing?->published_at],
        };
    }

    public function notifyAfterAction(News $news, string $action, User $actor): void
    {
        try {
            $url = route('staff.berita.edit', $news->id);

            if ($action === 'submit_review') {
                $recipients = User::query()
                    ->where('role', 'kades')
                    ->orWhereHas('staffRole.permissions', fn ($q) => $q->whereIn('slug', ['news.publish', 'news.review']))
                    ->get()
                    ->reject(fn ($u) => $u->id === $actor->id);

                foreach ($recipients as $user) {
                    $user->notify(new GeneralNotice('Berita menunggu review', '"'.Str::limit($news->title, 70).'" diajukan oleh '.$actor->name.'.', $url, 'news'));
                }
            }

            if ($action === 'publish' && $news->created_by && $news->created_by !== $actor->id) {
                $news->author?->notify(new GeneralNotice('Berita berhasil dipublish', '"'.Str::limit($news->title, 70).'" telah diterbitkan oleh '.$actor->name.'.', route('public.berita.show', $news->slug), 'news'));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Gambar base64 yang terselip di HTML (mis. hasil paste) dipindah menjadi
     * berkas Media Library agar tidak menggembungkan database.
     */
    private function convertInlineImages(string $html, ?User $user): string
    {
        if (! str_contains($html, 'data:image/')) {
            return $html;
        }

        return preg_replace_callback(
            '/src\s*=\s*(["\'])data:image\/(?:png|jpe?g|gif|webp);base64,([A-Za-z0-9+\/=\s]+)\1/i',
            function (array $m) use ($user) {
                try {
                    $binary = base64_decode(preg_replace('/\s+/', '', $m[2]) ?? '', true);
                    if ($binary === false) {
                        return 'src=""';
                    }
                    $file = $this->media->storeBinary($binary, 'pasted-image', $user, 'berita');

                    return 'src="'.$file->url.'"';
                } catch (\Throwable $e) {
                    return 'src=""';
                }
            },
            $html
        ) ?? $html;
    }
}
