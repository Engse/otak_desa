<?php

namespace Tests\Unit;

use App\Support\Phone;
use App\Support\Text;
use PHPUnit\Framework\TestCase;

class TextTest extends TestCase
{
    public function test_stemmer_unifies_indonesian_word_variants(): void
    {
        $this->assertSame(Text::stem('pembangunan'), Text::stem('membangun'));
        $this->assertSame('bangun', Text::stem('pembangunan'));
        $this->assertSame('jalan', Text::stem('jalan'));
        $this->assertSame('2026', Text::stem('2026'));
    }

    public function test_keywords_drop_stopwords_and_keep_numbers(): void
    {
        $keywords = Text::keywords('Apa target RKPDes tahun 2026?');

        $this->assertContains('2026', $keywords);
        $this->assertContains('target', $keywords);
        $this->assertNotContains('apa', $keywords);
        $this->assertNotContains('tahun', $keywords);
    }

    public function test_sentences_split_on_punctuation_without_breaking_numbers(): void
    {
        $sentences = Text::sentences('Anggaran jalan Rp 350.000.000. Penanggung jawab Dewi. Selesai!');

        $this->assertCount(3, $sentences);
        $this->assertStringContainsString('350.000.000', $sentences[0]);
    }

    public function test_plain_text_and_excerpt(): void
    {
        $this->assertSame('Halo dunia lagi', Text::plain('<p>Halo dunia</p><p>lagi</p>'));
        $excerpt = Text::excerpt(str_repeat('kata ', 100), 50);
        $this->assertLessThanOrEqual(52, mb_strlen($excerpt));
        $this->assertStringEndsWith('…', $excerpt);
        $this->assertSame('pendek', Text::excerpt('pendek', 50));
    }

    public function test_read_time_is_at_least_one_minute(): void
    {
        $this->assertSame(1, Text::readTime('sedikit kata'));
        $this->assertSame(2, Text::readTime(str_repeat('kata ', 300)));
    }

    public function test_phone_normalization(): void
    {
        $this->assertSame('081234567890', Phone::normalize('+62 812-3456-7890'));
        $this->assertSame('081234567890', Phone::normalize('0812 3456 7890'));
        $this->assertSame('', Phone::normalize(null));
    }
}
