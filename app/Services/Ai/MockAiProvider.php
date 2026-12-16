<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Support\Text;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Provider AI tanpa jaringan/API key — VERSI DITINGKATKAN.
 *
 * Fitur baru:
 *  - answerQuestionWithHistory() : jawab dengan konteks riwayat percakapan (multi-turn).
 *  - generateSuggestions()       : hasilkan saran pertanyaan berdasarkan konteks/topik.
 *  - answerQuestion()            : lebih cerdas — deteksi pertanyaan lanjutan dan konteks.
 *  - chatWithContext()           : mendukung orkestrasi ChatService.
 *
 * Prinsip: TIDAK mengarang fakta. Semua jawaban berasal dari potongan dokumen nyata
 * atau data terstruktur yang diberikan. Konteks hanya dipakai untuk memahami pertanyaan,
 * bukan untuk membuat informasi baru.
 */
class MockAiProvider implements AiProviderInterface
{
    /** Kata pengantar sumber untuk variasi bahasa jawaban */
    private const SOURCE_INTROS = [
        'Berdasarkan dokumen %s: %s',
        'Menurut %s: %s',
        'Dari dokumen %s ditemukan: %s',
        'Dalam %s disebutkan: %s',
    ];

    /** Kata-kata yang menunjukkan pertanyaan lanjutan / referensi ke konteks sebelumnya */
    private const FOLLOW_UP_SIGNALS = [
        'itu', 'tersebut', 'tadi', 'sebelumnya', 'yang tadi', 'apa maksudnya',
        'lebih lanjut', 'lebih detail', 'lebih jelasnya', 'contohnya', 'misalnya',
        'kenapa', 'mengapa', 'bagaimana caranya', 'siapa yang', 'kapan',
    ];

    /** Template saran pertanyaan berdasarkan kategori/topik */
    private const SUGGESTION_TEMPLATES = [
        'anggaran' => [
            'Berapa total anggaran APBDes tahun ini?',
            'Apa saja pos belanja terbesar di APBDes?',
            'Bagaimana realisasi anggaran pembangunan desa?',
            'Apa sumber pendapatan desa terbesar?',
        ],
        'pembangunan' => [
            'Apa saja proyek pembangunan yang sedang berjalan?',
            'Berapa persen progres pembangunan jalan desa?',
            'Kapan target selesai pembangunan infrastruktur?',
            'Siapa penanggung jawab pembangunan dusun?',
        ],
        'layanan' => [
            'Apa syarat membuat surat keterangan domisili?',
            'Berapa lama proses pembuatan KTP?',
            'Dokumen apa yang perlu dibawa untuk mengurus KK?',
            'Bagaimana cara mengajukan permohonan surat secara online?',
        ],
        'rkpdes' => [
            'Apa saja prioritas program RKPDes tahun ini?',
            'Bagaimana target capaian RKPDes bidang pendidikan?',
            'Apa program pemberdayaan masyarakat di RKPDes?',
            'Siapa yang menyusun RKPDes desa ini?',
        ],
        'default' => [
            'Apa visi dan misi Desa Penambangan?',
            'Berapa jumlah penduduk Desa Penambangan?',
            'Apa saja program unggulan desa ini?',
            'Bagaimana struktur organisasi pemerintah desa?',
            'Dokumen apa saja yang tersedia di portal ini?',
        ],
    ];

    public function name(): string
    {
        return 'mock';
    }

    public function model(): string
    {
        return 'mock-enhanced-v2';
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
            $html .= '<p>Poin penting kegiatan:</p><ul>';
            foreach ($points as $pt) {
                $html .= '<li>'.e($pt).'</li>';
            }
            $html .= '</ul>';
        }
        if ($notes !== '') {
            $html .= '<p>Catatan tambahan: '.e($notes).'</p>';
        }

