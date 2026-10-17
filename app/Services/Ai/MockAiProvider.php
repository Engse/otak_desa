<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Support\Text;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Provider AI tanpa jaringan/API key. TIDAK "berpura-pura pintar": ia hanya
 * menata ulang fakta yang diberikan pengguna (draft berita), mengutip kalimat
 * dari potongan dokumen nyata (tanya-jawab), dan memformat temuan yang sudah
 * dihitung dari data (monitoring). Tidak pernah menambah fakta baru.
 */
class MockAiProvider implements AiProviderInterface
{
    public function name(): string
    {
        return 'mock';
    }

    public function model(): string
    {
        return 'mock-template-v1';
    }

    public function isMock(): bool
    {
        return true;
    }

    public function draftNews(array $input): array
    {
        $activity = trim((string) ($input['activity'] ?? '')) ?: 'Kegiatan Desa Penambangan';
        $location = trim((string) ($input['location'] ?? ''));
        $participants = trim((string) ($input['participants'] ?? ''));
        $organizer = trim((string) ($input['organizer'] ?? ''));
        $notes = trim((string) ($input['notes'] ?? ''));
        $points = $this->splitPoints((string) ($input['key_points'] ?? ''));
        $dateHuman = $this->humanDate($input['date'] ?? null);

        $activityTitle = Str::ucfirst($activity);
        $title = $activityTitle;
        if ($location !== '' && ! Str::contains(Str::lower($activityTitle), Str::lower($location))) {
            $title .= ' di '.$location;
        }
        $title = Str::limit($title, 110, '');

        $lead = 'Pemerintah Desa Penambangan, Kecamatan Balongbendo, Kabupaten Sidoarjo, melaksanakan '
            .Str::lcfirst($activity)
            .($dateHuman !== '' ? ' pada '.$dateHuman : '')
            .($location !== '' ? ' di '.$location : '')
            .'.';

        $who = '';
        if ($participants !== '' && $organizer !== '') {
            $who = 'Kegiatan tersebut diikuti oleh '.$participants.' dan diselenggarakan oleh '.$organizer.'.';
        } elseif ($participants !== '') {
            $who = 'Kegiatan tersebut diikuti oleh '.$participants.'.';
        } elseif ($organizer !== '') {
            $who = 'Kegiatan ini diselenggarakan oleh '.$organizer.'.';
        }

        $html = '<p>'.e($lead).'</p>';
        if ($who !== '') {
            $html .= '<p>'.e($who).'</p>';
        }
        if ($points) {
            $html .= '<p>Beberapa hal penting dalam kegiatan ini antara lain:</p><ul>';
            foreach ($points as $point) {
                $html .= '<li>'.e($point).'</li>';
            }
            $html .= '</ul>';
        }
        if ($notes !== '') {
            $html .= '<p>'.e($notes).'</p>';
        }
        $html .= '<p>Pemerintah Desa Penambangan berharap kegiatan ini dapat memberikan manfaat bagi seluruh warga.</p>';

        $summary = Text::excerpt(trim($lead.' '.$who), 200);
        $caption = Str::limit($activityTitle.($location !== '' ? ' di '.$location : '').($dateHuman !== '' ? ', '.$dateHuman : '').'.', 140, '');

        $tags = $this->makeTags($activity, $location);

        return [
            'title' => $title,
            'lead' => $lead,
            'content' => $html,
            'summary' => $summary,
            'caption' => $caption,
            'seo_title' => Str::limit($title, 40, '').' | Desa Penambangan',
            'meta_description' => Text::excerpt($summary, 155),
            'tags' => $tags,
            'hashtags' => $this->makeHashtags($tags),
        ];
    }

