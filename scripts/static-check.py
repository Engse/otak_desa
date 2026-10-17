#!/usr/bin/env python3
"""
Pemeriksa statis proyek Laravel TANPA PHP (untuk lingkungan tanpa php/composer).

Memeriksa:
  1. Sintaks PHP dasar: token error (Pygments) + keseimbangan (), [], {}.
  2. Route -> controller: kelas & method ada; NAMA PARAMETER route cocok dengan
     parameter method (wajib agar implicit binding / named args PHP 8 berjalan).
  3. route('nama') di PHP & Blade merujuk nama route yang terdaftar.
  4. view()/@extends/@include/<x-komponen> merujuk berkas yang ada.
  5. Keseimbangan direktif Blade (@if/@endif, @foreach/@endforeach, dst.).
  6. use App\\... mengarah ke berkas yang ada.

Pemakaian:  python3 scripts/static-check.py   (dari root proyek)
Catatan: ini BUKAN pengganti `php -l` / `php artisan test`; jalankan juga keduanya
bila PHP tersedia.
"""
import os
import re
import sys

from pygments.lexers import PhpLexer
from pygments.token import Token

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
os.chdir(ROOT)
errors, warnings = [], []


def err(msg):
    errors.append(msg)


def warn(msg):
    warnings.append(msg)


def read(path):
    with open(path, encoding='utf-8') as fh:
        return fh.read()


def files(base, ext):
    for dirpath, dirs, names in os.walk(base):
        dirs[:] = [d for d in dirs if d not in ('vendor', 'node_modules', 'storage', 'bootstrap')]
        for name in names:
            if name.endswith(ext):
                yield os.path.join(dirpath, name)


# ---------------------------------------------------------------- 1. PHP lint
def lint_php(path):
    src = read(path)
    lexer = PhpLexer(startinline=not src.lstrip().startswith('<?php'))
    stack, line = [], 1
    pairs = {')': '(', ']': '[', '}': '{'}
    for tok, val in lexer.get_tokens(src):
        if tok in Token.Error:
            err(f'{path}:{line}: token tidak valid {val!r}')
        if tok in Token.Punctuation or tok in Token.Operator or tok in Token.Name.Other:
            for ch in val:
                if ch in '([{':
                    stack.append((ch, line))
                elif ch in ')]}':
                    if not stack or stack[-1][0] != pairs[ch]:
                        err(f'{path}:{line}: kurung penutup {ch!r} tidak seimbang')
                        stack = []
                        break
                    stack.pop()
        line += val.count('\n')
    for ch, ln in stack:
        err(f'{path}:{ln}: kurung {ch!r} tidak ditutup')


php_files = [p for base in ('app', 'routes', 'database', 'config', 'tests', 'bootstrap/app.php') if os.path.exists(base)
             for p in ([base] if base.endswith('.php') else files(base, '.php'))]
for p in php_files:
    lint_php(p)

# ---------------------------------------------------------------- 6. use statements
def class_path(fqcn):
    rel = fqcn.replace('\\', '/')
    if rel.startswith('App/'):
        return 'app/' + rel[4:] + '.php'
    if rel.startswith('Database/Seeders/'):
        return 'database/seeders/' + rel[len('Database/Seeders/'):] + '.php'
    if rel.startswith('Database/Factories/'):
        return 'database/factories/' + rel[len('Database/Factories/'):] + '.php'
    return None


for p in php_files:
    for m in re.finditer(r'^use (App\\[A-Za-z0-9_\\]+|Database\\[A-Za-z0-9_\\]+)(?: as \w+)?;', read(p), re.M):
        target = class_path(m.group(1))
        if target and not os.path.exists(target):
            err(f'{p}: use {m.group(1)} -> {target} tidak ada')

# ---------------------------------------------------------------- 2/3. routes
route_names = set()
route_defs = []   # (file, line, uri, class_fqcn, method, placeholders)


