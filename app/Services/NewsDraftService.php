<?php

namespace App\Services;

use App\Contracts\AiProviderInterface;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Str;

/**
 * "Bantu Buat Berita": menghasilkan DRAFT dari fakta yang diinput.
 * Hasil TIDAK pernah otomatis terbit - pengguna wajib meninjau lalu menekan
 * tombol Terbitkan.
 */
class NewsDraftService
{
    public function __construct(private AiProviderInterface $ai)
    {
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function generate(array $input): array
    {
        $started = microtime(true);
        $draft = $this->ai->draftNews($input);

        $draft['content'] = HtmlSanitizer::clean($draft['content']);
        $draft['title'] = Str::limit(trim(strip_tags($draft['title'])), 150, '');
        $draft['seo_title'] = Str::limit(trim(strip_tags($draft['seo_title'])), 70, '');
        $draft['meta_description'] = Str::limit(trim(strip_tags($draft['meta_description'])), 160, '');

        \Illuminate\Support\Facades\Log::channel('ai')->info('news_draft', [
            'user_id' => auth()->id(),
            'provider' => $this->ai->name(),
            'model' => $this->ai->model(),
            'activity' => Str::limit((string) ($input['activity'] ?? ''), 120, ''),
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        return $draft + [
            'provider' => $this->ai->name(),
            'model' => $this->ai->model(),
            'is_mock' => $this->ai->isMock(),
            'notice' => 'Draft dibuat oleh AI. Periksa kembali seluruh fakta (nama, tanggal, angka) sebelum menerbitkan.',
        ];
    }
}
