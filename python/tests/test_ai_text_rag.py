import json
from pathlib import Path
import os
import re
import sys
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
PY = os.path.abspath(os.path.join(HERE, '..'))
ROOT = os.path.abspath(os.path.join(PY, '..'))
sys.path.insert(0, PY)

from desa_ai import embedding, text  # noqa: E402
from desa_ai.chunker import chunk  # noqa: E402
from desa_ai.metrics import evaluate, f1, precision_at_k, recall_at_k, reciprocal_rank  # noqa: E402
from desa_ai.retrieval import build_chunks, hybrid_retrieve  # noqa: E402
import rag_eval  # noqa: E402
from tools import export_seed_corpus  # noqa: E402


def load_docs():
    return json.loads(Path(os.path.join(PY, 'data', 'seed_documents.json')).read_text(encoding='utf-8'))


class TextTests(unittest.TestCase):
    def test_stemmer_rules(self):
        self.assertEqual(text.stem('pembangunan'), text.stem('membangun'))
        self.assertEqual(text.stem('ditetapkan'), text.stem('menetapkan'))
        self.assertEqual(text.stem('pemasangan'), 'pasang')
        self.assertEqual(text.stem('penyaluran'), 'salur')
        self.assertEqual(text.stem('2026'), '2026')
        self.assertEqual(text.stem('jalan'), 'jalan')

    def test_keywords_drop_stopwords_and_question_framing(self):
        kw = text.keywords('Dokumen apa yang membahas pembangunan jalan Dusun A tahun 2026?')
        self.assertIn('2026', kw)
        self.assertIn('bangun', kw)
        for dropped in ('apa', 'yang', 'dokumen', 'bahas', 'tahun'):
            self.assertNotIn(dropped, kw)

    def test_sentences_do_not_split_numbers(self):
        parts = text.sentences('Anggaran jalan Rp 350.000.000. Penanggung jawab Dewi.')
        self.assertEqual(len(parts), 2)
        self.assertIn('350.000.000', parts[0])


class ChunkerEmbeddingTests(unittest.TestCase):
    def test_chunker_respects_size_and_pages(self):
        pages = [{'page': 1, 'text': 'Kalimat contoh tentang jalan desa. ' * 40}, {'page': 2, 'text': 'Halaman dua.'}]
        chunks = chunk(pages, 400, 60)
        self.assertGreater(len(chunks), 2)
        self.assertTrue(all(len(c['text']) <= 520 for c in chunks))
        self.assertEqual(chunks[-1]['page'], 2)
        self.assertEqual(chunk([]), [])

    def test_embedding_is_unit_norm_and_semantic(self):
        a = embedding.embed('anggaran pembangunan jalan')
        self.assertEqual(len(a), 256)
        self.assertAlmostEqual(sum(v * v for v in a), 1.0, places=2)
        similar = embedding.cosine(a, embedding.embed('biaya membangun jalan dusun'))
        unrelated = embedding.cosine(a, embedding.embed('resep nasi goreng pedas enak'))
        self.assertGreater(similar, unrelated)


class SharedFixtureTests(unittest.TestCase):
    """Fixture yang sama diverifikasi oleh PHP (tests/Unit/SharedFixturesTest.php)."""

    @classmethod
    def setUpClass(cls):
        cls.fx = json.loads(Path(os.path.join(ROOT, 'tests', 'fixtures', 'shared_cases.json')).read_text(encoding='utf-8'))

    def test_stems(self):
        for word, expected in self.fx['stems'].items():
            self.assertEqual(text.stem(word), expected, word)

    def test_keywords(self):
        for case in self.fx['keywords']:
            self.assertEqual(text.keywords(case['q']), case['keywords'], case['q'])

    def test_sentences(self):
        for case in self.fx['sentences']:
            self.assertEqual(text.sentences(case['text']), case['sentences'])

    def test_embeddings(self):
        for case in self.fx['embeddings']:
            got = embedding.embed(case['text'])
            for g, e in zip(got, case['vector']):
                self.assertAlmostEqual(g, e, places=4)

    def test_chunks(self):
        for case in self.fx['chunks']:
            self.assertEqual(chunk(case['pages'], case['size'], case['overlap']), case['chunks'])


