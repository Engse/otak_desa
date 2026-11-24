<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Models\AiConversation;
use App\Models\User;
use App\Services\Ai\AiProviderException;
use Illuminate\Support\Facades\Log;

/**
 * ChatService: Orkestrator AI Assistant Desa berbasis LLM.
 * Menggabungkan:
 * 1. RAG retrieval (dokumen desa berbasis hak akses pengguna)
 * 2. DatabaseQueryService (data aktual terstruktur: penduduk, APBDes, program, profil)
 * 3. ServiceAssistant (katalog permohonan surat & syarat layanan)
 * 4. Riwayat percakapan multi-turn (hingga 10 pesan terakhir)
 * 5. LLM API Provider (Ollama / Anthropic / OpenAI)
 */
class ChatService
{
    public function __construct(
        private AiProviderInterface $ai,
        private RagService $rag,
        private DatabaseQueryService $dbQuery,
        private ServiceAssistant $assistant,
    ) {
    }

    /**
     * Memproses pertanyaan pengguna dan menghasilkan jawaban yang relevan, natural, dan aman.
     *
     * @param  string  $question      Pertanyaan pengguna
     * @param  AiConversation  $conversation  Sesi percakapan
     * @param  string  $role          'public' | 'staff' | 'kades'
     * @param  User|null  $user       User yang sedang login (jika ada)
     * @return array{reply:string,sources:array<int,array<string,mixed>>,found:bool,source_type:string,error:bool,error_message:?string}
     */
    public function answer(string $question, AiConversation $conversation, string $role, ?User $user = null): array
    {
        $question = trim($question);

        // 1. Ambil riwayat percakapan (maksimal 10 pesan terakhir, sebelum pesan saat ini)
        $historyLimit = (int) config('ai.conversation_history_limit', 10);
        // reorder(): relasi messages() sudah punya oldest('created_at'); tanpa ini
        // latest('id') hanya menambah ordering sehingga take() mengambil pesan
        // TERLAMA dan urutan riwayat bisa terbalik bila created_at (presisi detik) sama.
        $recentMessages = $conversation->messages()
            ->reorder()
            ->latest('id')
            ->take($historyLimit)
            ->get()
            ->reverse()
            ->values();

        $conversationHistory = [];
        foreach ($recentMessages as $msg) {
            // Abaikan jika pesan sama persis dengan pertanyaan sekarang di ujung history
            $conversationHistory[] = [
                'role' => $msg->role === 'user' ? 'user' : 'assistant',
                'content' => $msg->message,
            ];
        }

        // 2. Ambil dokumen relevan via RAG (sesuai hak akses role)
        $hits = $this->rag->retrieve($question, $role);
        $sources = [];
        $ragContext = '';
        $passages = [];

        if ($hits->isNotEmpty()) {
            $sources = $this->rag->sources($hits, $role);
            foreach ($hits as $index => $h) {
                $doc = $h['document'];
                $chunk = $h['chunk'];
                $year = $doc->year ?: (preg_match('/\b((?:19|20)\d{2})\b/', (string) $doc->period, $m) ? (int) $m[1] : null);
                $passages[] = [
                    'title' => $doc->title,
                    'text' => $chunk->content,
                    'page' => $chunk->page_number,
                    'year' => $year,
                ];

                $meta = array_filter([
                    $doc->title ? "Dokumen: {$doc->title}" : null,
                    $year ? "Tahun: {$year}" : null,
                    $chunk->page_number ? "Halaman: {$chunk->page_number}" : null,
                ]);
                $ragContext .= '['.($index + 1).'] '.implode(' | ', $meta)."\n".$chunk->content."\n\n";
            }
            $ragContext = trim($ragContext);
        }

        // 3. Ambil data aktual dari database (sesuai hak akses)
        $dbContext = '';
        $dbData = null;
        if (config('ai.database_query_enabled', true)) {
            $dbData = $this->dbQuery->queryRelevantData($question, $role, $user);
            $dbContext = $dbData['text'];
        }

        // 4. Jika ada info katalog layanan surat yang spesifik, masukkan juga ke konteks
        $serviceInfo = $this->assistant->answer($question);
        if ($serviceInfo && ! empty($serviceInfo['reply'])) {
            $dbContext .= ($dbContext ? "\n\n" : '')."KATALOG LAYANAN SURAT:\n".$serviceInfo['reply'];
            if (! empty($serviceInfo['sources'])) {
                $sources = array_merge($sources, $serviceInfo['sources']);
            }
        }

        // 5. Tentukan tipe sumber dominan
        $sourceType = 'llm_general';
        $hasContext = false;

        if ($hits->isNotEmpty()) {
            $sourceType = 'rag';
            $hasContext = true;
        } elseif ($dbData && ! empty($dbData['topics'])) {
            $sourceType = 'database';
            $hasContext = true;
        } elseif ($serviceInfo) {
            $sourceType = 'service';
            $hasContext = true;
        }

        // Jika dalam mode Mock (testing / tanpa LLM):
        // Jika ada hits dokumen, uji apakah kalimat cocok dengan pertanyaan.
        if ($this->ai->isMock()) {
            if ($serviceInfo) {
                return [
                    'reply' => $serviceInfo['reply'],
                    'sources' => $serviceInfo['sources'] ?? [],
                    'found' => true,
                    'source_type' => 'service',
                    'error' => false,
                    'error_message' => null,
                ];
            }

            if ($hits->isNotEmpty() && ! empty($passages)) {
                $mockReply = $this->ai->answerQuestion($question, $passages);
                if ($mockReply !== null && trim($mockReply) !== '') {
                    return [
                        'reply' => $mockReply,
                        'sources' => $sources,
                        'found' => true,
                        'source_type' => 'rag',
                        'error' => false,
                        'error_message' => null,
                    ];
                }
            }

            if ($dbData && ! empty($dbData['topics']) && ! empty($dbData['text'])) {
                return [
                    'reply' => $dbData['text'],
                    'sources' => [],
                    'found' => true,
                    'source_type' => 'database',
                    'error' => false,
                    'error_message' => null,
                ];
            }

            return [
                'reply' => RagService::NOT_FOUND_MESSAGE,
                'sources' => [],
                'found' => false,
                'source_type' => 'none',
                'error' => false,
                'error_message' => null,
            ];
        }

        // 6. Mode Real LLM (Ollama / Anthropic / OpenAI): Panggil dengan konteks lengkap
        try {
            $reply = $this->ai->chatWithContext($question, [
                'role' => $role,
                'ragContext' => $ragContext,
                'dbContext' => $dbContext,
                'conversationHistory' => $conversationHistory,
            ]);

            return [
                'reply' => $reply,
                'sources' => $sources,
                'found' => true,
                'source_type' => $sourceType,
                'error' => false,
                'error_message' => null,
            ];
        } catch (AiProviderException $e) {
            Log::channel('ai')->error('chat_service_llm_error', [
                'question' => mb_substr($question, 0, 200),
                'role' => $role,
                'error' => $e->getMessage(),
            ]);

            // Jika LLM gagal, JANGAN silent fallback ke Mock. Tampilkan error yang jelas dan ramah.
            $friendlyError = $this->getFriendlyErrorMessage($e);

            return [
                'reply' => $friendlyError,
                'sources' => $sources,
                'found' => false,
                'source_type' => 'error',
                'error' => true,
                'error_message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Pesan error yang informatif dan ramah pengguna bila LLM tidak merespons.
     */
    private function getFriendlyErrorMessage(AiProviderException $e): string
    {
        $driver = config('ai.provider', 'ollama');

        if ($driver === 'ollama') {
            return "⚠️ Layanan AI Desa (LLM lokal) sedang tidak dapat dihubungi.\n\n"
                ."Pastikan aplikasi Ollama telah berjalan di server/komputer Anda (perintah: `ollama serve`) "
                ."dan model telah diunduh (contoh: `ollama run qwen2.5:7b`).\n"
                ."Silakan coba beberapa saat lagi.";
        }

        return "⚠️ Layanan AI Desa sedang mengalami gangguan koneksi ke penyedia AI ({$driver}).\n"
            ."Silakan periksa konfigurasi API key atau coba beberapa saat lagi.";
    }
}
