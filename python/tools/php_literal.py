"""Pembaca literal array PHP sederhana (string, angka, true/false/null, array, =>).
Dipakai untuk mengambil data seeder sebagai sumber kebenaran tunggal tanpa PHP."""
from __future__ import annotations

import re
from typing import Any, List, Tuple

_TOKEN = re.compile(r"""\s*(?:(?P<str>'(?:\\.|[^'\\])*')|(?P<num>-?\d[\d_]*)|(?P<kw>true|false|null)|(?P<sym>=>|\[|\]|,))""", re.S)


def _unescape(s: str) -> str:
    return s[1:-1].replace("\\'", "'").replace('\\\\', '\\')


def tokenize(src: str) -> List[Tuple[str, str]]:
    pos, out = 0, []
    src = re.sub(r'//[^\n]*', '', src)
    while pos < len(src):
        if src[pos:].strip() == '':
            break
        m = _TOKEN.match(src, pos)
        if not m:
            raise ValueError('Token PHP tak dikenal di: %r' % src[pos:pos + 40])
        pos = m.end()
        kind = m.lastgroup
        out.append((kind, m.group(kind)))
    return out


def parse(src: str) -> Any:
    toks = tokenize(src)
    value, i = _value(toks, 0)
    return value


def _value(toks, i):
    kind, text = toks[i]
    if kind == 'str':
        return _unescape(text), i + 1
    if kind == 'num':
        return int(text.replace('_', '')), i + 1
    if kind == 'kw':
        return {'true': True, 'false': False, 'null': None}[text], i + 1
    if text == '[':
        return _array(toks, i + 1)
    raise ValueError('Nilai tak terduga: %r' % text)


def _array(toks, i):
    items, mapping, is_map = [], {}, False
    while toks[i][1] != ']':
        value, i = _value(toks, i)
        if toks[i][1] == '=>':
            key = value
            value, i = _value(toks, i + 1)
            mapping[key] = value
            is_map = True
        else:
            items.append(value)
        if toks[i][1] == ',':
            i += 1
    return (mapping if is_map else items), i + 1


def extract_array(php_source: str, anchor: str) -> Any:
    """Ambil literal array pertama setelah teks 'anchor' (mis. 'return [' atau '$categories = [')."""
    start = php_source.index(anchor) + len(anchor) - 1  # posisi '['
    depth, i, in_str = 0, start, False
    while i < len(php_source):
        ch = php_source[i]
        if in_str:
            if ch == '\\':
                i += 1
            elif ch == "'":
                in_str = False
        elif ch == "'":
            in_str = True
        elif ch == '[':
            depth += 1
        elif ch == ']':
            depth -= 1
            if depth == 0:
                return parse(php_source[start:i + 1])
        i += 1
    raise ValueError('Array tidak ditutup')
