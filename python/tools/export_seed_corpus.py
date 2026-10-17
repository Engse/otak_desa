#!/usr/bin/env python3
"""Mengekspor dokumen demo dari database/seeders/DocumentDemoSeeder.php ke
python/data/seed_documents.json - sehingga evaluasi RAG memakai korpus yang SAMA
dengan aplikasi (satu sumber kebenaran, tanpa menjalankan PHP)."""
import json
from pathlib import Path
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)
from php_literal import extract_array  # noqa: E402

ROOT = os.path.abspath(os.path.join(HERE, '..', '..'))


def export(out_path=None):
    docs_src = Path(os.path.join(ROOT, 'database/seeders/DocumentDemoSeeder.php')).read_text(encoding='utf-8')
    cat_src = Path(os.path.join(ROOT, 'database/seeders/DocumentCategorySeeder.php')).read_text(encoding='utf-8')

    docs = extract_array(docs_src[docs_src.index('private function documents()'):], 'return [')
    categories = {c['slug']: c['name'] for c in extract_array(cat_src, '$categories = [')}

    out = []
    for i, d in enumerate(docs, 1):
        out.append({
            'id': i, 'title': d['title'], 'category': categories[d['cat']], 'year': d['year'],
            'period': d.get('period') or 'Tahun %s' % d['year'], 'tags': d.get('tags', []), 'description': d['desc'],
            'pages': d['pages'], 'access_level': d.get('access', 'public'), 'status': d.get('status', 'published'),
        })
    out_path = out_path or os.path.join(ROOT, 'python', 'data', 'seed_documents.json')
    with open(out_path, 'w', encoding='utf-8') as fh:
        json.dump(out, fh, ensure_ascii=False, indent=2)
    return out


if __name__ == '__main__':
    result = export()
    print('%d dokumen diekspor' % len(result))
