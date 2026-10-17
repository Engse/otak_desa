"""Retrieval hibrida BM25 + vektor + gerbang relevansi (port dari RagService::retrieve)
dan baseline TF-IDF (scikit-learn) untuk pembanding."""
from __future__ import annotations

import math
import re
from collections import Counter
from typing import Dict, List, Optional

from . import embedding as emb
from .chunker import chunk as chunk_pages
from .text import keywords, tokens

CONFIG = {'top_k': 5, 'min_score': 0.12, 'lexical_weight': 0.65, 'vector_weight': 0.35, 'k1': 1.4, 'b': 0.75}


def visible(doc: Dict, role: str) -> bool:
    if doc.get('status', 'published') != 'published':
        return False
    access = doc.get('access_level', 'public')
    if role == 'kades':
        return True
    if role == 'staff':
        return access in ('public', 'staff')
    return access == 'public'


def metadata_text(doc: Dict) -> str:
    parts = [
        'Judul: %s.' % doc['title'],
        'Kategori: %s.' % doc['category'] if doc.get('category') else None,
        'Tahun: %s.' % doc['year'] if doc.get('year') else None,
        'Periode: %s.' % doc['period'] if doc.get('period') else None,
        'Deskripsi: %s' % doc['description'] if doc.get('description') else None,
        'Tag: %s.' % ', '.join(doc['tags']) if doc.get('tags') else None,
    ]
    return ' '.join(p for p in parts if p).strip()


def build_chunks(documents: List[Dict], size: int = 900, overlap: int = 120) -> List[Dict]:
    """Seperti DocumentIngestionService: chunk metadata + chunk isi per halaman."""
    out: List[Dict] = []
    for doc in documents:
        pages = [{'page': i + 1, 'text': t} for i, t in enumerate(doc.get('pages', []))]
        pieces = [{'page': None, 'text': metadata_text(doc)}] + chunk_pages(pages, size, overlap)
        for index, piece in enumerate(pieces):
            out.append({'doc_id': doc['id'], 'title': doc['title'], 'year': doc.get('year'), 'period': doc.get('period'),
                        'access_level': doc.get('access_level', 'public'), 'status': doc.get('status', 'published'),
                        'chunk_index': index, 'page': piece['page'], 'text': piece['text']})
    return out


def _year_of(chunk: Dict) -> str:
    return '%s %s' % (chunk.get('year') or '', chunk.get('period') or '')


def hybrid_retrieve(query: str, chunks: List[Dict], role: str = 'public', top_k: Optional[int] = None,
                    config: Optional[Dict] = None) -> List[Dict]:
    cfg = {**CONFIG, **(config or {})}
    top_k = top_k or cfg['top_k']
    terms = keywords(query)
    visible_chunks = [c for c in chunks if visible(c, role)]
    if not query.strip() or not terms or not visible_chunks:
        return []

    toks = [tokens(c['text']) for c in visible_chunks]
    df: Counter = Counter()
    for t in toks:
        df.update(set(t))
    n = len(visible_chunks)
    avg_len = max(1.0, sum(len(t) for t in toks) / n)
    idf = {term: math.log(1 + (n - df.get(term, 0) + 0.5) / (df.get(term, 0) + 0.5)) for term in terms}
    idf_total = max(0.0001, sum(idf.values()))
    years = [t for t in terms if re.fullmatch(r'(19|20)\d{2}', t)]
    qvec = emb.embed(query)

    scored = []
    max_bm25 = 0.0
    for chunk, t in zip(visible_chunks, toks):
        tf = Counter(t)
        length = max(1, len(t))
        bm25, matched = 0.0, 0.0
        for term in terms:
            if term not in tf:
                continue
            f = tf[term]
            bm25 += idf[term] * ((f * (cfg['k1'] + 1)) / (f + cfg['k1'] * (1 - cfg['b'] + cfg['b'] * length / avg_len)))
            matched += idf[term]
        haystack = chunk['text'] + ' ' + _year_of(chunk)
        year_ok = all(y in haystack for y in years)
        cos = max(0.0, emb.cosine(qvec, emb.embed(chunk['text'])))
        max_bm25 = max(max_bm25, bm25)
        scored.append({'chunk': chunk, 'bm25': bm25, 'coverage': matched / idf_total, 'vector': cos, 'year_ok': year_ok})

    hits = []
    for row in scored:
        norm = row['bm25'] / max_bm25 if max_bm25 > 0 else 0.0
        lexical = round(0.6 * norm + 0.4 * min(1.0, row['coverage']), 4)
        row['score'] = cfg['lexical_weight'] * lexical + cfg['vector_weight'] * row['vector']
        if row['year_ok'] and (row['coverage'] >= 0.5 or row['vector'] >= 0.55) and row['score'] >= cfg['min_score']:
            hits.append(row)
    hits.sort(key=lambda r: r['score'], reverse=True)

    per_doc: Counter = Counter()
    selected = []
    for row in hits:
        per_doc[row['chunk']['doc_id']] += 1
        if per_doc[row['chunk']['doc_id']] <= 2:
            selected.append(row)
        if len(selected) >= top_k:
            break
    return selected


class TfidfBaseline:
    """Pembanding: TF-IDF kata (sklearn) + cosine. Tanpa gerbang relevansi
    selain ambang kemiripan sederhana, jadi cenderung 'menjawab' pertanyaan di luar cakupan."""

    def __init__(self, chunks: List[Dict], threshold: float = 0.12):
        from sklearn.feature_extraction.text import TfidfVectorizer

        self.chunks = chunks
        self.threshold = threshold
        self.vectorizer = TfidfVectorizer(analyzer=lambda s: tokens(s), sublinear_tf=True)
        self.matrix = self.vectorizer.fit_transform([c['text'] for c in chunks])

    def retrieve(self, query: str, role: str = 'public', top_k: int = 5) -> List[Dict]:
        import numpy as np

        if not query.strip():
            return []
        sims = (self.matrix @ self.vectorizer.transform([query]).T).toarray().ravel()
        order = np.argsort(-sims)
        out, per_doc = [], Counter()
        for i in order:
            chunk = self.chunks[i]
            if sims[i] < self.threshold or not visible(chunk, role):
                continue
            per_doc[chunk['doc_id']] += 1
            if per_doc[chunk['doc_id']] <= 2:
                out.append({'chunk': chunk, 'score': float(sims[i])})
            if len(out) >= top_k:
                break
        return out
