<?php

namespace Tests\Unit;

use App\Services\Ai\MockAiProvider;
use App\Services\EmbeddingService;
use App\Services\TextChunker;
use PHPUnit\Framework\TestCase;

class RagComponentsTest extends TestCase
{
    public function test_chunker_keeps_page_numbers_and_respects_size(): void
    {
        $page = str_repeat('Kalimat contoh tentang pembangunan jalan desa. ', 40);
        $chunks = (new TextChunker())->chunk([['page' => 1, 'text' => $page], ['page' => 2, 'text' => 'Halaman dua singkat.']], 400, 60);

        $this->assertGreaterThan(2, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(520, mb_strlen($chunk['text']));
            $this->assertContains($chunk['page'], [1, 2]);
        }
        $this->assertSame(2, end($chunks)['page']);
    }

    public function test_chunker_handles_empty_input(): void
    {
        $this->assertSame([], (new TextChunker())->chunk([]));
        $this->assertSame([], (new TextChunker())->chunk([['page' => 1, 'text' => '   ']]));
    }

    public function test_embedding_is_normalized_and_deterministic(): void
    {
        $service = $this->embeddings();
        $a = $service->embed('anggaran pembangunan jalan');
        $b = $service->embed('anggaran pembangunan jalan');

        $this->assertCount(256, $a);
        $this->assertSame($a, $b);
        $this->assertEqualsWithDelta(1.0, sqrt(array_sum(array_map(fn ($v) => $v * $v, $a))), 0.01);
    }

    public function test_similar_text_scores_higher_than_unrelated_text(): void
    {
        $service = $this->embeddings();
        $query = $service->embed('anggaran pembangunan jalan');

        $similar = EmbeddingService::cosine($query, $service->embed('biaya membangun jalan dusun'));
        $unrelated = EmbeddingService::cosine($query, $service->embed('resep nasi goreng pedas enak'));

        $this->assertGreaterThan($unrelated, $similar);
        $this->assertEqualsWithDelta(1.0, EmbeddingService::cosine($query, $query), 0.001);
    }

    public function test_cosine_of_empty_vectors_is_zero(): void
    {
        $this->assertSame(0.0, EmbeddingService::cosine([], []));
        $this->assertSame(0.0, EmbeddingService::cosine([0, 0], [1, 1]));
    }

    public function test_mock_answer_is_extractive_and_null_when_nothing_matches(): void
    {
        $mock = new MockAiProvider();
        $passages = [['title' => 'APBDes 2026', 'text' => 'Anggaran pembangunan jalan Dusun A sebesar Rp 350.000.000. Kalimat lain yang tidak relevan.', 'page' => 2, 'year' => 2026]];

        $answer = $mock->answerQuestion('Berapa anggaran pembangunan jalan?', $passages);

        $this->assertStringContainsString('350.000.000', $answer);
        $this->assertStringContainsString('hlm. 2', $answer);
        $this->assertStringNotContainsString('tidak relevan', $answer);
        $this->assertNull($mock->answerQuestion('Siapa presiden Amerika?', $passages));
        $this->assertNull($mock->answerQuestion('Apa saja?', []));
    }

    public function test_mock_summary_respects_the_sentence_limit(): void
    {
        $text = 'Kalimat satu tentang jalan desa. Kalimat dua tentang anggaran jalan desa. Kalimat tiga tentang drainase. Kalimat empat tentang posyandu balita.';

        $this->assertLessThanOrEqual(2, count(\App\Support\Text::sentences((new MockAiProvider())->summarize($text, 2))));
    }

    public function test_mock_news_draft_contains_only_provided_facts(): void
    {
        $draft = (new MockAiProvider())->draftNews(['activity' => 'kerja bakti', 'location' => 'RT 02']);

        $this->assertStringContainsString('kerja bakti', $draft['content']);
        $this->assertStringNotContainsString('diikuti oleh', $draft['content']);
        $this->assertNotEmpty($draft['tags']);
        $this->assertContains('#DesaPenambangan', $draft['hashtags']);
        $this->assertLessThanOrEqual(70, mb_strlen($draft['seo_title']));
    }

    private function embeddings(): EmbeddingService
    {
        // Tes unit murni (tanpa container Laravel): semua pembacaan config() di-stub.
        return new class extends EmbeddingService {
            public function driver(): string
            {
                return 'hash';
            }

            public function dimensions(): int
            {
                return 256;
            }

            public function modelName(): string
            {
                return 'hash-ngram-256';
            }
        };
    }
}
