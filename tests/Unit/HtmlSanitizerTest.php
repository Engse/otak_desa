<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_dangerous_elements_are_removed_with_their_content(): void
    {
        $clean = HtmlSanitizer::clean('<p>Aman</p><script>alert(1)</script><iframe src="https://evil"></iframe><style>body{}</style><form><input></form>');

        $this->assertSame('<p>Aman</p>', $clean);
    }

    public function test_event_handler_attributes_are_stripped(): void
    {
        $clean = HtmlSanitizer::clean('<p onclick="x()" style="color:red" class="a">Halo</p><img src="/a.jpg" onerror="alert(1)" alt="foto">');

        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('style=', $clean);
        $this->assertStringContainsString('<img src="/a.jpg" alt="foto">', $clean);
    }

    public function test_javascript_and_data_urls_are_removed(): void
    {
        $clean = HtmlSanitizer::clean('<a href="javascript:alert(1)">a</a><a href="  JaVa&#x09;Script:alert(1)">b</a><a href="data:text/html;base64,AAAA">c</a><img src="data:image/png;base64,AAAA">');

        $this->assertStringNotContainsString('javascript', strtolower($clean));
        $this->assertStringNotContainsString('data:', $clean);
        $this->assertStringNotContainsString('<img', $clean);
    }

    public function test_safe_markup_is_preserved(): void
    {
        $html = '<h2>Judul</h2><p>Teks <strong>tebal</strong> dan <em>miring</em></p><ul><li>Satu</li></ul><blockquote>Kutipan</blockquote><a href="https://desa.test/x">tautan</a><a href="/berita">relatif</a>';

        $clean = HtmlSanitizer::clean($html);

        foreach (['<h2>Judul</h2>', '<strong>tebal</strong>', '<ul><li>Satu</li></ul>', '<blockquote>Kutipan</blockquote>', 'href="https://desa.test/x"', 'href="/berita"'] as $fragment) {
            $this->assertStringContainsString($fragment, $clean);
        }
    }

    public function test_blank_target_links_get_noopener(): void
    {
        $clean = HtmlSanitizer::clean('<a href="https://x.test" target="_blank">x</a><a href="https://y.test" target="_top">y</a>');

        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringNotContainsString('_top', $clean);
    }

    public function test_unknown_tags_are_unwrapped_and_text_is_kept(): void
    {
        $this->assertSame('<p>isi dalam</p>', HtmlSanitizer::clean('<custom-tag><p>isi dalam</p></custom-tag>'));
    }

    public function test_protocol_relative_urls_are_rejected(): void
    {
        $this->assertStringNotContainsString('href', HtmlSanitizer::clean('<a href="//evil.test/x">x</a>'));
    }

    public function test_utf8_text_is_not_mangled(): void
    {
        $this->assertStringContainsString('Pembangunan jalan — Dusun Kedungsari “baru”', HtmlSanitizer::clean('<p>Pembangunan jalan — Dusun Kedungsari “baru”</p>'));
    }

    public function test_empty_input(): void
    {
        $this->assertSame('', HtmlSanitizer::clean(null));
        $this->assertSame('', HtmlSanitizer::clean('   '));
    }
}
