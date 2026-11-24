<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Log;

/**
 * Membungkus provider utama; bila gagal (jaringan/key salah/format aneh)
 * otomatis memakai MockAiProvider agar fitur AI tidak pernah mati saat demo.
 */
class FallbackAiProvider implements AiProviderInterface
{
    private AiProviderInterface $lastUsed;

    public function __construct(
        private AiProviderInterface $primary,
        private AiProviderInterface $fallback,
    ) {
        $this->lastUsed = $primary;
    }

    public function name(): string
    {
        return $this->lastUsed->name();
    }

    public function model(): string
    {
        return $this->lastUsed->model();
    }

    public function isMock(): bool
    {
        return $this->lastUsed->isMock();
    }

    public function fallbackUsed(): bool
    {
        return $this->lastUsed === $this->fallback;
    }

    public function draftNews(array $input): array
    {
        return $this->run(fn (AiProviderInterface $p) => $p->draftNews($input));
    }

    public function answerQuestion(string $question, array $passages): ?string
    {
        return $this->run(fn (AiProviderInterface $p) => $p->answerQuestion($question, $passages));
    }

    public function answerQuestionWithHistory(string $question, array $passages, array $history = []): ?string
    {
        return $this->run(fn (AiProviderInterface $p) => $p->answerQuestionWithHistory($question, $passages, $history));
    }

    public function answerWithContext(string $question, string $dbAnswer, array $history = []): ?string
    {
        return $this->run(fn (AiProviderInterface $p) => $p->answerWithContext($question, $dbAnswer, $history));
    }

    public function generateSuggestions(string $context, int $count = 5): array
    {
        return $this->run(fn (AiProviderInterface $p) => $p->generateSuggestions($context, $count));
    }

    public function summarize(string $text, int $maxSentences = 3): string
    {
        return $this->run(fn (AiProviderInterface $p) => $p->summarize($text, $maxSentences));
    }

    public function analyzeMonitoring(string $topic, array $facts): array
    {
        return $this->run(fn (AiProviderInterface $p) => $p->analyzeMonitoring($topic, $facts));
    }

    /**
     * Chatbot AI Desa TIDAK BOLEH silent fallback ke Mock.
     * Jika provider utama (LLM) gagal, lemparkan exception agar error ditampilkan dengan jelas.
     */
    public function chatWithContext(string $question, array $context): string
    {
        $this->lastUsed = $this->primary;

        try {
            return $this->primary->chatWithContext($question, $context);
        } catch (AiProviderException $e) {
            Log::channel('ai')->error('llm_chat_failed_no_fallback', [
                'provider' => $this->primary->name(),
                'model' => $this->primary->model(),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function run(callable $call): mixed
    {
        try {
            $this->lastUsed = $this->primary;

            return $call($this->primary);
        } catch (AiProviderException $e) {
            Log::channel('ai')->warning('provider_fallback', [
                'provider' => $this->primary->name(),
                'error' => $e->getMessage(),
            ]);

            $this->lastUsed = $this->fallback;

            return $call($this->fallback);
        }
    }
}
