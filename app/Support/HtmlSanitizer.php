<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitizer HTML berbasis allowlist untuk isi berita dari editor WYSIWYG.
 * Menghapus <script>, <iframe>, atribut on*, URL javascript:/data:, dll.
 * Dijalankan SAAT MENYIMPAN, sehingga yang tersimpan di database sudah aman
 * dan boleh dirender dengan {!! !!}.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'h2', 'h3', 'h4', 'ul', 'ol', 'li',
        'blockquote', 'a', 'img', 'figure', 'figcaption', 'hr', 'table', 'thead', 'tbody',
        'tr', 'th', 'td', 'span', 'pre', 'code',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];

    /** Elemen yang dibuang BESERTA isinya. */
    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea',
        'select', 'option', 'link', 'meta', 'svg', 'math', 'noscript', 'template', 'audio', 'video',
    ];

    public static function clean(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementsByTagName('div')->item(0);

        if (! $root) {
            return e(strip_tags($html));
        }

        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        // Jaga-jaga: libxml dapat menulis karakter non-ASCII sebagai entitas numerik.
        $out = preg_replace_callback('/&#(x[0-9a-f]+|\d+);/i', function (array $m) {
            $code = strtolower($m[1][0]) === 'x' ? hexdec(substr($m[1], 1)) : (int) $m[1];

            return ($code > 127 && $code <= 0x10FFFF && ($code < 0xD800 || $code > 0xDFFF)) ? mb_chr($code, 'UTF-8') : $m[0];
        }, $out) ?? $out;

        return trim($out);
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                    $node->removeChild($child);

                    continue;
                }

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    // Tag tak dikenal: buang tagnya, pertahankan isinya (sudah dibersihkan).
                    self::walk($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);

                    continue;
                }

                self::cleanAttributes($child, $tag);
                self::walk($child);

                continue;
            }

            if ($child->nodeType === XML_COMMENT_NODE || $child->nodeType === XML_PI_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);
            }
        }
    }

    private static function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);

            if (! in_array($name, $allowed, true)) {
                $element->removeAttribute($attribute->name);

                continue;
            }

            if (in_array($name, ['href', 'src'], true) && ! self::isSafeUrl($attribute->value, $name === 'src')) {
                $element->removeAttribute($attribute->name);
            }
        }

        if ($tag === 'a') {
            if ($element->getAttribute('target') === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            } else {
                $element->removeAttribute('target');
            }
        }

        if ($tag === 'img' && ! $element->hasAttribute('src')) {
            $element->parentNode?->removeChild($element);
        }
    }

    private static function isSafeUrl(string $url, bool $isImage): bool
    {
        // Buang karakter kontrol/spasi yang biasa dipakai menyamarkan "java\nscript:".
        $clean = preg_replace('/[\x00-\x20\x7f]+/u', '', $url) ?? '';

        if ($clean === '') {
            return false;
        }

        if (str_starts_with($clean, '/') || str_starts_with($clean, '#')) {
            return ! str_starts_with($clean, '//');
        }

        $schemes = $isImage ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'];
        $scheme = strtolower((string) parse_url($clean, PHP_URL_SCHEME));

        return in_array($scheme, $schemes, true);
    }
}
