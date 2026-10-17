"""Preprocessing teks Bahasa Indonesia (port dari app/Support/Text.php)."""
from __future__ import annotations

import math
import re
from typing import List

STOPWORDS = [
    'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'ini', 'itu', 'adalah',
    'atau', 'juga', 'akan', 'telah', 'sudah', 'belum', 'dalam', 'oleh', 'sebagai',
    'tersebut', 'para', 'serta', 'apa', 'apakah', 'siapa', 'kapan', 'dimana', 'mana',
    'mengapa', 'kenapa', 'bagaimana', 'berapa', 'saya', 'kita', 'kami', 'anda', 'tolong',
    'mohon', 'bisa', 'boleh', 'dong', 'ya', 'ada', 'adakah', 'tentang', 'mengenai',
    'bahwa', 'karena', 'agar', 'supaya', 'sebuah', 'suatu', 'desa', 'tahun', 'the', 'is',
    'a', 'of', 'dokumen', 'sebutkan', 'jelaskan', 'informasi', 'nya', 'lah', 'kah',
    'sedang', 'sangat', 'lebih', 'dapat', 'harus', 'ialah', 'yaitu', 'yakni',
    # kata pembingkai pertanyaan ("dokumen yang membahas ...") - bukan isi yang dicari
    'membahas', 'dibahas', 'bahas', 'memuat', 'berisi', 'terkait', 'berkaitan', 'menyangkut', 'tercantum', 'disebutkan', 'menyebutkan',
]
_STOP = set(STOPWORDS)
_WORD = re.compile(r'[^\W_]+', re.UNICODE)

_PARTICLES = ('lah', 'kah', 'pun')
_POSSESSIVES = ('nya', 'ku', 'mu')
_SUFFIXES = ('kan', 'an', 'i')
_PREFIXES = ('meng', 'peng', 'meny', 'peny', 'mem', 'pem', 'men', 'pen', 'ber', 'ter', 'me', 'pe', 'di', 'ke', 'se')


def stem(word: str) -> str:
    """Stemmer ringan - HARUS identik dengan Text::stem() di PHP."""
    if word.isdigit() or len(word) <= 4:
        return word
    for particle in _PARTICLES:
        if word.endswith(particle) and len(word) - 3 >= 4:
            word = word[:-3]
    for possessive in _POSSESSIVES:
        n = len(possessive)
        if word.endswith(possessive) and len(word) - n >= 4:
            word = word[:-n]
    for suffix in _SUFFIXES:
        n = len(suffix)
        if word.endswith(suffix) and len(word) - n >= 4:
            word = word[:-n]
            break
    for prefix in _PREFIXES:
        n = len(prefix)
        if word.startswith(prefix) and len(word) - n >= 4:
            rest = word[n:]
            # Kaidah peluluhan konsonan: menetap -> tetap, pemasangan -> pasang, penyaluran -> saluran.
            if rest[0] in 'aeiou':
                if prefix in ('men', 'pen'):
                    rest = 't' + rest
                elif prefix in ('meny', 'peny'):
                    rest = 's' + rest
                elif prefix in ('mem', 'pem'):
                    rest = 'p' + rest
            return rest
    return word


def tokens(text: str, do_stem: bool = True) -> List[str]:
    out = []
    for word in _WORD.findall(text.lower()):
        if len(word) < 2 or word in _STOP:
            continue
        out.append(stem(word) if do_stem else word)
    return out


def keywords(question: str) -> List[str]:
    seen, out = set(), []
    for token in tokens(question):
        if (len(token) >= 3 or token.isdigit()) and token not in seen:
            seen.add(token)
            out.append(token)
    return out


_SENTENCE_SPLIT = re.compile(r'(?<=[.!?])\s+|\n{2,}|\n(?=[-*\d])')


def sentences(text: str) -> List[str]:
    text = re.sub(r'[ \t]+', ' ', text).strip()
    if not text:
        return []
    parts = [p.strip() for p in _SENTENCE_SPLIT.split(text) if p and p.strip()]
    return [p for p in parts if len(p) >= 3]


def read_time(plain_text: str) -> int:
    words = len(plain_text.split())
    return max(1, math.ceil(words / 200))
