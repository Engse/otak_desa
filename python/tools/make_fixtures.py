#!/usr/bin/env python3
"""Membuat tests/fixtures/shared_cases.json dari implementasi Python.

Berkas ini dibaca oleh test PHP (tests/Unit/SharedFixturesTest.php) DAN test Python,
sehingga port Python & implementasi PHP dipaksa menghasilkan keluaran yang sama
(stemmer, kata kunci, kalimat, embedding, chunking, deret waktu)."""
import json
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
PY = os.path.abspath(os.path.join(HERE, '..'))
ROOT = os.path.abspath(os.path.join(PY, '..'))
sys.path.insert(0, PY)

from desa_ai import embedding, text  # noqa: E402
from desa_ai.chunker import chunk  # noqa: E402
from desa_ds import series  # noqa: E402

WORDS = ['pembangunan', 'membangun', 'bangunan', 'menetapkan', 'ditetapkan', 'penetapan', 'pemasangan', 'pasang', 'penyaluran', 'penerangan',
         'penduduk', 'pelayanan', 'anggaran', 'penanggung', 'bertanggung', 'jalan', 'berjalan', 'mengatur', 'pengaduan', 'musyawarah',
         'kegiatan', 'dikerjakan', 'perbaikan', 'rumahku', 'bukunya', 'makanlah', '2026', 'rt', 'desa', 'posyandu', 'sosialisasi']

QUESTIONS = ['Berapa anggaran pembangunan jalan?', 'Apa target RKPDes tahun 2026?', 'Dokumen apa yang membahas pembangunan jalan Dusun A?',
             'Siapa yang ditetapkan sebagai PPID desa?', 'Bagaimana langkah pelayanan surat keterangan domisili?']

SENTENCE_TEXTS = ['Anggaran jalan Rp 350.000.000. Penanggung jawab Dewi. Selesai!',
                  'Langkah pelayanan: pemohon mengajukan permohonan.\n\n- KTP\n- KK\n1. Verifikasi berkas']

EMBED_TEXTS = ['anggaran pembangunan jalan', 'Penanggung jawab kegiatan pelatihan UMKM digital']

CHUNK_CASES = [{'pages': [{'page': 1, 'text': 'Kalimat contoh tentang pembangunan jalan desa. ' * 18}, {'page': 2, 'text': 'Halaman dua singkat. Isinya anggaran Rp 1.000.000.'}],
                'size': 300, 'overlap': 50}]

SERIES = [[1, 2, 3, 4, 5, 6], [6, 4, 2], [5, 5, 5, 5, 5, 30], [2, 3, 4, 5, 6, 7, 8, 30], [1, 2, 2, 3, 3, 4, 6, 7], [8, 7, 6, 5, 4, 3, 2, 1], [3, 9, 4, 12, 5, 6, 4, 5, 20, 6]]


def build():
    return {
        'stems': {w: text.stem(w) for w in WORDS},
        'keywords': [{'q': q, 'keywords': text.keywords(q)} for q in QUESTIONS],
        'sentences': [{'text': t, 'sentences': text.sentences(t)} for t in SENTENCE_TEXTS],
        'embeddings': [{'text': t, 'vector': embedding.embed(t)} for t in EMBED_TEXTS],
        'chunks': [dict(case, chunks=chunk(case['pages'], case['size'], case['overlap'])) for case in CHUNK_CASES],
        'series': [{'values': v, 'forecast': series.forecast_linear(v, 3),
                    'anomalies': [{'index': a['index'], 'value': a['value'], 'z': a['z']} for a in series.zscore_anomalies(v)],
                    'detrend': [round(r, 6) for r in series.detrend(v)]} for v in SERIES],
    }


if __name__ == '__main__':
    out = os.path.join(ROOT, 'tests', 'fixtures', 'shared_cases.json')
    os.makedirs(os.path.dirname(out), exist_ok=True)
    with open(out, 'w', encoding='utf-8') as fh:
        json.dump(build(), fh, ensure_ascii=False, indent=1)
    print('Fixture ditulis:', out)