def parse_routes(path):
    src = read(path)
    imports = dict((m.group(2), m.group(1) + '\\' + m.group(2)) for m in
                   re.finditer(r'^use ((?:App\\)[A-Za-z0-9_\\]*?)\\?([A-Za-z0-9_]+)(?: as ([A-Za-z0-9_]+))?;', src, re.M))
    for m in re.finditer(r'^use (App\\[A-Za-z0-9_\\]+?)(?: as ([A-Za-z0-9_]+))?;', src, re.M):
        full, alias = m.group(1), m.group(2)
        imports[alias or full.split('\\')[-1]] = full

    name_stack, prefix_stack, depth_stack, depth = [], [], [], 0
    lines = src.split('\n')
    for i, raw in enumerate(lines, 1):
        line = re.sub(r"//.*$", '', raw)
        group = re.search(r"->group\(function", line)
        if group:
            names = re.findall(r"->name\('([^']*)'\)", line)
            prefixes = re.findall(r"(?:Route::prefix|->prefix)\('([^']*)'\)", line)
            name_stack.append(''.join(names))
            prefix_stack.append('/'.join(p.strip('/') for p in prefixes))
            depth_stack.append(depth)
        for m in re.finditer(r"Route::(get|post|put|patch|delete|redirect|any)\(\s*'([^']*)'(?:\s*,\s*(.*))?", line):
            verb, uri, rest = m.group(1), m.group(2), m.group(3) or ''
            full_uri = '/'.join(x for x in prefix_stack + [uri.strip('/')] if x)
            names_here = ''.join(name_stack)
            nm = re.search(r"->name\('([^']*)'\)", line)
            if not nm:
                # closure multi-baris: ->name() ada beberapa baris di bawah (sebelum Route:: berikutnya)
                for j in range(i, min(i + 14, len(lines))):
                    if re.search(r"Route::(get|post|put|patch|delete|redirect|any|prefix)", lines[j]):
                        break
                    nm = re.search(r"->name\('([^']*)'\)", lines[j])
                    if nm:
                        break
            if nm:
                route_names.add(names_here + nm.group(1))
            ctrl = re.search(r"\[\s*([A-Za-z0-9_\\]+)::class\s*,\s*'([A-Za-z0-9_]+)'\s*\]", rest)
            if ctrl:
                cls = imports.get(ctrl.group(1), ctrl.group(1))
                route_defs.append((path, i, full_uri, cls, ctrl.group(2)))
        depth += line.count('{') - line.count('}')
        while depth_stack and depth <= depth_stack[-1] and re.search(r"\}\);", line):
            depth_stack.pop(); name_stack.pop(); prefix_stack.pop()


for rp in ('routes/web.php', 'routes/api.php'):
    if os.path.exists(rp):
        parse_routes(rp)

for path, line, uri, cls, method in route_defs:
    target = class_path(cls)
    if not target or not os.path.exists(target):
        err(f'{path}:{line}: controller {cls} tidak ditemukan')
        continue
    code = read(target)
    sig = re.search(r'function\s+' + re.escape(method) + r'\s*\(([^)]*)\)', code)
    if not sig:
        err(f'{path}:{line}: method {cls}::{method}() tidak ada')
        continue
    params = re.findall(r'\$(\w+)', sig.group(1))
    for placeholder in re.findall(r'\{(\w+)(?::\w+)?\??\}', uri):
        if placeholder not in params:
            err(f'{path}:{line}: placeholder {{{placeholder}}} di "{uri}" tidak punya parameter ${placeholder} pada {cls.split(chr(92))[-1]}::{method}()')

# route() references
sources = list(files('app', '.php')) + list(files('resources/views', '.blade.php')) + list(files('routes', '.php'))
for p in sources:
    # (?<!->): "$this->route('family')" pada FormRequest mengambil PARAMETER route, bukan helper URL route().
    for m in re.finditer(r"(?<!->)\broute\(\s*'([a-z0-9_.\-]+)'", read(p)):
        name = m.group(1)
        if name not in route_names:
            err(f'{p}: route("{name}") tidak terdaftar')

