"""Chunking berbasis kalimat dengan overlap (port dari app/Services/TextChunker.php)."""
from __future__ import annotations

import re
from typing import Dict, List, Optional

from .text import sentences


def _split_long(sentence: str, size: int) -> List[str]:
    if len(sentence) <= size:
        return [sentence]
    return [sentence[i:i + size] for i in range(0, len(sentence), size)]


def _tail(buffer: str, overlap: int) -> str:
    if overlap <= 0 or len(buffer) <= overlap:
        return '' if overlap <= 0 else buffer
    tail = buffer[-overlap:]
    space = tail.find(' ')
    return tail[space + 1:].strip() if space != -1 else tail


def chunk(pages: List[Dict], size: int = 900, overlap: int = 120) -> List[Dict]:
    size = max(200, size)
    overlap = max(0, min(overlap, size // 2))
    chunks: List[Dict] = []

    for page in pages:
        page_number: Optional[int] = page.get('page')
        text = str(page.get('text', '')).replace('\r\n', '\n').replace('\r', '\n')
        text = re.sub(r'\n{3,}', '\n\n', text)
        buffer = ''
        for sentence in sentences(text):
            for piece in _split_long(sentence, size):
                if buffer and len(buffer) + len(piece) + 1 > size:
                    chunks.append({'page': page_number, 'text': buffer.strip()})
                    buffer = _tail(buffer, overlap)
                buffer = (buffer + ' ' + piece).strip()
        if buffer.strip():
            chunks.append({'page': page_number, 'text': buffer.strip()})
    return chunks
