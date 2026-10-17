# python/ — alat Data Science & AI (opsional)

```bash
pip install -r python/requirements.txt
python3 python/rag_eval.py --strict                      # evaluasi RAG (Member 1)
python3 python/run_analytics.py all                      # analitik layanan & monitoring (Member 2 & 3)
python3 python/tools/export_seed_corpus.py               # sinkronkan data/seed_documents.json dari seeder PHP
python3 python/tools/make_fixtures.py                    # perbarui tests/fixtures/shared_cases.json (verifikasi lintas bahasa)
python3 python/extract_text.py berkas.pdf                # dipakai PHP untuk PDF/gambar/OCR
cd python && python3 -m unittest discover -s tests -t .  # 43 test
```
Data analitik adalah **sintetis**. Jika Anda mengubah `Text.php`, `TextChunker.php`, `EmbeddingService.php`, atau
`Series.php`, ubah port Python yang sesuai lalu jalankan ulang `make_fixtures.py` — test PHP dan Python akan memberi tahu bila tidak sinkron.
