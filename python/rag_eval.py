#!/usr/bin/env python3
"""Evaluasi RAG Desa Knowledge AI (Member 1).

Mengukur kualitas retrieval pada korpus seeder + pertanyaan emas:
  * Precision@k, Recall@k, F1@k, MRR (tingkat dokumen) untuk pertanyaan yang DAPAT dijawab
  * Abstain rate : pertanyaan di luar cakupan harus menghasilkan HASIL KOSONG (anti-halusinasi)
  * Kebocoran    : dokumen yang tidak boleh diakses role penanya TIDAK BOLEH muncul

Membandingkan: bm25_hybrid (port RagService PHP) vs tfidf (baseline sklearn).

Pemakaian:  python3 python/rag_eval.py [--k 3] [--json laporan.json] [--strict]
"""
import argparse
import json
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)

from desa_ai.metrics import evaluate  # noqa: E402
from desa_ai.retrieval import TfidfBaseline, build_chunks, hybrid_retrieve, visible  # noqa: E402


def load(path):
    with open(path, encoding='utf-8') as fh:
        return json.load(fh)


def run(k=3, docs_path=None, gold_path=None):
    docs = load(docs_path or os.path.join(HERE, 'data', 'seed_documents.json'))
    gold = load(gold_path or os.path.join(HERE, 'data', 'gold_queries.json'))
    title_to_id = {d['title']: d['id'] for d in docs}
    chunks = build_chunks(docs)
    baseline = TfidfBaseline(chunks)

    methods = {
        'bm25_hybrid': lambda q, role: hybrid_retrieve(q, chunks, role, top_k=5),
        'tfidf_baseline': lambda q, role: baseline.retrieve(q, role, top_k=5),
    }

    report = {'k': k, 'documents': len(docs), 'chunks': len(chunks), 'methods': {}}
    for name, retrieve in methods.items():
        answerable, empties, leaks = {}, [], []
        results = {}
        for item in gold:
            hits = retrieve(item['q'], item['role'])
            doc_ids = [h['chunk']['doc_id'] for h in hits]
            if item.get('leak_only'):
                for title in item.get('leak_check', []):
                    if title_to_id[title] in doc_ids:
                        leaks.append((item['id'], title))
            elif item.get('expect_empty'):
                empties.append((item['id'], len(hits) == 0))
                for title in item.get('leak_check', []):
                    if title_to_id[title] in doc_ids:
                        leaks.append((item['id'], title))
            else:
                answerable[item['id']] = {title_to_id[t] for t in item['relevant']}
                results[item['id']] = doc_ids
                # kebocoran juga dihitung untuk query yang dapat dijawab
                for h in hits:
                    if not visible(h['chunk'], item['role']):
                        leaks.append((item['id'], h['chunk']['title']))

        metrics = evaluate(results, answerable, k)
        metrics['abstain_rate'] = sum(1 for _, ok in empties if ok) / max(1, len(empties))
        metrics['out_of_scope_queries'] = len(empties)
        metrics['access_leaks'] = len(leaks)
        metrics['failed_abstain'] = [qid for qid, ok in empties if not ok]
        report['methods'][name] = metrics
    return report


def render(report):
    k = report['k']
    cols = ['precision@%d' % k, 'recall@%d' % k, 'f1@%d' % k, 'mrr', 'abstain_rate', 'access_leaks']
    lines = ['Korpus: %d dokumen, %d chunk' % (report['documents'], report['chunks']), '',
             '| Metode | ' + ' | '.join(cols) + ' |', '|---|' + '---|' * len(cols)]
    for name, m in report['methods'].items():
        lines.append('| %s | ' % name + ' | '.join(('%.3f' % m[c]) if isinstance(m[c], float) else str(m[c]) for c in cols) + ' |')
    for name, m in report['methods'].items():
        if m['failed_abstain']:
            lines.append('\n%s gagal abstain pada: %s' % (name, ', '.join(m['failed_abstain'])))
    return '\n'.join(lines)


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('--k', type=int, default=3)
    parser.add_argument('--json', help='simpan laporan JSON ke berkas ini')
    parser.add_argument('--strict', action='store_true', help='exit 1 bila ambang kualitas tidak terpenuhi')
    args = parser.parse_args()

    report = run(args.k)
    print(render(report))
    if args.json:
        os.makedirs(os.path.dirname(os.path.abspath(args.json)), exist_ok=True)
        with open(args.json, 'w', encoding='utf-8') as fh:
            json.dump(report, fh, ensure_ascii=False, indent=2)

    hybrid = report['methods']['bm25_hybrid']
    ok = hybrid['access_leaks'] == 0 and hybrid['abstain_rate'] >= 0.8 and hybrid['f1@%d' % args.k] >= 0.5
    if args.strict and not ok:
        print('\nAMBANG TIDAK TERPENUHI (kebocoran=0, abstain>=0.8, F1>=0.5)')
        sys.exit(1)


if __name__ == '__main__':
    main()
