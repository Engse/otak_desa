<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\LetterRequest;
use App\Models\News;
use App\Models\VillageProgram;
use App\Services\StatisticsService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** API internal publik: hanya data publik/agregat, tanpa data pribadi. */
class ApiController extends Controller
{
    public function news(Request $request): JsonResponse
    {
        $items = News::published()->villageOnly()->with('newsCategory')
            ->when($request->query('kategori'), fn ($q, $slug) => $q->whereHas('newsCategory', fn ($c) => $c->where('slug', $slug)))
            ->latest('published_at')->paginate(10)->withQueryString();

        return response()->json([
            'data' => $items->getCollection()->map(fn (News $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'slug' => $n->slug,
                'excerpt' => $n->excerpt,
                'category' => $n->category_label,
                'published_at' => optional($n->published_at)->toIso8601String(),
                'read_time' => $n->read_time,
                'image_url' => $n->thumb_url,
                'url' => route('public.berita.show', $n->slug),
            ])->values(),
            'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(), 'total' => $items->total()],
        ]);
    }

    public function documents(Request $request): JsonResponse
    {
        $items = Document::public()->with('category')
            ->when($request->query('category'), fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->latest('published_at')->paginate(10)->withQueryString();

        return response()->json([
            'data' => $items->getCollection()->map(fn (Document $d) => [
                'id' => $d->id,
                'title' => $d->title,
                'category' => $d->category?->name,
                'year' => $d->year,
                'period' => $d->period,
                'description' => $d->description,
                'url' => route('public.knowledge.show', $d->slug),
                'download_url' => route('public.knowledge.file', $d->slug),
            ])->values(),
            'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(), 'total' => $items->total()],
        ]);
    }

    public function programs(): JsonResponse
    {
        $programs = VillageProgram::with('developmentProgresses')->orderBy('name')->get();

        return response()->json(['data' => $programs->map(fn (VillageProgram $p) => [
            'id' => $p->id,
            'name' => $p->name,
            'category' => $p->category,
            'status' => $p->status,
            'budget_planned' => (float) $p->budget_planned,
            'progress_percent' => (int) ($p->developmentProgresses->first()?->percentage ?? 0),
            'start_date' => optional($p->start_date)->toDateString(),
            'end_date' => optional($p->end_date)->toDateString(),
        ])->values()]);
    }

    public function statistics(StatisticsService $stats): JsonResponse
    {
        return response()->json(['data' => ['overview' => $stats->overview(), 'budget' => $stats->budgetSummary()]]);
    }

    /** Wajib nomor permohonan + nomor HP pemohon (bukan NIK). */
    public function serviceStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nomor' => ['required', 'string', 'max:30'],
            'hp' => ['required', 'string', 'max:20'],
        ]);

        $letter = LetterRequest::where('request_number', strtoupper(trim($validated['nomor'])))
            ->where('phone_number', Phone::normalize($validated['hp']))
            ->with(['letterType', 'logs'])->first();

        if (! $letter) {
            return response()->json(['message' => 'Permohonan tidak ditemukan. Periksa nomor permohonan dan nomor HP.'], 404);
        }

        return response()->json(['data' => [
            'request_number' => $letter->request_number,
            'letter_type' => $letter->letterType?->name,
            'status' => $letter->status,
            'submitted_at' => optional($letter->submitted_at)->toIso8601String(),
            'history' => $letter->logs->map(fn ($l) => ['status' => $l->status, 'note' => $l->note, 'at' => optional($l->created_at)->toIso8601String()])->values(),
        ]]);
    }

    public function storeComplaint(Request $request, ComplaintController $complaints): JsonResponse
    {
        [$complaint, $trackingCode] = $complaints->persist($request);

        return response()->json(['data' => [
            'complaint_number' => $complaint->complaint_number,
            'tracking_code' => $trackingCode,
            'status' => $complaint->status,
            'message' => 'Simpan nomor dan kode cek untuk melihat status pengaduan.',
        ]], 201);
    }
}
