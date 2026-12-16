<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi AI Desa
|--------------------------------------------------------------------------
| LLM_PROVIDER = mock | ollama | anthropic | openai
|
| - ollama   : LLM lokal via Ollama (gratis, tanpa API key).
| - anthropic / openai : LLM cloud (butuh LLM_API_KEY).
| - mock     : jawaban template tanpa LLM (untuk demo/fallback fitur non-chatbot).
|
| API key TIDAK PERNAH ditulis di kode - hanya dibaca dari .env.
*/

return [
    'provider' => env('LLM_PROVIDER', 'ollama'),
    'api_key' => env('LLM_API_KEY'),
    'model' => env('LLM_MODEL'),
    'base_url' => env('LLM_BASE_URL'),
    'timeout' => (int) env('LLM_TIMEOUT', 120),

    // Ollama-specific (qwen2.5:3b untuk RAM 8GB; gunakan qwen2.5:7b jika RAM >= 16GB)
    'ollama_host' => env('OLLAMA_HOST', 'http://127.0.0.1:11434'),
    'ollama_model' => env('OLLAMA_MODEL', 'qwen2.5:3b'),

    // Embedding: 'hash' = vektor n-gram lokal (tanpa model neural, tanpa jaringan).
    //            'ollama' = embedding neural via Ollama (nomic-embed-text).
    'embedding_driver' => env('EMBEDDING_DRIVER', 'hash'),
    'embedding_model' => env('EMBEDDING_MODEL', 'hash-ngram-256'),
    'embedding_dimensions' => (int) env('EMBEDDING_DIMENSIONS', 256),
    'ollama_embedding_model' => env('OLLAMA_EMBEDDING_MODEL', 'nomic-embed-text'),

    // Python opsional untuk ekstraksi PDF/OCR (lihat python/extract_text.py).
    'python_bin' => env('PYTHON_BIN', 'python3'),

    // Chatbot: conversation history
    'conversation_history_limit' => (int) env('AI_CONVERSATION_HISTORY_LIMIT', 10),

    // Chatbot: database query untuk data aktual
    'database_query_enabled' => (bool) env('AI_DATABASE_QUERY_ENABLED', true),

    // Guardrail domain: kunci asisten AI hanya pada konteks Desa Penambangan
    'domain_guardrail' => [
        'enabled' => (bool) env('AI_DOMAIN_GUARDRAIL_ENABLED', true),
        'refusal_message' => 'Maaf, saya adalah Asisten AI khusus untuk layanan informasi dan administrasi **Desa Penambangan**. '
            .'Saya tidak dapat membantu permintaan di luar konteks desa (seperti mengerjakan tugas, pemrograman, atau topik umum lainnya). '
            .'Silakan ajukan pertanyaan seputar profil desa, persyaratan surat, data kependudukan, atau dokumen publik Desa Penambangan.',
    ],

    'rag' => [
        'top_k' => 5,
        'min_score' => 0.12,
        'chunk_size' => 900,
        'chunk_overlap' => 120,
        'lexical_weight' => 0.65,
        'vector_weight' => 0.35,
    ],
];
