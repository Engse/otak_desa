<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\DataScienceService;
use App\Services\InsightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Dashboard Data Science + "Analisis dengan AI" (bahan pertimbangan, bukan keputusan). */
class DataScienceController extends Controller
{
    public function index(DataScienceService $service, InsightService $insights)
    {
        return view('staff.data-science.index', [
            'data' => $service->dashboard(),
            'insights' => $insights->kadesInsights(),
        ]);
    }

    public function analyze(Request $request, InsightService $insights): JsonResponse
    {
        abort_unless($request->user()->hasPermission('ai.use'), 403, 'Anda tidak memiliki izin menggunakan fitur AI.');

        $validated = $request->validate([
            'topic' => ['nullable', 'in:pembangunan,anggaran,pelayanan,pengaduan,umum'],
            'question' => ['nullable', 'string', 'max:300'],
        ]);

        $topic = $validated['topic'] ?? $insights->topicFromQuestion((string) ($validated['question'] ?? ''));
        $result = $insights->analyze($topic);

        AuditLogger::log('ai_query', 'monitoring', 'ai-monitoring', 'Analisis AI topik '.$topic, ['question' => $validated['question'] ?? null]);

        return response()->json(['ok' => true, 'analysis' => $result]);
    }
}
