import json
from pathlib import Path
import os
import subprocess
import sys
import tempfile
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
PY = os.path.abspath(os.path.join(HERE, '..'))
SCRIPT = os.path.join(PY, 'extract_text.py')


def run(path):
    proc = subprocess.run([sys.executable, SCRIPT, path], capture_output=True, text=True, encoding='utf-8')
    return proc


class ExtractTextTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)

    def path(self, name):
        return os.path.join(self.tmp.name, name)

    def test_txt_with_page_markers(self):
        p = self.path('a.txt')
        Path(p).write_text('=== Halaman 1 ===\nIsi satu\n\n=== Halaman 2 ===\nIsi dua', encoding='utf-8')
        out = json.loads(run(p).stdout)
        self.assertEqual(out['status'], 'extracted')
        self.assertEqual([(x['page'], x['text']) for x in out['pages']], [(1, 'Isi satu'), (2, 'Isi dua')])

    def test_docx(self):
        import docx

        p = self.path('a.docx')
        d = docx.Document()
        d.add_paragraph('Anggaran pembangunan jalan Dusun A')
        d.add_paragraph('Penanggung jawab Dewi Lestari')
        d.save(p)
        out = json.loads(run(p).stdout)
        self.assertIn('Anggaran pembangunan jalan', out['pages'][0]['text'])
        self.assertIn('Dewi Lestari', out['pages'][0]['text'])

    def test_digital_pdf_keeps_page_numbers(self):
        from reportlab.pdfgen import canvas

        p = self.path('a.pdf')
        c = canvas.Canvas(p)
        c.drawString(72, 750, 'Halaman pertama tentang anggaran')
        c.showPage()
        c.drawString(72, 750, 'Halaman kedua tentang drainase')
        c.save()
        out = json.loads(run(p).stdout)
        self.assertEqual(out['status'], 'extracted')
        self.assertEqual([x['page'] for x in out['pages']], [1, 2])
        self.assertIn('anggaran', out['pages'][0]['text'])
        self.assertIn('drainase', out['pages'][1]['text'])

    def test_image_ocr(self):
        from PIL import Image, ImageDraw, ImageFont

        p = self.path('a.png')
        image = Image.new('RGB', (1400, 260), 'white')
        ImageDraw.Draw(image).text((40, 70), 'ANGGARAN JALAN DESA', fill='black', font=ImageFont.load_default(size=90))
        image.save(p)
        proc = run(p)
        self.assertEqual(proc.returncode, 0, proc.stderr)
        out = json.loads(proc.stdout)
        self.assertEqual(out['status'], 'ocr')
        self.assertIn('ANGGARAN', out['pages'][0]['text'].upper())

    def test_scanned_pdf_falls_back_to_ocr(self):
        from PIL import Image, ImageDraw, ImageFont

        image = Image.new('RGB', (1240, 400), 'white')
        ImageDraw.Draw(image).text((40, 120), 'LAPORAN KEGIATAN', fill='black', font=ImageFont.load_default(size=90))
        p = self.path('scan.pdf')
        image.save(p, 'PDF', resolution=150)
        proc = run(p)
        self.assertEqual(proc.returncode, 0, proc.stderr)
        out = json.loads(proc.stdout)
        self.assertEqual(out['status'], 'ocr')
        self.assertIn('LAPORAN', out['pages'][0]['text'].upper())

    def test_unsupported_and_corrupt_files_fail_cleanly(self):
        exe = self.path('x.exe')
        Path(exe).write_bytes(b'MZ')
        self.assertEqual(run(exe).returncode, 1)
        bad = self.path('bad.pdf')
        Path(bad).write_bytes(b'bukan pdf')
        self.assertEqual(run(bad).returncode, 1)
        self.assertEqual(subprocess.run([sys.executable, SCRIPT], capture_output=True).returncode, 2)


if __name__ == '__main__':
    unittest.main()
