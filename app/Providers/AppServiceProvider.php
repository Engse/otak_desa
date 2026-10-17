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
        // Provider AI dipilih dari .env. Tanpa LLM_API_KEY => MockAiProvider,
        // sehingga seluruh fitur AI tetap berjalan (tanpa jaringan).
        $this->app->singleton(AiProviderInterface::class, function () {
            $mock = new MockAiProvider();
            $driver = strtolower((string) config('ai.provider', 'mock'));
            $key = (string) config('ai.api_key', '');

            if (! in_array($driver, ['anthropic', 'openai'], true) || $key === '') {
                return $mock;
            }

            $model = config('ai.model') ?: ($driver === 'anthropic' ? 'claude-sonnet-4-6' : 'gpt-4o-mini');

            return new FallbackAiProvider(
                new LlmApiProvider($driver, $key, (string) $model, config('ai.base_url'), (int) config('ai.timeout', 20)),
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