# ---------------------------------------------------------------- 4. views & components
view_exists = lambda name: os.path.exists('resources/views/' + name.replace('.', '/') + '.blade.php')
for p in sources:
    src = read(p)
    for m in re.finditer(r"(?:view\(|@extends\(|@include\(|@includeIf\()\s*'([a-z0-9_.\-]+)'", src):
        if not view_exists(m.group(1)):
            err(f'{p}: view "{m.group(1)}" tidak ada')
    if p.endswith('.blade.php') or True:
        for m in re.finditer(r'<x-([a-z0-9_.\-]+)', src):
            comp = m.group(1)
            if comp in ('slot',) or comp.startswith('slot'):
                continue
            base = 'resources/views/components/' + comp.replace('.', '/')
            if not (os.path.exists(base + '.blade.php') or os.path.exists(base + '/index.blade.php')):
                err(f'{p}: komponen <x-{comp}> tidak ada')

# ---------------------------------------------------------------- 5. blade balance
PAIRS = [('if', 'endif'), ('foreach', 'endforeach'), ('forelse', 'endforelse'), ('for', 'endfor'), ('while', 'endwhile'),
         ('unless', 'endunless'), ('isset', 'endisset'), ('push', 'endpush'), ('once', 'endonce'), ('error', 'enderror'),
         ('php', 'endphp'), ('can', 'endcan'), ('auth', 'endauth'), ('guest', 'endguest'), ('empty', None)]
for p in files('resources/views', '.blade.php'):
    src = read(p)
    stripped = re.sub(r'\{\{--.*?--\}\}', '', src, flags=re.S)
    stripped = re.sub(r'@php\b.*?@endphp', '@php@endphp', stripped, flags=re.S)
    for open_d, close_d in PAIRS:
        if not close_d:
            continue
        opens = len(re.findall(r'(?<![\w@])@' + open_d + r'\b(?!\w)', stripped))
        # @php inline "@php(" bukan blok
        if open_d == 'php':
            opens = len(re.findall(r'@php\b(?!\s*\()', src))
        closes = len(re.findall(r'@' + close_d + r'\b', stripped if open_d != 'php' else src))
        if open_d == 'php':
            closes = len(re.findall(r'@endphp\b', src))
        if opens != closes:
            err(f'{p}: @{open_d} ({opens}) != @{close_d} ({closes})')
    sec_open = len(re.findall(r"@section\('[^']+'\)", stripped))
    sec_close = len(re.findall(r'@(?:endsection|stop|show)\b', stripped))
    if sec_open != sec_close:
        err(f'{p}: @section ({sec_open}) != @endsection ({sec_close})')
    if stripped.count('{{') != stripped.count('}}'):
        warn(f'{p}: jumlah {{{{ dan }}}} tidak sama ({stripped.count("{{")}/{stripped.count("}}")})')
    if stripped.count('{!!') != stripped.count('!!}'):
        err(f'{p}: {{!! dan !!}} tidak seimbang')

# ---------------------------------------------------------------- 7. kelas tanpa import
BUILTIN = set("""self static parent Throwable Exception InvalidArgumentException RuntimeException DateTime DateTimeInterface
ZipArchive Closure Countable ArrayAccess Stringable Iterator Generator JsonSerializable Error TypeError""".split())
GLOBAL_OK = set("""Route Schema DB Auth Cache Log Storage Hash Http Str Arr Carbon Validator Gate Mail Notification Session
Request Response Redirect URL View Artisan Blueprint""".split())


def declared_names(src):
    names = set()
    for m in re.finditer(r'^use ([A-Za-z0-9_\\]+)(?: as (\w+))?;', src, re.M):
        names.add(m.group(2) or m.group(1).split('\\')[-1])
    for m in re.finditer(r'^use ([A-Za-z0-9_\\]+)\\\{([^}]*)\}', src, re.M):
        for part in m.group(2).split(','):
            names.add(part.strip().split(' as ')[-1].strip())
    return names


