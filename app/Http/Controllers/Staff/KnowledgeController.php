<?php

namespace App\Http\Controllers\Staff;

use App\Contracts\AiProviderInterface;
use App\Http\Controllers\Controller;
use App\Models\AiMessageSource;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\DocumentSummary;
use App\Services\AuditLogger;
use App\Services\DocumentIngestionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Knowledge Desa: unggah dokumen (disimpan PRIVAT di storage/app/private),
 * kategori, tahun, tag, status, visibilitas, versi, ringkasan, dan indeks RAG.
 * Unduh/preview selalu lewat controller yang memeriksa hak akses per dokumen.
 */
class KnowledgeController extends Controller
{
    public function __construct(
        private DocumentIngestionService $ingestion,
        private AiProviderInterface $ai,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $base = Document::query()->when(! $user->isKades(), fn ($q) => $q->where('access_level', '!=', 'kades'));

        $documents = (clone $base)
            ->with('category', 'summary', 'uploader')
            ->when($request->query('category'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('access'), fn ($q, $a) => $q->where('access_level', $a))
            ->when($request->query('year'), fn ($q, $y) => $q->where('year', (int) $y))
            ->when(trim((string) $request->query('q')) !== '', function ($q) use ($request) {
                $like = '%'.mb_strtolower(trim((string) $request->query('q'))).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(title) LIKE ?', [$like])->orWhereRaw('LOWER(description) LIKE ?', [$like]));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('staff.knowledge.index', [
            'documents' => $documents,
            'categories' => DocumentCategory::orderBy('order_number')->get(),
            'years' => (clone $base)->whereNotNull('year')->select('year')->distinct()->orderByDesc('year')->pluck('year'),
            'stats' => [
                'total' => (clone $base)->count(),
                'published' => (clone $base)->where('status', 'published')->count(),
                'draft' => (clone $base)->where('status', 'draft')->count(),
                'categories' => DocumentCategory::count(),
            ],
        ]);
    }

    public function create()
    {
        return view('staff.knowledge.create', [
            'categories' => DocumentCategory::orderBy('order_number')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(true), $this->messages());

        $file = $request->file('file');
        $path = $file->store('documents', 'local'); // privat + nama acak

        $document = Document::create($this->attributes($validated) + [
            'slug' => Str::slug($validated['title']).'-'.Str::lower(Str::random(6)),
            'file_path' => $path,
            'file_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'file_type' => strtolower($file->getClientOriginalExtension()),
            'file_size' => $file->getSize(),
            'uploaded_by' => Auth::id(),
            'version' => 1,
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        $this->reindex($document);

        if ($request->boolean('generate_ai_summary')) {
            $this->makeSummary($document);
        }

        AuditLogger::log('create', 'dokumen', $document, 'Unggah dokumen: '.$document->title, ['access' => $document->access_level]);

        return redirect()->route('staff.knowledge.show', $document->id)
            ->with('success', 'Dokumen "'.$document->title.'" berhasil ditambahkan dan diindeks untuk AI Desa.');
    }

    public function show(Request $request, Document $document)
    {
        abort_unless($document->canBeAccessedBy($request->user()), 403, 'Anda tidak berhak melihat dokumen ini.');

        AuditLogger::log('view', 'dokumen', $document, 'Lihat dokumen: '.$document->title);

        return view('staff.knowledge.show', [
            'document' => $document->load('category', 'summary', 'uploader')->loadCount('chunks'),
            'citedInConversations' => AiMessageSource::where('document_id', $document->id)->latest()->limit(5)->get(),
        ]);
    }

    public function edit(Request $request, Document $document)
    {
        abort_unless($document->canBeAccessedBy($request->user()), 403);

        return view('staff.knowledge.edit', [
            'document' => $document,
            'categories' => DocumentCategory::orderBy('order_number')->get(),
        ]);
    }

    public function update(Request $request, Document $document)
    {
        abort_unless($document->canBeAccessedBy($request->user()), 403);

        $validated = $request->validate($this->rules(false), $this->messages());

        $changes = $this->attributes($validated) + [
            'published_at' => $validated['status'] === 'published' ? ($document->published_at ?? now()) : $document->published_at,
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            Storage::disk('local')->delete($document->file_path);
            $changes += [
                'file_path' => $file->store('documents', 'local'),
                'file_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'file_type' => strtolower($file->getClientOriginalExtension()),
                'file_size' => $file->getSize(),
                'version' => ((int) $document->version) + 1,
            ];
        }

        $document->update($changes);
        $this->reindex($document->fresh());

        AuditLogger::log('update', 'dokumen', $document, 'Ubah dokumen: '.$document->title, ['version' => $document->version]);

        return redirect()->route('staff.knowledge.show', $document->id)->with('success', 'Dokumen berhasil diperbarui.');
    }

    public function destroy(Request $request, Document $document)
    {
        abort_unless($document->canBeAccessedBy($request->user()), 403);

        AuditLogger::log('delete', 'dokumen', $document, 'Hapus dokumen: '.$document->title);
        $document->delete(); // soft delete; berkas fisik dipertahankan untuk pemulihan

        return redirect()->route('staff.knowledge.index')->with('success', 'Dokumen dipindahkan ke tempat sampah.');
    }

    public function summarize(Request $request, Document $document)
    {
        abort_unless($document->canBeAccessedBy($request->user()), 403);

        $summary = $this->makeSummary($document);

        AuditLogger::log('ai_query', 'dokumen', $document, 'Ringkasan dokumen dibuat ulang');

        return back()->with('success', 'Ringkasan dibuat ('.$summary->model_used.'). Periksa kembali sebelum dipublikasikan.');
    }

    /** Unduh / pratinjau dengan otorisasi per dokumen (tidak ada URL publik langsung). */
    public function file(Request $request, Document $document)
    {
        abort_unless($document->canBeAccessedBy($request->user()), 403, 'Anda tidak berhak mengakses berkas ini.');

        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->file_path), 404, 'Berkas tidak ditemukan di penyimpanan.');

        $inline = $request->boolean('inline') && in_array($document->file_type, ['pdf', 'jpg', 'jpeg', 'png', 'txt'], true);

        AuditLogger::log($inline ? 'view' : 'download', 'dokumen', $document, ($inline ? 'Pratinjau: ' : 'Unduh: ').$document->file_name);

        return $inline
            ? $disk->response($document->file_path, $document->file_name, [], 'inline')
            : $disk->download($document->file_path, $document->file_name);
    }

    /** @return array<string, mixed> */
    private function rules(bool $fileRequired): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:document_categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'period' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'between:1990,2100'],
            'tags' => ['nullable', 'string', 'max:300'],
            'access_level' => ['required', 'in:public,staff,kades'],
            'status' => ['required', 'in:draft,published,archived'],
            'file' => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx,txt,jpg,jpeg,png,xls,xlsx', 'max:10240'],
            'generate_ai_summary' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'file.mimes' => 'Format berkas harus PDF, DOC, DOCX, TXT, JPG, PNG, XLS, atau XLSX.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
            'file.required' => 'Berkas dokumen wajib dipilih.',
        ];
    }

    /** @param  array<string, mixed>  $validated */
    private function attributes(array $validated): array
    {
        $tags = array_values(array_unique(array_filter(array_map(
            fn ($t) => Str::limit(trim($t), 40, ''),
            preg_split('/[,;\n]+/u', (string) ($validated['tags'] ?? '')) ?: []
        ))));

        $year = $validated['year'] ?? null;
        if (! $year && preg_match('/\b((?:19|20)\d{2})\b/', (string) ($validated['period'] ?? ''), $m)) {
            $year = (int) $m[1];
        }

        return [
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'period' => $validated['period'] ?? null,
            'year' => $year,
            'tags' => $tags ?: null,
            'access_level' => $validated['access_level'],
            'status' => $validated['status'],
        ];
    }

    private function reindex(Document $document): void
    {
        try {
            $this->ingestion->ingest($document);
        } catch (\Throwable $e) {
            report($e); // unggah tetap berhasil walau pengindeksan gagal
        }
    }

    private function makeSummary(Document $document): DocumentSummary
    {
        $text = $document->chunks()->where('chunk_index', '>', 0)->orderBy('chunk_index')->limit(12)->pluck('content')->implode(' ');
        $text = trim($text) !== '' ? $text : trim((string) $document->description);

        $summaryText = $text !== ''
            ? $this->ai->summarize($text, 3)
            : 'Ringkasan belum tersedia: dokumen belum memiliki teks yang dapat diekstrak.';

        return DocumentSummary::create([
            'document_id' => $document->id,
            'summary' => Str::limit($summaryText, 1500, ''),
            'generated_by' => 'ai',
            'generated_by_user_id' => Auth::id(),
            'model_used' => $this->ai->model(),
        ]);
    }
}
