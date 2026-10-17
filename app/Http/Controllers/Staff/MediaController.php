<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Models\News;
use App\Services\AuditLogger;
use App\Services\MediaService;
use Illuminate\Http\Request;
use InvalidArgumentException;

/** Media Library: unggah (juga dari editor: drag & drop / paste), cari, pakai ulang, hapus. */
class MediaController extends Controller
{
    public function __construct(private MediaService $media)
    {
    }

    public function index(Request $request)
    {
        $term = trim((string) $request->query('q'));

        $files = MediaFile::query()
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.mb_strtolower($term).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(original_name) LIKE ?', [$like])->orWhereRaw('LOWER(alt_text) LIKE ?', [$like]));
            })
            ->latest()
            ->paginate($request->boolean('json') ? 30 : 24)
            ->withQueryString();

        if ($request->expectsJson() || $request->boolean('json')) {
            return response()->json([
                'data' => $files->getCollection()->map(fn (MediaFile $f) => $this->present($f))->values(),
                'next' => $files->nextPageUrl(),
            ]);
        }

        return view('staff.media.index', ['files' => $files, 'term' => $term]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'files' => ['nullable', 'array', 'max:20'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'category' => ['nullable', 'string', 'max:40'],
            'alt_text' => ['nullable', 'string', 'max:200'],
        ], [
            'file.mimes' => 'Format gambar harus JPG, PNG, WEBP, atau GIF.',
            'file.max' => 'Ukuran gambar maksimal 4 MB.',
            'files.*.mimes' => 'Format gambar harus JPG, PNG, WEBP, atau GIF.',
            'files.*.max' => 'Ukuran tiap gambar maksimal 4 MB.',
        ]);

        $uploads = array_filter(array_merge(
            $request->file('file') ? [$request->file('file')] : [],
            (array) $request->file('files', [])
        ));

        if (! $uploads) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'Tidak ada gambar yang dipilih.'], 422)
                : back()->with('error', 'Tidak ada gambar yang dipilih.');
        }

        $saved = [];
        $errors = [];

        foreach ($uploads as $upload) {
            try {
                $file = $this->media->store($upload, $request->user(), $request->input('category'), $request->input('alt_text'));
                $saved[] = $file;
                AuditLogger::log('create', 'media', $file, 'Unggah gambar: '.$file->original_name);
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $saved !== [],
                'files' => collect($saved)->map(fn (MediaFile $f) => $this->present($f))->values(),
                'errors' => $errors,
            ], $saved ? 200 : 422);
        }

        return back()->with($saved ? 'success' : 'error', $saved ? count($saved).' gambar berhasil diunggah.' : implode(' ', $errors));
    }

    public function update(Request $request, MediaFile $media)
    {
        $validated = $request->validate(['alt_text' => ['nullable', 'string', 'max:200']]);
        $media->update(['alt_text' => $validated['alt_text'] ?? null]);

        return back()->with('success', 'Teks alternatif gambar diperbarui.');
    }

    public function destroy(Request $request, MediaFile $media)
    {
        abort_unless($request->user()->hasAnyPermission(['news.delete', 'news.publish']), 403, 'Anda tidak berwenang menghapus gambar.');

        if (News::where('image_path', $media->path)->exists()) {
            return back()->with('error', 'Gambar sedang dipakai sebagai foto utama berita, tidak dapat dihapus.');
        }

        AuditLogger::log('delete', 'media', $media, 'Hapus gambar: '.$media->original_name);
        $media->deleteFileFromDisk();
        $media->delete();

        return back()->with('success', 'Gambar dihapus.');
    }

    /** @return array<string, mixed> */
    private function present(MediaFile $file): array
    {
        return [
            'id' => $file->id,
            'url' => $file->url,
            'name' => $file->original_name,
            'alt' => $file->alt_text,
            'size' => $file->size,
            'width' => $file->width,
            'height' => $file->height,
        ];
    }
}
