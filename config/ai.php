<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi AI Desa
|--------------------------------------------------------------------------
| LLM_PROVIDER = mock | anthropic | openai
|
| Bila LLM_PROVIDER=mock ATAU LLM_API_KEY kosong, aplikasi otomatis memakai
| MockAiProvider (jawaban berbasis template + kutipan dokumen nyata, tanpa
| jaringan). Dengan begitu seluruh fitur AI tetap bisa didemokan tanpa API key.
| API key TIDAK PERNAH ditulis di kode - hanya dibaca dari .env.
*/

return [
    'provider' => env('LLM_PROVIDER', 'mock'),
    'api_key' => env('LLM_API_KEY'),
    'model' => env('LLM_MODEL'),
    'base_url' => env('LLM_BASE_URL'),
    'timeout' => (int) env('LLM_TIMEOUT', 20),

    // Embedding: 'hash' = vektor n-gram lokal (tanpa model neural, tanpa jaringan).
    'embedding_driver' => env('EMBEDDING_DRIVER', 'hash'),
    'embedding_model' => env('EMBEDDING_MODEL', 'hash-ngram-256'),
    'embedding_dimensions' => 256,

    // Python opsional untuk ekstraksi PDF/OCR (lihat python/extract_text.py).
    'python_bin' => env('PYTHON_BIN', 'python3'),

    'rag' => [
        'top_k' => 5,
        'min_score' => 0.12,
        'chunk_size' => 900,
        'chunk_overlap' => 120,
        'lexical_weight' => 0.65,
        'vector_weight' => 0.35,
    ],
];
