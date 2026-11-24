<?php

namespace Tests\Support;

/**
 * Implementasi default (kosong) untuk method AiProviderInterface yang tidak
 * relevan bagi sebuah tes. Dipakai oleh anonymous class provider palsu agar
 * tes tidak pecah (fatal error "abstract methods") setiap kali interface
 * bertambah method baru: cukup perbarui trait ini.
 */
trait AiProviderTestDefaults
{
    public function answerQuestionWithHistory(string $question, array $passages, array $history = []): ?string
    {
        return null;
    }

    public function answerWithContext(string $question, string $dbAnswer, array $history = []): ?string
    {
        return null;
    }

    public function generateSuggestions(string $context, int $count = 5): array
    {
        return [];
    }
}
