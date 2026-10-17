#!/usr/bin/env python3
"""Menghasilkan docs/RBAC.md dari database/seeders/PermissionSeeder.php (agar dokumen tidak menyimpang dari kode)."""
import re

src = open('database/seeders/PermissionSeeder.php', encoding='utf-8').read()
roles_src = open('database/seeders/StaffRoleSeeder.php', encoding='utf-8').read()

perms = re.findall(r"\['name' => '([^']*)', 'slug' => '([^']*)', 'module' => '([^']*)'\]", src)
slugs = [p[1] for p in perms]
role_names = dict((s, n) for n, s in re.findall(r"\['name' => '([^']*)', 'slug' => '([^']*)'\]", roles_src))

map_src = src[src.index('$map = ['):]
map_src = map_src[:map_src.index('];\n')]
matrix = {}
for slug, expr in re.findall(r"'([a-z\-]+)' => (.+?),?\n", map_src):
    expr = expr.strip().rstrip(',')
    if expr == '$all':
        matrix[slug] = set(slugs)
    elif expr.startswith('$except('):
        excl = set(re.findall(r"'([^']+)'", expr))
        matrix[slug] = set(slugs) - excl
    else:
        matrix[slug] = set(re.findall(r"'([^']+)'", expr))

modules = {}
for name, slug, module in perms:
    modules.setdefault(module, []).append((slug, name))

out = ['# Matriks Peran & Izin (RBAC)', '',
       '> Dihasilkan otomatis dari `database/seeders/PermissionSeeder.php` oleh `scripts/gen-rbac-doc.py`.',
       '> Jangan disunting manual; ubah seeder lalu jalankan ulang skrip. Kepala Desa memegang seluruh izin (juga secara kode di `User::hasPermission`).', '',
       f'**{len(perms)} izin × {len(matrix)} jabatan.** Izin ditegakkan di backend oleh middleware `permission:` pada route; menyembunyikan menu saja tidak cukup.', '',
       '## Pemetaan nama izin di master prompt → slug yang dipakai', '',
       '| Master prompt | Slug di aplikasi |', '|---|---|',
       '| `residents.view` / `residents.update` | `resident.view` / `resident.edit` |',
       '| `residents.create` / `residents.export` | `resident.create` / `resident.export` |',
       '| (tambahan) impor, arsipkan, NIK utuh | `resident.import`, `resident.delete`, `resident.sensitive` |',
       '| `documents.view` / `upload` / `delete` | `document.view` / `document.upload` / `document.delete` |',
       '| `letters.view/verify/approve/publish` (layanan surat) | `service.manage` |',
       '| `letters.*` (surat masuk/keluar, sekretariat) | `mail.view`, `mail.manage`, `mail.approve` |',
       '| `complaints.view/assign/resolve` | `complaint.manage` |',
       '| `programs.*` / `budgets.*` | `monitoring.manage` (+ `reports.view` untuk baca) |',
       '| `news.create/edit/publish` | sama (`news.create`, `news.edit`, `news.publish`, + `news.review`, `news.delete`) |',
       '| `users.manage` / `roles.manage` | sama (`roles.manage` = lihat role & izin) |',
       '| `audit.view` / `ai.use` / `dashboard.view` | sama |',
       '| `reports.export` | `reports.view` |', '',
       'Slug lama dipertahankan agar route dan tes existing tidak rusak.', '']

for module, items in modules.items():
    out += [f'## Modul: {module}', '']
    header = '| Jabatan | ' + ' | '.join(f'`{s}`' for s, _ in items) + ' |'
    out += [header, '|---|' + '---|' * len(items)]
    for role, granted in matrix.items():
        cells = ['✅' if s in granted or role == 'kepala-desa' else '·' for s, _ in items]
        out.append(f'| {role_names.get(role, role)} | ' + ' | '.join(cells) + ' |')
    out += ['', 'Keterangan izin: ' + '; '.join(f'`{s}` = {n}' for s, n in items), '']

open('docs/RBAC.md', 'w', encoding='utf-8').write('\n'.join(out) + '\n')
print('docs/RBAC.md dibuat:', len(perms), 'izin,', len(matrix), 'jabatan')
