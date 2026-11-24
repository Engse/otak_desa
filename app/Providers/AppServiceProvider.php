<?php

namespace App\Providers;

use App\Contracts\AiProviderInterface;
use App\Services\Ai\FallbackAiProvider;
use App\Services\Ai\LlmApiProvider;
use App\Services\Ai\MockAiProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Provider AI dipilih dari .env.
        // - ollama: LLM lokal via Ollama (default: qwen2.5:7b, port 11434).
        // - anthropic / openai: Cloud LLM via API key.
        // - mock: MockAiProvider untuk testing/demo offline.
        $this->app->singleton(AiProviderInterface::class, function () {
            $mock = new MockAiProvider();
            $driver = strtolower((string) config('ai.provider', 'ollama'));
            $timeout = (int) config('ai.timeout', 60);

            if ($driver === 'ollama') {
                $host = rtrim((string) config('ai.ollama_host', 'http://localhost:11434'), '/');
                $baseUrl = config('ai.base_url') ?: $host.'/v1';
                $model = (string) (config('ai.ollama_model') ?: config('ai.model') ?: 'qwen2.5:3b');

                return new FallbackAiProvider(
                    new LlmApiProvider('ollama', 'ollama', $model, $baseUrl, $timeout),
                    $mock
                );
            }

            $key = (string) config('ai.api_key', '');

            if (! in_array($driver, ['anthropic', 'openai'], true) || $key === '') {
                return $mock;
            }

            $model = config('ai.model') ?: ($driver === 'anthropic' ? 'claude-sonnet-4-6' : 'gpt-4o-mini');

            return new FallbackAiProvider(
                new LlmApiProvider($driver, $key, (string) $model, config('ai.base_url'), $timeout),
                $mock
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useTailwind();
    }
}
