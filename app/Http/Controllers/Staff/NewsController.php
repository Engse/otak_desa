<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\NewsService;
use App\Support\HtmlSanitizer;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * CMS Berita untuk Kepala Desa & operator. Dirancang "tanpa perlu paham HTML":
 * editor WYSIWYG, foto utama drag & drop, slug/ringkasan/SEO/waktu baca otomatis,
 * bantuan AI (draft saja), dan alur Draft -> Review -> Terbit -> Arsip.
 */
class NewsController extends Controller
{
    public function __construct(private NewsService $news)
    {
    }

    public function index(Request $request)
    {
        $newsList = News::query()
            ->with(['newsCategory', 'author'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('kategori'), fn ($q, $c) => $q->where('category_id', $c))
            ->search($request->query('q'))
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('staff.berita.index', [
            'newsList' => $newsList,
            'categories' => NewsCategory::orderBy('sort_order')->get(),
            'counts' => News::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request)
    {
        return view('staff.berita.form', $this->formData(new News(['status' => 'draft']), $request));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $action = $this->action($request);
        $this->authorizeAction($user, $action, null);

        $data = $this->validated($request, $action);

        $attributes = $this->news->prepare($data, null, $user)
            + $this->news->resolveImage($request->file('photo'), $request->integer('media_id') ?: null, $user)
            + $this->news->statusAttributes($action, $user, null, $request->input('published_at'))
            + [
                'gallery' => $this->news->resolveGallery((array) $request->input('gallery_ids', [])),
                'created_by' => $user->id,
                'source_type' => 'internal',
                'village_relevance' => true,
            ];

        $news = News::create($attributes);
        $this->news->syncTags($news, $request->input('tags'));

        AuditLogger::log($action === 'publish' ? 'publish' : 'create', 'berita', $news, 'Berita: '.$news->title, ['status' => $news->status]);
        $this->news->notifyAfterAction($news, $action, $user);

        return redirect()->route('staff.berita.edit', $news->id)->with('success', $this->flash($action));
    }

    public function edit(Request $request, News $news)
    {
        return view('staff.berita.form', $this->formData($news->load('tags'), $request));
    }

    public function update(Request $request, News $news)
    {
        $user = $request->user();
        $action = $this->action($request);
        $this->authorizeAction($user, $action, $news);

        $data = $this->validated($request, $action);

        $attributes = $this->news->prepare($data, $news, $user)
            + $this->news->resolveImage($request->file('photo'), $request->integer('media_id') ?: null, $user, $news)
            + $this->news->statusAttributes($action, $user, $news, $request->input('published_at'));

        if ($request->has('gallery_ids') || $request->boolean('gallery_touched')) {
            $attributes['gallery'] = $this->news->resolveGallery((array) $request->input('gallery_ids', []));
        }

        if ($request->boolean('remove_image')) {
            $attributes['image_path'] = null;
            $attributes['thumbnail_path'] = null;
        }

        $news->update($attributes);
        $this->news->syncTags($news, $request->input('tags'));

        AuditLogger::log($action === 'publish' ? 'publish' : 'update', 'berita', $news, 'Berita: '.$news->title, ['status' => $news->status]);
        $this->news->notifyAfterAction($news, $action, $user);

        return redirect()->route('staff.berita.edit', $news->id)->with('success', $this->flash($action));
    }

    /** Tombol cepat di daftar: ajukan review, kembalikan ke draft, terbitkan, arsipkan. */
    public function status(Request $request, News $news)
    {
        $request->validate(['action' => 'required|in:submit_review,return_draft,publish,archive']);

        $user = $request->user();
        $action = $request->input('action');
        $this->authorizeAction($user, $action, $news);

        $news->update($this->news->statusAttributes($action, $user, $news, null));

        AuditLogger::log($action === 'publish' ? 'publish' : 'update', 'berita', $news, 'Status berita menjadi '.$news->status, ['action' => $action]);
        $this->news->notifyAfterAction($news, $action, $user);

        return back()->with('success', $this->flash($action));
    }

    public function destroy(Request $request, News $news)
    {
        abort_unless($request->user()->hasPermission('news.delete'), 403, 'Anda tidak berwenang menghapus berita.');

        AuditLogger::log('delete', 'berita', $news, 'Hapus berita: '.$news->title);
        $news->delete();

        return redirect()->route('staff.berita.index')->with('success', 'Berita dipindahkan ke tempat sampah.');
    }

    public function preview(News $news)
    {
        return view('warga.berita.show', [
            'news' => $news->load('tags', 'newsCategory', 'author'),
            'related' => collect(),
            'categoryCounts' => collect(),
            'preview' => true,
        ]);
    }

    /** @return array<string, mixed> */
    private function formData(News $news, Request $request): array
    {
        return [
            'news' => $news,
            'categories' => NewsCategory::orderBy('sort_order')->get(),
            'mediaFiles' => MediaFile::latest()->limit(30)->get(),
            'tagString' => $news->exists ? $news->tags->pluck('name')->implode(', ') : '',
            'galleryItems' => collect($news->gallery ?? [])->map(fn ($g) => [
                'id' => MediaFile::where('path', $g['path'])->value('id'),
                'url' => asset('storage/'.ltrim($g['path'], '/')),
            ])->filter(fn ($g) => $g['id'])->values()->all(),
            'defaultAuthor' => $request->user()->name,
            'canPublish' => $request->user()->hasPermission('news.publish'),
            'canDelete' => $request->user()->hasPermission('news.delete'),
        ];
    }

    private function action(Request $request): string
    {
        $action = (string) $request->input('action', 'save_draft');

        return in_array($action, ['save_draft', 'submit_review', 'publish', 'archive', 'return_draft'], true) ? $action : 'save_draft';
    }

    private function authorizeAction(User $user, string $action, ?News $existing): void
    {
        if ($action === 'return_draft') {
            abort_unless($user->hasAnyPermission(['news.review', 'news.publish']), 403, 'Anda tidak berwenang mengembalikan berita ke draft.');

            return;
        }

        $required = match (true) {
            in_array($action, ['publish', 'archive'], true) => 'news.publish',
            $existing !== null => 'news.edit',
            default => 'news.create',
        };

        abort_unless($user->hasPermission($required), 403, 'Anda tidak berwenang melakukan aksi ini.');

        // Konten yang sudah tayang hanya boleh diubah oleh yang berhak menerbitkan.
        if ($existing && $existing->status === 'published' && ! $user->hasPermission('news.publish')) {
            abort(403, 'Berita yang sudah terbit hanya dapat diubah oleh pihak yang berwenang menerbitkan.');
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $action): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'category_id' => ['required', 'exists:news_categories,id'],
            'published_at' => ['nullable', 'date'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'media_id' => ['nullable', 'integer', 'exists:media_files,id'],
            'image_alt' => ['nullable', 'string', 'max:200'],
            'image_caption' => ['nullable', 'string', 'max:200'],
            'content' => ['nullable', 'string', 'max:300000'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'tags' => ['nullable', 'string', 'max:300'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'meta_description' => ['nullable', 'string', 'max:200'],
            'gallery_ids' => ['nullable', 'array', 'max:20'],
            'gallery_ids.*' => ['integer', 'exists:media_files,id'],
            'ai_generated' => ['nullable', 'boolean'],
        ], [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
        ]);

        if ($action !== 'save_draft' && Text::plain(HtmlSanitizer::clean((string) ($data['content'] ?? ''))) === '') {
            throw ValidationException::withMessages(['content' => 'Isi berita tidak boleh kosong.']);
        }

        return $data;
    }

    private function flash(string $action): string
    {
        return match ($action) {
            'publish' => 'Berita berhasil diterbitkan dan tampil di website warga.',
            'submit_review' => 'Berita diajukan untuk direview.',
            'archive' => 'Berita diarsipkan dan tidak tampil lagi di website warga.',
            'return_draft' => 'Berita dikembalikan ke draft.',
            default => 'Draft berita tersimpan.',
        };
    }
}