class PhpParityTests(unittest.TestCase):
    """Menjaga port Python tetap sinkron dengan sumber PHP."""

    def test_stopwords_match_php(self):
        php = Path(os.path.join(ROOT, 'app', 'Support', 'Text.php')).read_text(encoding='utf-8')
        block = php[php.index('public const STOPWORDS'):php.index('];', php.index('public const STOPWORDS'))]
        php_words = re.findall(r"'([^']+)'", re.sub(r'//[^\n]*', '', block))
        self.assertEqual(sorted(php_words), sorted(text.STOPWORDS))

    def test_stemmer_prefix_lists_match_php(self):
        php = Path(os.path.join(ROOT, 'app', 'Support', 'Text.php')).read_text(encoding='utf-8')
        prefixes = re.search(r"foreach \(\[('meng'.*?)\] as \$prefix\)", php, re.S).group(1)
        self.assertEqual(re.findall(r"'(\w+)'", prefixes), list(text._PREFIXES))

    def test_seed_json_is_in_sync_with_the_php_seeder(self):
        exported = export_seed_corpus.export(out_path=os.devnull)
        self.assertEqual(exported, load_docs(), 'Jalankan: python3 python/tools/export_seed_corpus.py')


class RetrievalTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.docs = load_docs()
        cls.chunks = build_chunks(cls.docs)
        cls.by_title = {d['title']: d['id'] for d in cls.docs}

    def top_docs(self, query, role='public'):
        out = []
        for h in hybrid_retrieve(query, self.chunks, role):
            if h['chunk']['doc_id'] not in out:
                out.append(h['chunk']['doc_id'])
        return out

    def test_budget_question_hits_apbdes_2026_first_page_2(self):
        hits = hybrid_retrieve('Berapa anggaran pembangunan jalan?', self.chunks, 'public')
        self.assertEqual(hits[0]['chunk']['title'], 'APBDes 2026')
        self.assertEqual(hits[0]['chunk']['page'], 2)

    def test_out_of_scope_questions_return_nothing(self):
        for q in ('Siapa presiden Amerika Serikat?', 'Berapa harga emas hari ini?', 'Berapa anggaran pembangunan gedung olahraga?', 'Berapa anggaran pembangunan jalan tahun 2019?'):
            self.assertEqual(self.top_docs(q), [], q)

    def test_internal_documents_never_leak_to_lower_roles(self):
        kades_doc = self.by_title['Catatan Evaluasi Kinerja Perangkat Desa']
        staff_doc = self.by_title['Daftar Inventaris Aset Desa 2026']
        draft_doc = self.by_title['APBDes Perubahan 2026']
        q = 'catatan evaluasi kinerja perangkat desa semester I'
        self.assertNotIn(kades_doc, self.top_docs(q, 'public'))
        self.assertNotIn(kades_doc, self.top_docs(q, 'staff'))
        self.assertIn(kades_doc, self.top_docs(q, 'kades'))
        self.assertNotIn(staff_doc, self.top_docs('daftar inventaris aset desa', 'public'))
        self.assertIn(staff_doc, self.top_docs('daftar inventaris aset desa', 'staff'))
        for role in ('public', 'staff', 'kades'):
            self.assertNotIn(draft_doc, self.top_docs('rancangan perubahan APBDes pengerasan jalan usaha tani', role))

    def test_year_filter(self):
        ids = self.top_docs('Apa target RKPDes tahun 2026?')
        self.assertEqual(ids[0], self.by_title['RKPDes 2026'])


class MetricsAndEvaluationTests(unittest.TestCase):
    def test_metric_definitions(self):
        self.assertAlmostEqual(precision_at_k([1, 2, 3], {1, 3}, 3), 2 / 3)
        self.assertAlmostEqual(recall_at_k([1, 2, 3], {1, 3, 9, 10}, 3), 0.5)
        self.assertAlmostEqual(f1(0.5, 0.5), 0.5)
        self.assertEqual(f1(0, 0), 0.0)
        self.assertAlmostEqual(reciprocal_rank([5, 7, 1], {1}), 1 / 3)
        self.assertEqual(precision_at_k([1, 1, 2], {1}, 3), 0.5)  # duplikat dokumen dihitung sekali
        self.assertEqual(evaluate({'a': [1]}, {'a': {1}}, 3)['f1@3'], 2 * 1 * 1 / (1 + 1))

    def test_evaluation_meets_quality_gates(self):
        report = rag_eval.run(3)
        hybrid, baseline = report['methods']['bm25_hybrid'], report['methods']['tfidf_baseline']
        self.assertEqual(hybrid['access_leaks'], 0)
        self.assertGreaterEqual(hybrid['abstain_rate'], 0.9)
        self.assertGreaterEqual(hybrid['f1@3'], 0.7)
        self.assertGreaterEqual(hybrid['mrr'], 0.9)
        self.assertGreater(hybrid['abstain_rate'], baseline['abstain_rate'], 'gerbang relevansi harus lebih baik daripada baseline TF-IDF')


if __name__ == '__main__':
    unittest.main()