        $summary = Str::limit($lead.($who !== '' ? ' '.$who : ''), 250);
        $caption = Str::limit($activity.($location !== '' ? ' di '.$location : '').($dateHuman !== '' ? ', '.$dateHuman : ''), 150);
        $seoTitle = Str::limit($title.' | Desa Penambangan', 60, '');
        $metaDesc = Str::limit($summary, 155, '');
        $tags = $this->makeTags($activity, $location);
        $hashtags = $this->makeHashtags($tags);

        return [
            'title' => $title,
            'lead' => $lead,
            'content' => $html,
            'summary' => $summary,
            'caption' => $caption,
            'seo_title' => $seoTitle,
            'meta_description' => $metaDesc,
            'tags' => $tags,
            'hashtags' => $hashtags,
        ];
    }

    public function answerQuestion(string $question, array $passages): ?string
    {
        return $this->answerQuestionWithHistory($question, $passages, []);
    }

    public function answerQuestionWithHistory(string $question, array $passages, array $history = []): ?string
    {
        $enrichedQuestion = $this->enrichQuestionFromHistory($question, $history);
        $keywords = Text::keywords($enrichedQuestion);

        // Kontrak AiProviderInterface: null bila potongan tidak memuat jawabannya.
        if (! $keywords || ! $passages) {
            return null;
        }

        $picked = [];
        foreach ($passages as $passage) {
            $hits = [];

            foreach (Text::sentences((string) $passage['text']) as $sentence) {
                $matched = count(array_intersect($keywords, Text::tokens($sentence)));
                if ($matched === 0) {
                    continue;
                }

                // Bobot lebih tinggi untuk kalimat yang cukup informatif (bukan terlalu pendek).
                $weight = str_word_count($sentence) >= 5 ? $matched * 1.2 : $matched;
                $hits[] = ['sentence' => $sentence, 'matched' => $weight];
            }

            if (! $hits) {
                continue;
            }

            usort($hits, fn ($a, $b) => $b['matched'] <=> $a['matched']);
            $picked[] = ['passage' => $passage, 'sentences' => array_slice($hits, 0, 3)];

            if (count($picked) >= 3) {
                break;
            }
        }

        // Tidak ada kalimat yang cocok => jangan mengarang / menjawab dari dokumen yang tidak relevan.
        if (! $picked) {
            return null;
        }

        $paragraphs = [];
        foreach ($picked as $idx => $item) {
            $p = $item['passage'];
            $meta = array_filter([
                ! empty($p['year']) ? 'tahun '.$p['year'] : null,
                ! empty($p['page']) ? 'hlm. '.$p['page'] : null,
            ]);
            $label = '"'.$p['title'].'"'.($meta ? ' ('.implode(', ', $meta).')' : '');
            $sentences = implode(' ', array_map(fn ($h) => trim($h['sentence']), $item['sentences']));

            $template = self::SOURCE_INTROS[$idx % count(self::SOURCE_INTROS)];
            $paragraphs[] = sprintf($template, $label, $sentences);
        }

        $answer = implode("\n\n", $paragraphs);

        // Catatan konteks bila ini pertanyaan lanjutan dan sebelumnya sudah ada jawaban asisten.
        if ($this->isFollowUpQuestion($question, $history)) {
            foreach ($history as $message) {
                if (($message['role'] ?? null) === 'assistant') {
                    return "Melanjutkan penjelasan sebelumnya:\n\n".$answer;
                }
            }
        }

        return $answer;
    }

    public function answerWithContext(string $question, string $dbAnswer, array $history = []): ?string
    {
        $qLower = mb_strtolower($question);

        $templates = [
            'Berdasarkan data resmi pemerintah desa, %s',
            'Sesuai data kependudukan dan administrasi desa: %s',
            'Menurut data terkini Desa Penambangan, %s',
        ];

        $template = $templates[crc32($question) % count($templates)];

        if (str_starts_with($dbAnswer, 'Berdasarkan') || str_starts_with($dbAnswer, 'Total') || str_starts_with($dbAnswer, 'Jumlah')) {
            return $dbAnswer;
        }

        return sprintf($template, lcfirst($dbAnswer));
    }

    public function generateSuggestions(string $context, int $count = 5): array
    {
        $contextLower = mb_strtolower($context);

        $pool = [];
        foreach (self::SUGGESTION_TEMPLATES as $key => $templates) {
            if ($key !== 'default' && str_contains($contextLower, $key)) {
                $pool = array_merge($pool, $templates);
            }
        }

        if (empty($pool)) {
            $pool = self::SUGGESTION_TEMPLATES['default'];
        } else {
            $pool = array_merge($pool, array_slice(self::SUGGESTION_TEMPLATES['default'], 0, 2));
        }

        $pool = array_unique($pool);
        $seed = crc32($context);
        mt_srand($seed);
        shuffle($pool);
        mt_srand();

        return array_values(array_slice($pool, 0, $count));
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

    /**
     * Implementasi chatWithContext untuk MockAiProvider (digunakan saat LLM_PROVIDER=mock dalam testing/demo).
     */
    public function chatWithContext(string $question, array $context): string
    {
        if (config('ai.domain_guardrail.enabled', true) && DomainGuardrail::isOutOfDomain($question)) {
            return DomainGuardrail::refusalMessage();
        }

        if (DomainGuardrail::isGreeting($question)) {
            return DomainGuardrail::greetingReply($question);
        }

        $ragContext = $context['ragContext'] ?? '';
        $dbContext = $context['dbContext'] ?? '';

        if ($ragContext !== '') {
            $keywords = Text::keywords($question);
            $lines = [];
            foreach (Text::sentences($ragContext) as $sentence) {
                if (count(array_intersect($keywords, Text::tokens($sentence))) > 0) {
                    $lines[] = trim($sentence);
                }
            }
            if (! empty($lines)) {
                return implode(' ', array_slice($lines, 0, 3));
            }

            return Text::excerpt($ragContext, 250);
        }

        if ($dbContext !== '') {
            return $dbContext;
        }

        return "Mode Mock AI: Jawaban untuk pertanyaan '{$question}'. Konfigurasikan LLM_PROVIDER=ollama di .env untuk menggunakan LLM lokal sungguhan.";
    }

    // ─── Private helpers ────────────────────────────────────────────────────

    /**
     * Apakah pertanyaan adalah lanjutan dari percakapan sebelumnya?
     *
     * @param  array<int, array{role:string,message:string}>  $history
     */
    private function isFollowUpQuestion(string $question, array $history): bool
    {
        if (empty($history)) {
            return false;
        }

        $qLower = mb_strtolower($question);

        foreach (self::FOLLOW_UP_SIGNALS as $signal) {
            if (str_contains($qLower, $signal)) {
                return true;
            }
        }

        // Pertanyaan sangat pendek (< 4 kata) kemungkinan adalah follow-up
        if (str_word_count($question) < 4) {
            return true;
        }

        return false;
    }

    /**
     * Perkaya pertanyaan dengan topik dari riwayat percakapan untuk retrieval yang lebih baik.
     *
     * @param  array<int, array{role:string,message:string}>  $history
     */
    private function enrichQuestionFromHistory(string $question, array $history): string
    {
        if (empty($history) || ! $this->isFollowUpQuestion($question, $history)) {
            return $question;
        }

        // Ambil pesan user terakhir sebagai konteks tambahan
        $recentHistory = array_slice($history, -4); // 2 turn terakhir
        $contextKeywords = [];

        foreach ($recentHistory as $msg) {
            if ($msg['role'] === 'user') {
                $keywords = Text::keywords($msg['message'] ?? '');
                $contextKeywords = array_merge($contextKeywords, $keywords);
            }
        }

        if (! $contextKeywords) {
            return $question;
        }

        // Tambahkan keyword konteks ke pertanyaan untuk retrieval yang lebih baik
        $contextStr = implode(' ', array_unique(array_slice($contextKeywords, 0, 5)));

        return $question.' '.$contextStr;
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