for p in php_files:
    if p.startswith('config/') or p.startswith('routes/') or p.startswith('database/migrations'):
        continue
    src = read(p)
    ns = re.search(r'^namespace ([A-Za-z0-9_\\]+);', src, re.M)
    names = declared_names(src)
    same_dir = set(os.path.splitext(f)[0] for f in os.listdir(os.path.dirname(p))) if os.path.dirname(p) else set()
    body = re.sub(r"//.*$|/\*.*?\*/|#.*$", '', src, flags=re.M | re.S)
    body = re.sub(r"'(?:\\.|[^'\\])*'|\"(?:\\.|[^\"\\])*\"", "''", body)
    seen = set()
    for m in re.finditer(r'(?<![\\\w$>:])([A-Z][A-Za-z0-9_]+)(?=::|\s*\(|::class)', body):
        pass
    for m in re.finditer(r'(?<![\\\w$>])(?:new\s+|instanceof\s+)?([A-Z][A-Za-z0-9_]+)(::|\s*\()', body):
        cls, kind = m.group(1), m.group(2)
        before = body[max(0, m.start() - 12):m.start()]
        if kind == '(' and not re.search(r'new\s+$', before):
            continue
        if cls in seen or cls in BUILTIN or cls in names or cls in same_dir:
            continue
        if re.search(r'function\s+$|class\s+$|extends\s+$|implements\s+$', before):
            continue
        seen.add(cls)
        err(f'{p}: kelas "{cls}" dipakai tanpa use/namespace yang sesuai')

# ---------------------------------------------------------------- 8. method model statis tak dikenal
KNOWN = set("""where create find findOrFail first firstOrCreate updateOrCreate firstOrNew with query count max min sum avg pluck all latest
oldest orderBy orderByDesc whereIn whereNotIn whereHas whereDoesntHave whereNull whereNotNull select selectRaw exists doesntExist firstWhere
withCount withTrashed withoutTimestamps onlyTrashed insert upsert chunk chunkById cursor get paginate limit take distinct groupBy has orWhere
whereDate whereRaw orWhereHas destroy truncate factory whereKey whereBetween findMany value orderByRaw first unguarded saved creating
updating deleting booted boot observe addGlobalScope withoutGlobalScopes whereYear whereMonth whereNot lockForUpdate sole pluck
doesntHave orDoesntHave orWhereDoesntHave whereColumn whereExists withSum withAvg withMin withMax join leftJoin whereTime whereDay""".split())
model_methods = {}
for mp in files('app/Models', '.php'):
    msrc = read(mp)
    name = os.path.splitext(os.path.basename(mp))[0]
    defs = set(re.findall(r'function\s+(\w+)\s*\(', msrc))
    defs |= {m[0].lower() + m[1:] for m in re.findall(r'function\s+scope(\w+)\s*\(', msrc)}
    model_methods[name] = defs

for p in sources:
    src = read(p)
    for m in re.finditer(r'(?<![\\\w])(' + '|'.join(model_methods) + r')::(\w+)\(', src):
        model, method = m.group(1), m.group(2)
        if method in KNOWN or method in model_methods[model] or method == 'class':
            continue
        err(f'{p}: {model}::{method}() tidak ada di model maupun builder umum')

# ---------------------------------------------------------------- hasil
print(f'File PHP diperiksa : {len(php_files)}')
print(f'Route terdaftar    : {len(route_names)} bernama, {len(route_defs)} ke controller')
print(f'View Blade         : {len(list(files("resources/views", ".blade.php")))}')
for w in warnings:
    print('WARN ', w)
for e in errors:
    print('ERROR', e)
print(f'\nHasil: {len(errors)} error, {len(warnings)} peringatan')
sys.exit(1 if errors else 0)
