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
 *  - answerQuestion()            : lebih cerdas — deteкsi pertanyaan lanjutan dan konteks.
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

    /**
     * Jawab pertanyaan standar (tanpa riwayat percakapan).
     * Delegasikan ke answerQuestionWithHistory dengan history kosong.
     */
    public function answerQuestion(string $question, array $passages): ?string
    {
        return $this->answerQuestionWithHistory($question, $passages, []);
    }

    /**
     * Jawab pertanyaan dengan data faktual dari database.
     * MockProvider: kembalikan dbAnswer langsung (sudah dalam format yang readable).
     *
     * @param  array<int, array{role:string,message:string}>  $history
     */
    public function answerWithContext(string $question, string $dbAnswer, array $history = []): ?string
    {
        // MockProvider tidak memanggil API — kembalikan data apa adanya.
        // Data dari ChatbotDataService sudah berbentuk teks yang readable.
        return $dbAnswer ?: null;
    }

    /**
     * Jawab pertanyaan dengan konteks riwayat percakapan (multi-turn).
     *
     * Strategi:
     * 1. Periksa apakah pertanyaan adalah lanjutan — jika ya, perkaya dengan konteks sebelumnya.
     * 2. Ambil kalimat relevan dari passages (BM25-like keyword matching).
     * 3. Susun jawaban dengan format yang lebih natural dan informatif.
     */
    public function answerQuestionWithHistory(string $question, array $passages, array $history = []): ?string
    {
        $enrichedQuestion = $this->enrichQuestionFromHistory($question, $history);
        $keywords = Text::keywords($enrichedQuestion);

        if (! $keywords || ! $passages) {
            return null;
        }

        $picked = [];
        foreach ($passages as $passage) {
            $hits = [];
            $sentences = Text::sentences((string) $passage['text']);

            foreach ($sentences as $sentence) {
                $matched = count(array_intersect($keywords, Text::tokens($sentence)));
                $sentLen = str_word_count($sentence);
                // Bobot: lebih tinggi untuk kalimat yang lebih informatif (bukan terlalu pendek)
                $weight = $sentLen >= 5 ? $matched * 1.2 : $matched;
                if ($matched > 0) {
                    $hits[] = ['sentence' => $sentence, 'matched' => $weight, 'len' => $sentLen];
                }
            }

            if (! $hits) {
                continue;
            }

            usort($hits, fn ($a, $b) => $b['matched'] <=> $a['matched']);
            // Ambil hingga 3 kalimat terbaik per passage (lebih banyak dari sebelumnya)
            $picked[] = ['passage' => $passage, 'sentences' => array_slice($hits, 0, 3)];

            if (count($picked) >= 3) {
                break;
            }
        }

        if (! $picked) {
            return null;
        }

        $paragraphs = [];
        $introTemplates = self::SOURCE_INTROS;

        foreach ($picked as $idx => $item) {
            $p = $item['passage'];
            $meta = array_filter([
                ! empty($p['year']) ? 'tahun '.$p['year'] : null,
                ! empty($p['page']) ? 'halaman '.$p['page'] : null,
            ]);
            $label = '"'.$p['title'].'"'.($meta ? ' ('.implode(', ', $meta).')' : '');
            $sentences = implode(' ', array_map(fn ($h) => trim($h['sentence']), $item['sentences']));

            // Variasikan template intro untuk jawaban yang lebih natural
            $template = $introTemplates[$idx % count($introTemplates)];
            $paragraphs[] = sprintf($template, $label, $sentences);
        }

        // Tambahkan catatan konteks jika ini pertanyaan lanjutan
        $isFollowUp = $this->isFollowUpQuestion($question, $history);
        $answer = implode("\n\n", $paragraphs);

        if ($isFollowUp && count($history) > 0) {
            $lastAssistant = collect($history)->where('role', 'assistant')->last();
            if ($lastAssistant && strlen($answer) > 0) {
                $answer = "Melanjutkan penjelasan sebelumnya:\n\n".$answer;
            }
        }

        return $answer;
    }

    /**
     * Generate saran pertanyaan berdasarkan konteks/topik.
     * Menganalisis kata kunci konteks untuk memilih kategori yang relevan.
     *
     * @return array<int, string>
     */
    public function generateSuggestions(string $context, int $count = 5): array
    {
        $contextLower = mb_strtolower($context);
        $selected = [];

        // Deteksi kategori dari konteks
        $categoryScores = [];
        foreach (array_keys(self::SUGGESTION_TEMPLATES) as $category) {
            if ($category === 'default') {
                continue;
            }
            $score = substr_count($contextLower, $category);
            // Tambahkan sinonim/kata terkait
            $synonyms = [
                'anggaran' => ['apbdes', 'keuangan', 'belanja', 'pendapatan', 'dana'],
                'pembangunan' => ['infrastruktur', 'jalan', 'proyek', 'konstruksi', 'fisik'],
                'layanan' => ['surat', 'pelayanan', 'permohonan', 'administrasi', 'ktp', 'kk'],
                'rkpdes' => ['rencana', 'program', 'kegiatan', 'musrenbang', 'rpjmdes'],
            ];
            foreach (($synonyms[$category] ?? []) as $syn) {
                $score += substr_count($contextLower, $syn);
            }
            $categoryScores[$category] = $score;
        }

        arsort($categoryScores);
        $topCategory = array_key_first($categoryScores) ?? 'default';
        $topScore = $categoryScores[$topCategory] ?? 0;

        // Gunakan kategori terbaik, fallback ke default
        $pool = $topScore > 0
            ? array_merge(
                self::SUGGESTION_TEMPLATES[$topCategory],
                array_slice(self::SUGGESTION_TEMPLATES['default'], 0, 2)
            )
            : self::SUGGESTION_TEMPLATES['default'];

        // Shuffle untuk variasi, ambil sejumlah $count
        shuffle($pool);

        return array_slice(array_values(array_unique($pool)), 0, $count);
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
