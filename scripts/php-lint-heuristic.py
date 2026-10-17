#!/usr/bin/env python3
"""Pemeriksa heuristik sintaks PHP (tanpa PHP): titik koma / koma hilang antar-baris. Berbasis token Pygments."""
import sys, glob
from pygments.lexers import PhpLexer
from pygments.token import Token, String, Number, Name, Keyword, Operator, Punctuation, Comment, Text

CONTROL = {'if', 'elseif', 'foreach', 'for', 'while', 'switch', 'match', 'fn', 'function', 'catch', 'else', 'try', 'do', 'finally', 'declare'}
STMT_START_KW = {'return', 'throw', 'if', 'foreach', 'for', 'while', 'switch', 'echo', 'unset', 'break', 'continue', 'try', 'use', 'static', 'global', 'abstract', 'final', 'public', 'protected', 'private', 'const', 'class', 'interface', 'trait', 'enum', 'namespace', 'function', 'new', 'yield', 'print'}

def significant(src):
    """Hasilkan (kind, value, line) dengan string digabung menjadi satu token STR."""
    toks, line, in_dq = [], 1, False
    for ttype, val in PhpLexer(startinline=False).get_tokens(src):
        start_line = line
        line += val.count('\n')
        if ttype in String.Doc or ttype in Comment or ttype is Text.Whitespace or ttype is Text:
            if ttype in Comment.Preproc and val.strip().startswith('<?'):
                continue
            continue
        if ttype in String:
            if ttype in String.Double and val == '"':
                if not in_dq:
                    in_dq = True
                    toks.append(['STR', '"', start_line, line])
                else:
                    in_dq = False
                    toks[-1][3] = line
                continue
            if in_dq:
                toks[-1][3] = line
                continue
            if ttype in String.Heredoc or ttype in String.Other:
                toks.append(['STR', val, start_line, line]); continue
            toks.append(['STR', val, start_line, line]); continue
        if in_dq:   # isi string ber-interpolasi (Name.Variable di dalam "...")
            toks[-1][3] = line
            continue
        if ttype in Number:
            toks.append(['NUM', val, start_line, line])
        elif ttype in Name.Variable:
            toks.append(['VAR', val, start_line, line])
        elif ttype in Keyword:
            toks.append(['KW', val.strip(), start_line, line])
        elif ttype in Name:
            toks.append(['NAME', val.strip(), start_line, line])
        elif ttype in Operator or ttype in Punctuation:
            toks.append(['OP', val.strip(), start_line, line])
        elif val.strip():
            toks.append(['OTHER', val.strip(), start_line, line])
    return toks

def check(path):
    src = open(path, encoding='utf-8').read()
    toks = significant(src)
    problems = []
    stack = []            # tanda kurung yang sedang terbuka: '(' '[' '{'
    first_on_line = {}    # nomor baris -> token pertama pada baris itu
    for t in toks:
        first_on_line.setdefault(t[2], t)
    for i in range(len(toks) - 1):
        a, b = toks[i], toks[i + 1]
        if a[0] == 'OP' and a[1] in '([{':
            stack.append(a[1])
        elif a[0] == 'OP' and a[1] in ')]}':
            if stack: stack.pop()
        if b[2] <= a[3]:
            continue                      # masih satu baris
        # akhir ekspresi?
        ends_expr = a[0] in ('STR', 'NUM', 'VAR') or (a[0] == 'NAME') or (a[0] == 'OP' and a[1] in (')', ']', '()', '[]')) or (a[0] == 'KW' and a[1] in ('true', 'false', 'null', 'self', 'static', 'parent'))
        if not ends_expr:
            continue
        # Aturan C: ekspresi diakhiri langsung oleh '}' (titik koma hilang sebelum penutup blok).
        if b[0] == 'OP' and b[1] == '}' and stack and stack[-1] == '{':
            problems.append((a[3], 'TITIK KOMA hilang sebelum }?', f"{a[1]!s:.25} ⏎ }}"))
            continue
        # awal ekspresi/pernyataan baru?
        starts = b[0] in ('STR', 'NUM', 'VAR') or (b[0] == 'NAME') or (b[0] == 'KW' and b[1] in STMT_START_KW | {'true', 'false', 'null', 'fn', 'array'}) or (b[0] == 'OP' and b[1] in ('[', '!', '-', '&', '#[') and False)
        if not starts:
            continue
        # a adalah ')' milik kontrol/deklarasi tanpa kurung kurawal di baris yang sama? (mis. if (...)\n return;)
        if a[1] in (')', '()'):
            first = first_on_line.get(a[2])
            # cari awal pernyataan pada baris tempat ')' ditutup: kontrol -> abaikan
            j = i
            line_first = None
            for k in range(i, -1, -1):
                if toks[k][2] < a[2] - 0 and toks[k][3] < a[2]:
                    break
                line_first = toks[k]
            if first and first[0] == 'KW' and first[1] in CONTROL:
                continue
            if first and first[0] == 'OP' and first[1] == '}' :
                # "} else if (...)" / "} catch (...)" berada pada baris yang sama dengan penutup
                nxt = toks[toks.index(first) + 1] if first in toks else None
                if nxt and nxt[0] == 'KW' and nxt[1] in CONTROL:
                    continue
        if a[0] == 'KW' and a[1] in ('else', 'try', 'do', 'finally'):
            continue
        if a[1] == ']' and b[0] == 'KW' and b[1] in ('public', 'protected', 'private', 'final', 'abstract', 'function', 'class', 'static', 'readonly'):
            continue  # penutup atribut #[...]
        # sedang di dalam () / [] ?  -> koma hilang ; di luar -> titik koma hilang
        inside = [s for s in stack if s in '(['] != []
        kind = 'KOMA hilang?' if inside else 'TITIK KOMA hilang?'
        # NAME diikuti NAME umumnya deklarasi (mis. "public function", tipe, "extends X") -> longgar
        if b[0] == 'NAME' and a[0] == 'NAME' and not inside:
            continue
        problems.append((a[3], kind, f"{a[1]!s:.25} ⏎ {b[1]!s:.25}"))
    return problems

if __name__ == '__main__':
    total = 0
    for pattern in sys.argv[1:]:
        for f in sorted(glob.glob(pattern, recursive=True)):
            if f.endswith('.blade.php'):
                continue
            for line, kind, ctx in check(f):
                print(f"{f}:{line}: {kind} {ctx}")
                total += 1
    print("TOTAL temuan:", total)
