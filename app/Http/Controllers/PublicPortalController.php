<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\Document;
use App\Models\GalleryItem;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\News;
use App\Models\ServiceNotification;
use App\Models\SitePage;
use App\Models\VillageEvent;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\Models\VillageProgram;
use App\Notifications\ServiceStatusUpdated;
use App\Services\AuditLogger;
use App\Services\ChatbotDataService;
use App\Services\GeneralKnowledgeService;
use App\Services\RagService;
use App\Services\ServiceAssistant;
use App\Services\StaffNotifier;
use App\Services\StatisticsService;
use App\Support\Mask;
use App\Support\Phone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PublicPortalController extends Controller
{
    public function index(StatisticsService $stats)
    {
        return view('warga.home', [
            'overview' => $stats->overview(),
            'budget' => $stats->budgetSummary(),
            'latestNews' => News::published()->villageOnly()->with('newsCategory')->latest('published_at')->take(5)->get(),
            'announcements' => News::published()->whereHas('newsCategory', fn ($q) => $q->where('slug', 'pengumuman'))->latest('published_at')->take(6)->get(),
            'upcomingEvents' => VillageEvent::where('is_public', true)->where('start_at', '>=', now())->orderBy('start_at')->take(5)->get(),
            'letterTypes' => LetterType::where('is_active', true)->orderBy('name')->take(6)->get(),
            'programs' => VillageProgram::with('developmentProgresses')->orderByDesc('updated_at')->take(4)->get(),
            'latestDocuments' => Document::public()->with('category')->latest('published_at')->take(6)->get(),
            'innovations' => SitePage::published()->section('inovasi')->orderBy('sort_order')->take(3)->get(),
            'gallery' => GalleryItem::published()->with('media')->orderBy('sort_order')->latest()->take(8)->get(),
            'profile' => VillageProfile::current(),
            'kades' => VillageOfficial::active()->first(),
        ]);
    }

    public function submitSurat(Request $request, ServiceAssistant $assistant)
    {
        $fileRule = ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'];

        $validated = $request->validate([
            'nik' => ['required', 'regex:/^\d{16}$/'],
            'applicant_name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'letter_type_id' => ['required', 'exists:letter_types,id'],
            'ktp_file' => $fileRule,
            'kk_file' => $fileRule,
            'supporting_files' => ['nullable', 'array', 'max:5'],
            'supporting_files.*' => ['file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
        ], [
            'nik.regex' => 'NIK harus 16 digit angka.',
            'phone_number.regex' => 'Nomor HP tidak valid.',
            'ktp_file.mimes' => 'Berkas harus JPG, PNG, atau PDF.',
            'ktp_file.max' => 'Ukuran tiap berkas maksimal 5 MB.',
            'kk_file.mimes' => 'Berkas harus JPG, PNG, atau PDF.',
            'kk_file.max' => 'Ukuran tiap berkas maksimal 5 MB.',
        ]);

        $letterType = LetterType::findOrFail($validated['letter_type_id']);
        $phone = Phone::normalize($validated['phone_number']);

        $letterRequest = DB::transaction(function () use ($validated, $letterType, $phone, $request, $assistant) {
            $created = null;

            for ($attempt = 0; $attempt < 4 && ! $created; $attempt++) {
                try {
                    $created = LetterRequest::create([
                        'request_number' => $this->nextNumber(),
                        'user_id' => auth()->id(),
                        'letter_type_id' => $letterType->id,
                        'nik' => $validated['nik'],
                        'applicant_name' => $validated['applicant_name'],
                        'phone_number' => $phone,
                        'address' => $validated['address'] ?? null,
                        'purpose' => $validated['purpose'] ?? null,
                        'status' => 'submitted',
                        'submitted_at' => now(),
                    ]);
                } catch (UniqueConstraintViolationException $e) {
                    if ($attempt === 3) {
                        throw $e;
                    }
                }
            }

            $labels = [];
            foreach (['ktp_file' => 'KTP', 'kk_file' => 'KK'] as $field => $label) {
                if ($request->hasFile($field)) {
                    $this->storeAttachment($created, $request->file($field), $label);
                    $labels[] = $label;
                }
            }
            foreach ((array) $request->file('supporting_files', []) as $index => $file) {
                $label = $assistant->classify($file->getClientOriginalName());
                $this->storeAttachment($created, $file, $label === 'Dokumen Pendukung' ? 'Dokumen Pendukung '.($index + 1) : $label);
                $labels[] = $label;
            }

            $check = $assistant->completeness($letterType, $labels);
            $created->update(['ai_check_result' => $check['text']]);

            $created->logs()->create(['status' => 'submitted', 'note' => 'Permohonan diterima sistem.']);

            ServiceNotification::create([
                'letter_request_id' => $created->id,
                'user_id' => $created->user_id,
                'recipient_contact' => $phone,
                'title' => 'Permohonan diterima',
                'message' => 'Permohonan '.$letterType->name.' Anda telah diterima dengan nomor '.$created->request_number.'.',
                'channel' => 'app',
                'sent_at' => now(),
            ]);

            return $created;
        });

        AuditLogger::log('create', 'pelayanan', $letterRequest, 'Permohonan publik '.$letterRequest->request_number.' ('.$letterType->code.')');
        StaffNotifier::toPermission(['service.manage'], 'Permohonan surat baru', $letterRequest->request_number.' — '.$letterType->name, route('staff.pelayanan.show', $letterRequest->id), 'service');

        $redirect = redirect()->back()
            ->with('success', 'Permohonan berhasil dikirim. Simpan nomor permohonan dan nomor HP Anda untuk mengecek status.')
            ->with('letter_number', $letterRequest->request_number);

        // Pemilik akun dengan email terverifikasi: kirim konfirmasi, dan balasan desa selanjutnya
        // (setiap perubahan status) juga masuk ke email yang sama.
        $user = auth()->user();
        if ($user && $user->canReceiveEmail()) {
            try {
                $user->notify(new ServiceStatusUpdated($letterRequest, 'submitted'));
                $redirect->with('reply_email', Mask::email($user->email));
            } catch (\Throwable $e) {
                // Gagal kirim email TIDAK boleh menggagalkan permohonan yang sudah tersimpan.
                Log::warning('Gagal kirim email konfirmasi permohonan: '.$e->getMessage(), ['letter_request_id' => $letterRequest->id]);
            }
        }

        return $redirect;
    }

    /** Cek status: wajib nomor permohonan DAN nomor HP pemohon (mencegah pengintaian lewat NIK/nomor berurutan). */
    public function letterStatus(Request $request)
    {
        $number = strtoupper(trim((string) $request->query('nomor')));
        $phone = Phone::normalize((string) $request->query('hp'));

        $letterRequest = null;
        $searched = $number !== '' || $phone !== '';

        if ($number !== '' && $phone !== '') {
            $letterRequest = LetterRequest::where('request_number', $number)
                ->where('phone_number', $phone)
                ->with(['letterType', 'logs', 'notifications'])
                ->first();
        }

        return view('warga.layanan.status', [
            'letterRequest' => $letterRequest,
            'searched' => $searched,
        ]);
    }

    /**
     * AI Desa. Cakupan dokumen (public/staff/kades) SELALU ditentukan dari
     * sesi server, tidak pernah dari input klien. Pertanyaan tentang layanan
     * dijawab dari katalog layanan; selebihnya lewat RAG dokumen.
     * Mendukung multi-turn: history percakapan dikirim untuk konteks.
     */
    public function aiAssist(Request $request, RagService $rag, ServiceAssistant $assistant)
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'history' => ['nullable', 'array', 'max:20'],
            'history.*.role' => ['required', 'string', 'in:user,assistant'],
            'history.*.message' => ['required', 'string', 'max:2000'],
        ]);

        $user = auth()->user();
        $role = $user?->isKades() ? 'kades' : ($user?->isStaff() ? 'staff' : 'public');
        $channel = $role === 'public' ? 'public' : 'staff'; // enum ai_conversations.channel

        $conversation = AiConversation::firstOrCreate(
            ['session_id' => $request->session()->getId(), 'channel' => $channel],
            ['user_id' => $user?->id, 'started_at' => now()]
        );
        $conversation->update(['last_activity_at' => now()]);
        $conversation->messages()->create(['role' => 'user', 'message' => $validated['message']]);

        // Ambil history dari request (frontend) atau fallback ke DB untuk konteks multi-turn
        $history = $validated['history'] ?? [];
        if (empty($history)) {
            // Fallback: ambil 6 pesan terakhir dari DB
            $history = $conversation->messages()
                ->latest('created_at')
                ->take(7)
                ->get()
                ->reverse()
                ->map(fn ($m) => ['role' => $m->role, 'message' => $m->message])
                ->values()
                ->all();
            // Hapus pesan terakhir (yang baru saja ditambahkan) agar tidak duplikat
            array_pop($history);
        }

        $started = microtime(true);

        // ── Layer 0: ChatbotDataService — data terstruktur langsung dari DB ──
        // Harus dipanggil PERTAMA sebelum RAG/LLM agar pertanyaan numerik seperti
        // "berapa lansia", "jumlah KK", "anggaran desa" dijawab langsung & akurat.
        $dbResult = app(ChatbotDataService::class)->resolve(
            $validated['message'],
            $role,
            $user
        );

        if ($dbResult && $dbResult['found']) {
            // Data DB ditemukan — langsung kembalikan tanpa memanggil LLM
            // (data sudah akurat, tidak perlu diparafrase oleh model)
            $result = [
                'reply'      => $dbResult['reply'],
                'sources'    => $dbResult['sources'],
                'found'      => true,
                'confidence' => null,
            ];
        } else {
            // ── Layer 1: ServiceAssistant — layanan/surat dari katalog ──
            $service = $assistant->answer($validated['message']);

            if ($service) {
                $result = $service + ['confidence' => null];
            } else {
                // ── Layer 2: RAG — cari di dokumen publik ──
                $result = $rag->answer($validated['message'], $role, $user?->id, $history);

                if (! $result['found']) {
                    // ── Layer 3: GeneralKnowledgeService — pengetahuan umum desa dari DB ──
                    $general = app(GeneralKnowledgeService::class)->answer($validated['message'], $history);
                    if ($general) {
                        $result = $general + ['confidence' => null];
                    }
                }
            }
        }

        $assistantMessage = $conversation->messages()->create([
            'role' => 'assistant',
            'message' => $result['reply'],
            'response_time_ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        foreach ($result['sources'] as $source) {
            if (! empty($source['document_id'])) {
                $assistantMessage->sources()->create([
                    'document_id' => $source['document_id'],
                    'excerpt' => $source['excerpt'] ?? null,
                    'relevance_score' => $source['relevance_score'] ?? null,
                    'page_number' => $source['page'] ?? null,
                ]);
            }
        }

        AuditLogger::log('ai_query', 'ai-desa', $conversation, mb_substr($validated['message'], 0, 200), ['role' => $role, 'found' => $result['found']]);

        return response()->json([
            'reply' => $result['reply'],
            'sources' => array_map(fn ($s) => [
                'title' => $s['title'],
                'url' => $s['url'] ?? null,
                'year' => $s['year'] ?? null,
                'category' => $s['category'] ?? null,
                'page' => $s['page'] ?? null,
                'excerpt' => $s['excerpt'] ?? null,
            ], $result['sources']),
            'found' => $result['found'],
        ]);
    }

    /**
     * Endpoint saran pertanyaan kontekstual — dipanggil dari floating widget
     * dan halaman AI Desa untuk menampilkan saran yang relevan dengan halaman.
     */
    public function aiSuggestions(Request $request, RagService $rag)
    {
        $validated = $request->validate([
            'context' => ['nullable', 'string', 'max:500'],
        ]);

        $context = $validated['context'] ?? 'Desa Penambangan informasi layanan dokumen';

        // Gunakan AI provider untuk generate suggestions
        $ai = app(\App\Contracts\AiProviderInterface::class);
        $suggestions = $ai->generateSuggestions($context, 5);

        return response()->json(['suggestions' => $suggestions]);
    }

    private function storeAttachment(LetterRequest $letterRequest, $file, string $label): void
    {
        $letterRequest->attachments()->create([
            'document_name' => $label,
            'file_path' => $file->store('letter_attachments', 'local'), // privat
            'file_type' => strtolower($file->extension() ?: 'bin'),
            'uploaded_at' => now(),
        ]);
    }

    private function nextNumber(): string
    {
        $year = now()->year;
        $last = LetterRequest::where('request_number', 'like', "SRT-{$year}-%")->orderByDesc('request_number')->value('request_number');
        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return sprintf('SRT-%d-%04d', $year, $sequence);
    }
}
