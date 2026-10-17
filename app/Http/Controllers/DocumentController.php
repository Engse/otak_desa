<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentCategory;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Dokumen publik: cari, filter, lihat metadata, pratinjau, unduh (hanya dokumen publik & terbit). */
class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q'));
        $categorySlug = $request->query('category');

        $documents = Document::public()
            ->with('category')
            ->when($categorySlug, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->query('year'), fn ($q, $y) => $q->where('year', (int) $y))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.mb_strtolower($term).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(description) LIKE ?', [$like]));
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('warga.knowledge.index', [
            'documents' => $documents,
            'categories' => DocumentCategory::orderBy('order_number')->get(),
            'years' => Document::public()->whereNotNull('year')->select('year')->distinct()->orderByDesc('year')->pluck('year'),
            'activeCategory' => $categorySlug ? DocumentCategory::where('slug', $categorySlug)->first() : null,
        ]);
    }

    public function show(Document $document)
    {
        abort_unless($document->canBeAccessedBy(null), 404);

        $document->increment('views_count');

        return view('warga.knowledge.show', [
            'document' => $document->load('category', 'summary'),
            'related' => Document::public()->where('id', '!=', $document->id)
                ->where('category_id', $document->category_id)->latest('published_at')->limit(3)->get(),
        ]);
    }

    public function file(Request $request, Document $document)
    {
        abort_unless($document->canBeAccessedBy(null), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->file_path), 404, 'Berkas tidak ditemukan.');

        $inline = $request->boolean('inline') && in_array($document->file_type, ['pdf', 'jpg', 'jpeg', 'png', 'txt'], true);

        AuditLogger::log($inline ? 'view' : 'download', 'dokumen', $document, 'Dokumen publik: '.$document->file_name);

        return $inline
            ? $disk->response($document->file_path, $document->file_name, [], 'inline')
            : $disk->download($document->file_path, $document->file_name);
    }
}
