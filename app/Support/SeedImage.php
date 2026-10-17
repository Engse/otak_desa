<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Pembuat gambar SVG placeholder bertema "aurora" untuk data demo (berita,
 * galeri, media). Tidak butuh internet / gambar berhak cipta. Hanya dipakai
 * seeder - unggahan pengguna tetap dibatasi JPG/PNG/WEBP/GIF.
 */
class SeedImage
{
    private const PALETTES = [
        ['#061528', '#1d6fd6', '#22d3ee'],
        ['#0a2540', '#7c5cff', '#22d3ee'],
        ['#0d3358', '#0fb4cf', '#7c5cff'],
        ['#071a2e', '#2f8de0', '#f6c85f'],
        ['#0b2c4d', '#22d3ee', '#1d6fd6'],
    ];

    public static function svg(string $title, int $seed = 0, string $label = 'DATA DEMO'): string
    {
        [$c1, $c2, $c3] = self::PALETTES[$seed % count(self::PALETTES)];
        $lines = self::wrap($title, 24, 3);
        $baseY = 360 - (count($lines) - 1) * 40;

        $text = '';
        foreach ($lines as $i => $line) {
            $text .= '<text x="80" y="'.($baseY + $i * 84).'" fill="#ffffff" font-family="Arial, Helvetica, sans-serif" font-size="68" font-weight="800">'
                .htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</text>';
        }

        $label = htmlspecialchars($label, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 750" width="1200" height="750" role="img">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$c1}"/><stop offset="0.65" stop-color="{$c2}"/><stop offset="1" stop-color="{$c3}"/></linearGradient>
    <radialGradient id="glowA" cx="0.2" cy="0.1" r="0.6"><stop offset="0" stop-color="{$c3}" stop-opacity="0.55"/><stop offset="1" stop-color="{$c3}" stop-opacity="0"/></radialGradient>
    <radialGradient id="glowB" cx="0.9" cy="0.9" r="0.5"><stop offset="0" stop-color="#ffffff" stop-opacity="0.28"/><stop offset="1" stop-color="#ffffff" stop-opacity="0"/></radialGradient>
    <pattern id="grid" width="60" height="60" patternUnits="userSpaceOnUse"><path d="M60 0H0V60" fill="none" stroke="#ffffff" stroke-opacity="0.08" stroke-width="1"/></pattern>
  </defs>
  <rect width="1200" height="750" fill="url(#bg)"/>
  <rect width="1200" height="750" fill="url(#glowA)"/>
  <rect width="1200" height="750" fill="url(#glowB)"/>
  <rect width="1200" height="750" fill="url(#grid)"/>
  <circle cx="1010" cy="170" r="120" fill="none" stroke="#ffffff" stroke-opacity="0.25" stroke-width="2"/>
  <circle cx="1010" cy="170" r="70" fill="#ffffff" fill-opacity="0.08"/>
  {$text}
  <rect x="80" y="640" width="360" height="44" rx="22" fill="#ffffff" fill-opacity="0.16"/>
  <text x="104" y="669" fill="#ffffff" font-family="Arial, Helvetica, sans-serif" font-size="20" font-weight="700" letter-spacing="2">DESA PENAMBANGAN · {$label}</text>
</svg>
SVG;
    }

    /** Simpan ke disk 'public' dan kembalikan path relatifnya. */
    public static function store(string $path, string $title, int $seed = 0): string
    {
        Storage::disk('public')->put($path, self::svg($title, $seed));

        return $path;
    }

    /** @return array<int, string> */
    private static function wrap(string $text, int $width, int $maxLines): array
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            if ($current !== '' && mb_strlen($current.' '.$word) > $width) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = trim($current.' '.$word);
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = rtrim($lines[$maxLines - 1], ' ,.').'…';
        }

        return $lines ?: ['Desa Penambangan'];
    }
}
