#!/usr/bin/env python3
"""
Pemeriksaan statis tambahan (tanpa PHP) untuk dua kelas bug yang menjadi error 500 saat halaman dibuka:

 1. route('nama', ...) yang kekurangan parameter WAJIB pada URI-nya
    ("Missing required parameter") - termasuk array literal yang hanya berisi query string.
 2. $variabel yang dipakai sebuah view tetapi TIDAK dikirim controller yang me-render-nya
    ("Undefined variable").

Keterbatasan (heuristik): hanya memeriksa view yang di-render dengan array literal / compact() pada
view('nama', [...]); view dengan data dinamis dilewati. Ini TIDAK menggantikan menjalankan test.

Pemakaian (dari akar project):  python3 scripts/static-check-views.py
Keluar dengan kode 1 bila ada error.
"""
import glob
import os
import re
import sys

errors = []


def err(msg):
    errors.append(msg)


def read(p):
    with open(p, encoding='utf-8') as f:
        return f.read()


# ------------------------------------------------------------------ 1. tabel route: nama -> URI
def build_route_table(path):
    table = {}
    name_stack, prefix_stack, depth_stack, depth = [], [], [], 0
    lines = read(path).split('\n')
    for i, raw in enumerate(lines, 1):
        line = re.sub(r"//.*$", '', raw)
        if re.search(r"->group\(function", line):
            names = re.findall(r"->name\('([^']*)'\)", line)
            prefixes = re.findall(r"(?:Route::prefix|->prefix)\('([^']*)'\)", line)
            name_stack.append(''.join(names))
            prefix_stack.append('/'.join(p.strip('/') for p in prefixes))
            depth_stack.append(depth)
        for m in re.finditer(r"Route::(get|post|put|patch|delete|any)\(\s*'([^']*)'", line):
            uri = m.group(2)
            full = '/'.join(x for x in prefix_stack + [uri.strip('/')] if x)
            nm = re.search(r"->name\('([^']*)'\)", line)
            if not nm:
                for j in range(i, min(i + 14, len(lines))):
                    if re.search(r"Route::(get|post|put|patch|delete|redirect|any|prefix)", lines[j]):
                        break
                    nm = re.search(r"->name\('([^']*)'\)", lines[j])
                    if nm:
                        break
            if nm:
                table[''.join(name_stack) + nm.group(1)] = full
        depth += line.count('{') - line.count('}')
        while depth_stack and depth <= depth_stack[-1] and re.search(r"\}\);", line):
            depth_stack.pop(); name_stack.pop(); prefix_stack.pop()
    return table


routes = build_route_table('routes/web.php')


def balanced(text, start, open_ch, close_ch):
    """Isi di antara pasangan kurung yang dimulai pada text[start] == open_ch (mengabaikan isi string)."""
    depth, i, quote = 0, start, None
    while i < len(text):
        c = text[i]
        if quote:
            if c == '\\':
                i += 1
            elif c == quote:
                quote = None
        elif c in ('"', "'"):
            quote = c
        elif c == open_ch:
            depth += 1
        elif c == close_ch:
            depth -= 1
            if depth == 0:
                return text[start + 1:i]
        i += 1
    return None


def split_top(text):
    """Pecah pada koma tingkat-atas."""
    parts, depth, cur, quote = [], 0, '', None
    i = 0
    while i < len(text):
        c = text[i]
        if quote:
            cur += c
            if c == '\\':
                i += 1
                cur += text[i] if i < len(text) else ''
            elif c == quote:
                quote = None
        elif c in ('"', "'"):
            quote = c
            cur += c
        elif c in '([{':
            depth += 1
            cur += c
        elif c in ')]}':
            depth -= 1
            cur += c
        elif c == ',' and depth == 0:
            parts.append(cur)
            cur = ''
        else:
            cur += c
        i += 1
    if cur.strip():
        parts.append(cur)
    return parts


sources = glob.glob('app/**/*.php', recursive=True) + glob.glob('resources/views/**/*.blade.php', recursive=True) + glob.glob('routes/*.php')
route_calls = 0
for path in sources:
    src = read(path)
    for m in re.finditer(r"(?<![>\w:])route\(\s*'([a-z0-9_.\-]+)'", src):
        name = m.group(1)
        if name not in routes:
            continue  # nama tidak dikenal sudah dilaporkan static-check.py
        route_calls += 1
        required = [p for p in re.findall(r"\{(\w+)(\??)\}", routes[name]) if p[1] != '?']
        required = [p[0] for p in required]
        open_paren = src.index('(', m.start())
        inner = balanced(src, open_paren, '(', ')')
        if inner is None:
            continue
        args = split_top(inner)[1:]  # buang argumen pertama (nama route)
        line = src.count('\n', 0, m.start()) + 1
        if not required:
            continue
        if not args:
            err(f"{path}:{line}: route('{name}') butuh parameter {required} tetapi tidak diberi argumen")
            continue
        first = args[0].strip()
        if first.startswith('[') and first.endswith(']'):
            keys = set(re.findall(r"""['"](\w+)['"]\s*=>""", first))
            # array literal berisi kunci string: parameter wajib harus ada; tanpa kunci (daftar posisi) dianggap lengkap bila jumlahnya cukup
            if keys:
                missing = [p for p in required if p not in keys]
                # parameter yang tidak ada di kunci tetapi ada elemen posisional di array -> longgar
                positional = len([e for e in split_top(first[1:-1]) if '=>' not in e])
                if len(missing) > positional:
                    err(f"{path}:{line}: route('{name}') kekurangan parameter wajib {missing} (array hanya berisi {sorted(keys)})")
            elif len(split_top(first[1:-1])) < len(required):
                err(f"{path}:{line}: route('{name}') butuh {len(required)} parameter, array hanya {len(split_top(first[1:-1]))}")
        # argumen non-array (model / id) dianggap memenuhi satu parameter; route dengan >1 parameter wajib butuh array
        elif len(required) > 1 and len(args) < len(required):
            err(f"{path}:{line}: route('{name}') butuh {len(required)} parameter {required}, hanya diberi {len(args)} argumen")

