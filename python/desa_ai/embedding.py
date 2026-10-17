"""Embedding hash n-gram lokal (port dari app/Services/EmbeddingService.php)."""
from __future__ import annotations

import math
import zlib
from typing import List

from .text import tokens

DIMENSIONS = 256


def _add(vector: List[float], feature: str, weight: float, dim: int) -> None:
    h = zlib.crc32(feature.encode('utf-8')) & 0x7FFFFFFF
    sign = 1.0 if ((h >> 16) & 1) == 1 else -1.0
    vector[h % dim] += sign * weight


def embed(text: str, dim: int = DIMENSIONS) -> List[float]:
    vector = [0.0] * dim
    for token in tokens(text):
        _add(vector, 'w:' + token, 1.0, dim)
        padded = '<' + token + '>'
        for i in range(len(padded) - 2):
            _add(vector, 'g:' + padded[i:i + 3], 0.5, dim)
    norm = math.sqrt(sum(v * v for v in vector))
    if norm > 0.0:
        vector = [round(v / norm, 5) for v in vector]
    return vector


def cosine(a: List[float], b: List[float]) -> float:
    n = min(len(a), len(b))
    dot = sum(a[i] * b[i] for i in range(n))
    na = sum(a[i] * a[i] for i in range(n))
    nb = sum(b[i] * b[i] for i in range(n))
    return dot / (math.sqrt(na) * math.sqrt(nb)) if na > 0 and nb > 0 else 0.0
