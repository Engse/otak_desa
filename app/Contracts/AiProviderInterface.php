<?php

namespace App\Contracts;

/**
 * Abstraksi penyedia AI. Aplikasi TIDAK terikat ke satu vendor:
 * MockAiProvider (tanpa jaringan/API key) atau LlmApiProvider (Anthropic /
 * OpenAI-compatible / Ollama) dipilih lewat config/ai.php + .env.
 */
interface AiProviderInterface
{
    public function name(): string;

    public function model(): string;

    public function isMock(): bool;

    /**
     * Draft berita dari fakta yang diinput pengguna. TIDAK BOLEH mengarang
     * fakta (nama, angka, kutipan) di luar input.
     *
     * @param  array{activity?:string,date?:string,location?:string,participants?:string,organizer?:string,key_points?:string,notes?:string}  $input
     * @return array{title:string,lead:string,content:string,summary:string,caption:string,seo_title:string,meta_description:string,tags:array<int,string>,hashtags:array<int,string>}
     */
    public function draftNews(array $input): array;

    /**
     * Jawab pertanyaan HANYA dari potongan dokumen. Kembalikan null bila
     * potongan tidak memuat jawabannya (sistem lalu menjawab "tidak ditemukan").
     *
     * @param  array<int, array{title:string,text:string,page:?int,year:?int}>  $passages
     */
    public function answerQuestion(string $question, array $passages): ?string;

    /**
     * Jawab pertanyaan dengan konteks riwayat percakapan (multi-turn).
     *
     * @param  array<int, array{title:string,text:string,page:?int,year:?int}>  $passages
     * @param  array<int, array{role:string,message:string}>  $history  pesan sebelumnya
     */
    public function answerQuestionWithHistory(string $question, array $passages, array $history = []): ?string;

    /**
     * Jawab pertanyaan dengan data terstruktur dari database (bukan dari dokumen).
     * Digunakan saat chatbot mengambil data numerik/faktual langsung dari DB.
     * Model AI hanya menyusun ulang jawaban agar lebih natural — tidak boleh menambah data baru.
     *
     * @param  array<int, array{role:string,message:string}>  $history
     */
    public function answerWithContext(string $question, string $dbAnswer, array $history = []): ?string;

    /**
     * Generate saran pertanyaan berdasarkan topik/konteks halaman.
     *
     * @return array<int, string>
     */
    public function generateSuggestions(string $context, int $count = 5): array;

    public function summarize(string $text, int $maxSentences = 3): string;

    /**
     * Interpretasi data monitoring. Hasilnya bahan pertimbangan, bukan keputusan administratif.
     *
     * @param  array<string, mixed>  $facts  data terstruktur dari InsightService
     * @return array{summary:string,findings:array<int,string>,trend:string,risks:array<int,string>,recommendations:array<int,string>}
     */
    public function analyzeMonitoring(string $topic, array $facts): array;

    /**
     * Chat dengan konteks multi-sumber dan riwayat percakapan.
     * Method ini digunakan oleh ChatService untuk chatbot AI Desa.
     *
     * @param  string  $question  Pertanyaan user saat ini
     * @param  array{role?:string,ragContext?:string,dbContext?:string,conversationHistory?:array<int,array{role:string,content:string}>,hasContext?:bool,sourceType?:string,systemPrompt?:string}  $context
     * @return string  Jawaban LLM
     */
    public function chatWithContext(string $question, array $context): string;
}
