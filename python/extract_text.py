#!/usr/bin/env python3
"""Ekstraksi teks dokumen untuk pipeline RAG Otak Desa (dipanggil oleh PHP: TextExtractor).

  python3 python/extract_text.py <berkas>      -> JSON ke stdout:
  {"status": "extracted|ocr", "pages": [{"page": 1, "text": "..."}]}

Dukungan: PDF (teks digital lewat pypdf/pdfplumber; PDF pindaian lewat OCR Tesseract),
DOCX (python-docx), TXT/MD/CSV, dan gambar JPG/PNG (OCR). Bila gagal: pesan di stderr
dan exit code 1 -> aplikasi otomatis memakai fallback "hanya metadata".
"""
import json
import os
import re
import sys

PAGE_MARKER = re.compile(r'^={2,}\s*Halaman\s+(\d+)\s*={2,}\s*$', re.I | re.M)


def _ocr_image(image):
    import pytesseract

    try:
        langs = pytesseract.get_languages(config='')
    except Exception:
        langs = ['eng']
    lang = 'ind+eng' if 'ind' in langs else 'eng'
    return pytesseract.image_to_string(image, lang=lang)


def from_text(path):
    raw = open(path, 'rb').read()
    try:
        text = raw.decode('utf-8')
    except UnicodeDecodeError:
        text = raw.decode('cp1252', errors='replace')
    matches = list(PAGE_MARKER.finditer(text))
    if not matches:
        return 'extracted', [{'page': None, 'text': text.strip()}]
    pages = []
    if text[:matches[0].start()].strip():
        pages.append({'page': None, 'text': text[:matches[0].start()].strip()})
    for i, m in enumerate(matches):
        end = matches[i + 1].start() if i + 1 < len(matches) else len(text)
        pages.append({'page': int(m.group(1)), 'text': text[m.end():end].strip()})
    return 'extracted', pages


def from_docx(path):
    import docx

    document = docx.Document(path)
    parts = [p.text for p in document.paragraphs if p.text.strip()]
    for table in document.tables:
        for row in table.rows:
            parts.append(' | '.join(cell.text.strip() for cell in row.cells))
    return 'extracted', [{'page': None, 'text': '\n\n'.join(parts)}]


def from_pdf(path):
    pages = []
    try:
        from pypdf import PdfReader

        reader = PdfReader(path)
        pages = [{'page': i + 1, 'text': (page.extract_text() or '').strip()} for i, page in enumerate(reader.pages)]
    except Exception:
        pages = []

    if not any(p['text'] for p in pages):
        try:
            import pdfplumber

            with pdfplumber.open(path) as pdf:
                pages = [{'page': i + 1, 'text': (page.extract_text() or '').strip()} for i, page in enumerate(pdf.pages)]
        except Exception:
            pages = []

    if any(p['text'] for p in pages):
        return 'extracted', pages

    # PDF pindaian: render tiap halaman lalu OCR
    import pdfplumber

    ocr_pages = []
    with pdfplumber.open(path) as pdf:
        for i, page in enumerate(pdf.pages[:60]):
            image = page.to_image(resolution=200).original
            ocr_pages.append({'page': i + 1, 'text': _ocr_image(image).strip()})
    return 'ocr', ocr_pages


def from_image(path):
    from PIL import Image

    return 'ocr', [{'page': 1, 'text': _ocr_image(Image.open(path)).strip()}]


def extract(path):
    ext = os.path.splitext(path)[1].lower().lstrip('.')
    if ext in ('txt', 'md', 'csv'):
        return from_text(path)
    if ext == 'docx':
        return from_docx(path)
    if ext == 'pdf':
        return from_pdf(path)
    if ext in ('png', 'jpg', 'jpeg'):
        return from_image(path)
    raise ValueError('Format tidak didukung: .' + ext)


def main(argv):
    if len(argv) != 2:
        sys.stderr.write('Pemakaian: extract_text.py <berkas>\n')
        return 2
    try:
        sys.stdout.reconfigure(encoding='utf-8')
        status, pages = extract(argv[1])
    except Exception as exc:  # noqa: BLE001
        sys.stderr.write('Gagal mengekstrak: %s\n' % exc)
        return 1
    print(json.dumps({'status': status, 'pages': pages}, ensure_ascii=False))
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
