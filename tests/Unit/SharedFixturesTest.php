<?php

namespace Tests\Unit;

use App\Services\EmbeddingService;
use App\Services\TextChunker;
use App\Support\Series;
use App\Support\Text;
use PHPUnit\Framework\TestCase;

/**
 * Memverifikasi implementasi PHP terhadap fixture yang dihasilkan implementasi
 * Python (python/tools/make_fixtures.py). Bila salah satu sisi berubah tanpa
 * yang lain, test ini (atau padanannya di python/tests) akan gagal.
 */
class SharedFixturesTest extends TestCase
{
    private static array $fixtures;

    public static function setUpBeforeClass(): void
    {
        self::$fixtures = json_decode((string) file_get_contents(__DIR__.'/../fixtures/shared_cases.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_stemmer_matches_python_port(): void
    {
        foreach (self::$fixtures['stems'] as $word => $expected) {
            $this->assertSame($expected, Text::stem((string) $word), "stem({$word})");
        }
    }

    public function test_keywords_match_python_port(): void
    {
        foreach (self::$fixtures['keywords'] as $case) {
            $this->assertSame($case['keywords'], Text::keywords($case['q']), $case['q']);
        }
    }

    public function test_sentence_splitting_matches_python_port(): void
    {
        foreach (self::$fixtures['sentences'] as $case) {
            $this->assertSame($case['sentences'], Text::sentences($case['text']));
        }
    }

    public function test_hash_embeddings_match_python_port(): void
    {
        // Tes unit murni (tanpa container Laravel): semua pembacaan config() di-stub.
        $service = new class extends EmbeddingService {
            public function driver(): string
            {
                return 'hash';
            }

            public function dimensions(): int
            {
                return 256;
            }
        };

        foreach (self::$fixtures['embeddings'] as $case) {
            $vector = $service->embed($case['text']);
            $this->assertCount(count($case['vector']), $vector);
            foreach ($case['vector'] as $i => $expected) {
                $this->assertEqualsWithDelta($expected, $vector[$i], 1e-4, "dimensi {$i} untuk \"{$case['text']}\"");
            }
        }
    }

    public function test_chunker_matches_python_port(): void
    {
        foreach (self::$fixtures['chunks'] as $case) {
            $this->assertSame($case['chunks'], (new TextChunker())->chunk($case['pages'], $case['size'], $case['overlap']));
        }
    }

    public function test_time_series_functions_match_python_port(): void
    {
        foreach (self::$fixtures['series'] as $case) {
            $values = $case['values'];

            $this->assertEqualsWithDelta($case['forecast'], Series::forecast($values, 3), 1e-9);

            $anomalies = Series::anomalies($values);
            $this->assertCount(count($case['anomalies']), $anomalies);
            foreach ($case['anomalies'] as $i => $expected) {
                $this->assertSame($expected['index'], $anomalies[$i]['index']);
                $this->assertEqualsWithDelta($expected['value'], $anomalies[$i]['value'], 1e-9);
                $this->assertEqualsWithDelta($expected['z'], $anomalies[$i]['z'], 0.011);
            }

            foreach (Series::detrend($values) as $i => $residual) {
                $this->assertEqualsWithDelta($case['detrend'][$i], $residual, 1e-5);
            }
        }
    }
}