# ------------------------------------------------------------------ 2. variabel view vs data controller
ALWAYS = {'errors', 'loop', 'slot', 'attributes', 'message', '__env', 'app', 'this', 'component', 'data', '_SERVER',
          'GLOBALS', '__data', 'obLevel', '__path', '__currentLoopData', 'key', 'value', 'index', 'old',
          # magic Alpine.js di atribut (@click="$el.form.submit()"), bukan variabel PHP
          'el', 'refs', 'dispatch', 'nextTick', 'watch', 'store', 'root', 'event'}


def view_path(name):
    return 'resources/views/' + name.replace('.', '/') + '.blade.php'


def defined_in_view(blade):
    names = set(re.findall(r"\$(\w+)\s*=(?![=>])", blade))
    names |= set(re.findall(r"\bas\s+\$(\w+)", blade))
    names |= set(re.findall(r"=>\s*\$(\w+)\s*\)", blade))
    # destructuring: "as [$a, $b]", "as $k => [$a, $b]", dan "[$a, $b] = ..."
    for grp in (re.findall(r"\bas\s+\[([^\]]*)\]", blade) + re.findall(r"=>\s*\[([^\]\n]*)\]\s*\)", blade)
                + re.findall(r"\[([^\]\n]*)\]\s*=(?![=>])", blade)):
        names |= set(re.findall(r"\$(\w+)", grp))
    for grp in re.findall(r"\b(?:fn|function)\s*\(([^)]*)\)", blade):
        names |= set(re.findall(r"\$(\w+)", grp))
    for grp in re.findall(r"\buse\s*\(([^)]*)\)", blade):
        names |= set(re.findall(r"\$(\w+)", grp))
    return names


def passed_keys(args_src):
    """Kunci yang dikirim ke view: array literal ['k' => ...] dan/atau compact('a','b'); None bila dinamis."""
    keys = set()
    s = args_src.strip()
    if s.startswith('['):
        body = balanced(s, 0, '[', ']')
        if body is None:
            return None
        for part in split_top(body):
            m = re.match(r"\s*['\"](\w+)['\"]\s*=>", part)
            if m:
                keys.add(m.group(1))
            elif part.strip():
                return None
        return keys
    m = re.fullmatch(r"compact\((.*)\)", s, re.S)
    if m:
        return set(re.findall(r"['\"](\w+)['\"]", m.group(1)))
    return None


views_checked = 0
for ctrl in glob.glob('app/**/*.php', recursive=True):
    src = read(ctrl)
    for m in re.finditer(r"\bview\(\s*'([a-z0-9_.\-]+)'\s*(?:,\s*)?", src):
        name = m.group(1)
        vp = view_path(name)
        if not os.path.exists(vp):
            continue
        open_paren = src.index('(', m.start())
        inner = balanced(src, open_paren, '(', ')')
        if inner is None:
            continue
        parts = split_top(inner)
        keys = set() if len(parts) == 1 else passed_keys(','.join(parts[1:]))
        if keys is None:
            continue  # data dinamis: dilewati
        blade = read(vp)
        # lewati bagian <script>/<style> (variabel JS / template literal) dan komentar blade
        stripped = re.sub(r"<script\b.*?</script>", '', blade, flags=re.S)
        stripped = re.sub(r"<style\b.*?</style>", '', stripped, flags=re.S)
        stripped = re.sub(r"\{\{--.*?--\}\}", '', stripped, flags=re.S)
        # ambil data tambahan dari @extends(..., [...]) tidak diperlukan; hanya cek variabel yang dipakai
        used = set(re.findall(r"(?<![\w$\\])\$(\w+)", stripped))
        # buang yang dipakai sebagai properti JS Alpine di atribut x-data="{ ... }" (tanpa $) -> sudah aman; buang ${...}
        used -= ALWAYS
        used -= defined_in_view(stripped)
        undefined = sorted(v for v in used if v not in keys)
        views_checked += 1
        if undefined:
            line = src.count('\n', 0, m.start()) + 1
            err(f"{ctrl}:{line}: view '{name}' memakai variabel yang tidak dikirim controller: {undefined}")

print(f"Pemanggilan route() diperiksa : {route_calls}")
print(f"View + data controller diperiksa: {views_checked}")
if errors:
    for e in errors:
        print('ERROR', e)
print(f"\nHasil: {len(errors)} error")
sys.exit(1 if errors else 0)
