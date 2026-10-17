<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\NewsDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /staff/berita/ai-draft dan /api/news/ai-draft: hasilnya DRAFT, tidak pernah terbit otomatis. */
class NewsAiController extends Controller
{
    public function draft(Request $request, NewsDraftService $service): JsonResponse
    {
        $input = $request->validate([
            'activity' => ['required', 'string', 'max:200'],
            'date' => ['nullable', 'string', 'max:60'],
            'location' => ['nullable', 'string', 'max:200'],
            'participants' => ['nullable', 'string', 'max:300'],
            'organizer' => ['nullable', 'string', 'max:200'],
            'key_points' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'activity.required' => 'Nama kegiatan wajib diisi agar AI dapat membuat draft.',
        ]);

        $draft = $service->generate($input);

        AuditLogger::log('ai_query', 'berita', 'ai-draft', 'Draft berita AI: '.mb_substr($input['activity'], 0, 100), [
            'provider' => $draft['provider'],
        ]);

        return response()->json(['ok' => true, 'draft' => $draft]);
    }
}
