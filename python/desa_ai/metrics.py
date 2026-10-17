"""Metrik Information Retrieval (tingkat DOKUMEN): Precision@k, Recall@k, F1@k, MRR."""
from __future__ import annotations

from typing import Dict, Iterable, List, Sequence, Set


def dedupe(doc_ids: Sequence) -> List:
    seen, out = set(), []
    for d in doc_ids:
        if d not in seen:
            seen.add(d)
            out.append(d)
    return out


def precision_at_k(ranked: Sequence, relevant: Set, k: int) -> float:
    top = dedupe(ranked)[:k]
    return sum(1 for d in top if d in relevant) / len(top) if top else 0.0


def recall_at_k(ranked: Sequence, relevant: Set, k: int) -> float:
    if not relevant:
        return 0.0
    top = dedupe(ranked)[:k]
    return sum(1 for d in top if d in relevant) / len(relevant)


def f1(p: float, r: float) -> float:
    return 2 * p * r / (p + r) if (p + r) > 0 else 0.0


def reciprocal_rank(ranked: Sequence, relevant: Set) -> float:
    for i, d in enumerate(dedupe(ranked), 1):
        if d in relevant:
            return 1.0 / i
    return 0.0


def evaluate(results: Dict[str, Sequence], gold: Dict[str, Set], k: int = 3) -> Dict[str, float]:
    """results: {query_id: [doc_id,...]}, gold: {query_id: {relevant doc ids}} (hanya query yang dapat dijawab)."""
    ps, rs, fs, rr = [], [], [], []
    for qid, relevant in gold.items():
        ranked = results.get(qid, [])
        p, r = precision_at_k(ranked, relevant, k), recall_at_k(ranked, relevant, k)
        ps.append(p); rs.append(r); fs.append(f1(p, r)); rr.append(reciprocal_rank(ranked, relevant))
    n = max(1, len(gold))
    return {'precision@%d' % k: sum(ps) / n, 'recall@%d' % k: sum(rs) / n, 'f1@%d' % k: sum(fs) / n, 'mrr': sum(rr) / n, 'queries': len(gold)}