    public function answerQuestion(string $question, array $passages): ?string
    {
        $keywords = Text::keywords($question);

        if (! $keywords || ! $passages) {
            return null;
        }

        $picked = [];
        foreach ($passages as $passage) {
            $hits = [];
            foreach (Text::sentences((string) $passage['text']) as $sentence) {
                $matched = count(array_intersect($keywords, Text::tokens($sentence)));
                if ($matched > 0) {
                    $hits[] = ['sentence' => $sentence, 'matched' => $matched];
                }
            }

            if (! $hits) {
                continue;
            }

            usort($hits, fn ($a, $b) => $b['matched'] <=> $a['matched']);
            $picked[] = ['passage' => $passage, 'sentences' => array_slice($hits, 0, 2)];

            if (count($picked) >= 2) {
                break;
            }
        }

        if (! $picked) {
            return null;
        }

        $paragraphs = [];
        foreach ($picked as $item) {
            $p = $item['passage'];
            $meta = array_filter([
                ! empty($p['year']) ? 'tahun '.$p['year'] : null,
                ! empty($p['page']) ? 'hlm. '.$p['page'] : null,
            ]);
            $label = '"'.$p['title'].'"'.($meta ? ' ('.implode(', ', $meta).')' : '');
            $paragraphs[] = 'Menurut dokumen '.$label.': '
                .implode(' ', array_map(fn ($h) => trim($h['sentence']), $item['sentences']));
        }

        return implode("\n\n", $paragraphs);
    }

    public function summarize(string $text, int $maxSentences = 3): string
    {
        $sentences = Text::sentences($text);

        if (count($sentences) <= $maxSentences) {
            return implode(' ', $sentences);
        }

        $freq = [];
        foreach ($sentences as $sentence) {
            foreach (Text::tokens($sentence) as $token) {
                $freq[$token] = ($freq[$token] ?? 0) + 1;
            }
        }

        $scored = [];
        foreach ($sentences as $index => $sentence) {
            $tokens = Text::tokens($sentence);
            $score = $tokens ? array_sum(array_map(fn ($t) => $freq[$t], $tokens)) / sqrt(count($tokens)) : 0;
            $scored[] = ['index' => $index, 'score' => $score];
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
        $top = array_slice($scored, 0, $maxSentences);
        usort($top, fn ($a, $b) => $a['index'] <=> $b['index']);

        return implode(' ', array_map(fn ($t) => $sentences[$t['index']], $top));
    }

    public function analyzeMonitoring(string $topic, array $facts): array
    {
        return [
            'summary' => (string) ($facts['headline'] ?? 'Ringkasan data '.$topic.' dari data terstruktur yang tersedia.'),
            'findings' => array_values($facts['findings'] ?? []),
            'trend' => (string) ($facts['trend'] ?? 'Belum cukup data historis untuk menyimpulkan tren.'),
            'risks' => array_values($facts['risks'] ?? []),
            'recommendations' => array_values($facts['suggestions'] ?? []),
        ];
    }

    /** @return array<int, string> */
    private function splitPoints(string $text): array
    {
        $parts = preg_split('/[\r\n;•]+/u', $text) ?: [];

        return array_values(array_filter(array_map(fn ($p) => trim($p, " \t-*"), $parts), fn ($p) => $p !== ''));
    }

    private function humanDate(mixed $date): string
    {
        $date = trim((string) $date);

        if ($date === '') {
            return '';
        }

        try {
            return Carbon::parse($date)->locale('id')->translatedFormat('j F Y');
        } catch (\Throwable $e) {
            return $date;
        }
    }

    /** @return array<int, string> */
    private function makeTags(string $activity, string $location): array
    {
        $tags = [];
        foreach (Text::tokens($activity, false) as $word) {
            if (mb_strlen($word) >= 4 && ! ctype_digit($word)) {
                $tags[] = Str::title($word);
            }
        }
        $tags = array_slice(array_values(array_unique($tags)), 0, 4);

        if ($location !== '') {
            $tags[] = Str::limit($location, 30, '');
        }
        $tags[] = 'Desa Penambangan';

        return array_values(array_unique($tags));
    }

    /** @param  array<int, string>  $tags */
    private function makeHashtags(array $tags): array
    {
        $hashtags = ['#DesaPenambangan', '#Balongbendo', '#Sidoarjo'];

        foreach (array_slice($tags, 0, 3) as $tag) {
            $clean = preg_replace('/[^A-Za-z0-9]/', '', Str::studly($tag)) ?? '';
            if ($clean !== '') {
                $hashtags[] = '#'.$clean;
            }
        }

        return array_values(array_unique($hashtags));
    }
}
