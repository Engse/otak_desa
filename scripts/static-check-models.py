#!/usr/bin/env python3
"""
Pemeriksaan silang skema <-> model <-> pemanggilan create() (tanpa PHP).

Untuk setiap Model::create/updateOrCreate/firstOrCreate([...]) dan
$relasi->create([...]) pada app/ dan database/seeders/, memastikan setiap kunci
atribut (a) ada sebagai kolom di migration, dan (b) tercantum di $fillable
(atau model memakai $guarded = []). Kunci di luar itu akan DIAM-DIAM terbuang
oleh Eloquent atau menyebabkan error SQL.
"""
import os
import re
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
os.chdir(ROOT)
errors = []


def read(p):
    with open(p, encoding='utf-8') as fh:
        return fh.read()


# ---- kolom per tabel dari migration
cols = {}
for name in sorted(os.listdir('database/migrations')):
    src = read('database/migrations/' + name)
    parts = re.split(r"Schema::(?:create|table)\('([a-z_]+)'", src)
    for i in range(1, len(parts), 2):
        table, block = parts[i], parts[i + 1]
        c = cols.setdefault(table, {'id', 'created_at', 'updated_at'} if False else set())
        for m in re.finditer(r"\$table->(\w+)\('([a-z_0-9]+)'", block):
            kind, col = m.group(1), m.group(2)
            if kind in ('morphs', 'nullableMorphs'):
                c |= {col + '_type', col + '_id'}
            elif kind in ('index', 'unique', 'primary', 'dropIndex', 'dropColumn', 'dropForeign', 'foreign', 'dropConstrainedForeignId'):
                continue
            else:
                c.add(col)
        if re.search(r"\$table->id\(\)", block):
            c.add('id')
        if re.search(r"\$table->timestamps\(\)", block):
            c |= {'created_at', 'updated_at'}
        if re.search(r"\$table->softDeletes\(\)", block):
            c.add('deleted_at')
        if re.search(r"\$table->(?:timestamp|dateTime)\('created_at'", block):
            c.add('created_at')
        if re.search(r"\$table->rememberToken\(\)", block):
            c.add('remember_token')

# ---- model -> tabel & fillable
def snake(n):
    return re.sub(r'(?<!^)(?=[A-Z])', '_', n).lower()


def table_for(model, src):
    m = re.search(r"\$table\s*=\s*'([a-z_]+)'", src)
    if m:
        return m.group(1)
    base = snake(model)
    for cand in (base, base + 's', base + 'es', re.sub(r'y$', 'ies', base), base.replace('progress', 'progress')):
        if cand in cols:
            return cand
    return None


models = {}
for fn in os.listdir('app/Models'):
    name = fn[:-4]
    src = read('app/Models/' + fn)
    fm = re.search(r"\$fillable\s*=\s*\[(.*?)\];", src, re.S)
    fillable = set(re.findall(r"'([a-z_0-9]+)'", fm.group(1))) if fm else set()
    guarded_all = bool(re.search(r"\$guarded\s*=\s*\[\s*\]", src))
    rel = dict(re.findall(r"function (\w+)\(\)(?:: \w+)?\s*\{\s*return \$this->(?:hasMany|hasOne|morphMany|morphOne)\((\w+)::class", src))
    models[name] = {'table': table_for(name, src), 'fillable': fillable, 'guarded_all': guarded_all, 'rel': rel,
                    'is_auth': 'Authenticatable' in src}

relations = {}
for name, info in models.items():
    for r, target in info['rel'].items():
        relations.setdefault(r, set()).add(target)


def first_array(text, start):
    """Ambil literal array pertama '[...]' setelah posisi start; kembalikan (isi, akhir)."""
    i = text.find('[', start)
    if i < 0:
        return None, start
    depth, j = 0, i
    while j < len(text):
        ch = text[j]
        if ch == '[':
            depth += 1
        elif ch == ']':
            depth -= 1
            if depth == 0:
                return text[i + 1:j], j
        elif ch in "'\"":
            q = ch
            j += 1
            while j < len(text) and text[j] != q:
                j += 2 if text[j] == '\\' else 1
        j += 1
    return None, start


def top_keys(body):
    keys, depth, j = [], 0, 0
    while j < len(body):
        ch = body[j]
        if ch in '[({':
            depth += 1
        elif ch in '])}':
            depth -= 1
        elif ch in "'\"":
            q = ch
            k = j + 1
            while k < len(body) and body[k] != q:
                k += 2 if body[k] == '\\' else 1
            token = body[j + 1:k]
            rest = body[k + 1:k + 6].lstrip()
            if depth == 0 and rest.startswith('=>') and re.fullmatch(r'[a-z_0-9]+', token):
                keys.append(token)
            j = k
        j += 1
    return keys


def check(path, model, body, kind):
    info = models.get(model)
    if not info or not info['table'] or info['guarded_all']:
        return
    table_cols = cols.get(info['table'], set())
    for key in top_keys(body):
        if key not in table_cols:
            errors.append(f'{path}: {model} {kind}: kolom "{key}" tidak ada di tabel {info["table"]}')
        elif key not in info['fillable'] and not info['is_auth'] and key not in ('id', 'created_at', 'updated_at'):
            errors.append(f'{path}: {model} {kind}: "{key}" tidak ada di $fillable (akan terbuang)')


targets = []
for base in ('app', 'database/seeders'):
    for dirpath, _, names in os.walk(base):
        for n in names:
            if n.endswith('.php'):
                targets.append(os.path.join(dirpath, n))

count = 0
for path in targets:
    src = read(path)
    for m in re.finditer(r"\b([A-Z]\w+)::(create|updateOrCreate|firstOrCreate)\(", src):
        model, method = m.group(1), m.group(2)
        if model not in models:
            continue
        body, end = first_array(src, m.end() - 1)
        if body is None:
            continue
        if method == 'create':
            check(path, model, body, 'create'); count += 1
        else:
            check(path, model, body, method + '[cari]'); count += 1
            tail = src[end + 1:end + 40].lstrip()
            if tail.startswith(',') and tail[1:].lstrip().startswith('['):
                body2, _ = first_array(src, end + 1)
                if body2 is not None:
                    check(path, model, body2, method + '[nilai]'); count += 1
    for m in re.finditer(r"->(\w+)\(\)->create\(", src):
        targets_for = relations.get(m.group(1), set())
        if len(targets_for) == 1:
            body, _ = first_array(src, m.end() - 1)
            if body is not None:
                check(path, next(iter(targets_for)), body, 'relasi ' + m.group(1) + '()->create'); count += 1

for e in errors:
    print('ERROR', e)
print(f'Pemanggilan create diperiksa: {count}; tabel terbaca: {len(cols)}; model: {len(models)}')
print(f'Hasil: {len(errors)} error')
sys.exit(1 if errors else 0)
