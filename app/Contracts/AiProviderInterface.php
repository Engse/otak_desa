<?php

namespace App\Contracts;

/**
 * Abstraksi penyedia AI. Aplikasi TIDAK terikat ke satu vendor:
 * MockAiProvider (tanpa jaringan/API key) atau LlmApiProvider (Anthropic /
 * OpenAI-compatible) dipilih lewat config/ai.php + .env.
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

    public function summarize(string $text, int $maxSentences = 3): string;

    /**
     * Interpretasi data monitoring. Hasilnya bahan pertimbangan, bukan keputusan administratif.
     *
     * @param  array<string, mixed>  $facts  data terstruktur dari InsightService
     * @return array{summary:string,findings:array<int,string>,trend:string,risks:array<int,string>,recommendations:array<int,string>}
     */
    public function analyzeMonitoring(string $topic, array $facts): array;
}
