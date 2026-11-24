# AI Desa — Arsitektur LLM & RAG

```
Pengguna (Masyarakat / Perangkat / Kades)
   │
   ▼
PublicPortalController::aiAssist
   │
   ▼
ChatService (Orkestrator Cerdas)
   ├── Riwayat Percakapan (10 Pesan Terakhir)
   ├── ServiceAssistant (Katalog Persyaratan Surat)
   ├── DatabaseQueryService (Data Aktual: Penduduk, APBDes, Program, Profil)
   ├── RagService (Retrieval Hibrida Dokumen Sesuai Hak Akses)
   │     └── BM25 + Embedding (Hash n-gram / Ollama neural)
   │
   ▼
LlmApiProvider (Ollama / Anthropic / OpenAI)
   ├── System Prompt Fleksibel & Dinamis (Role-based)
   ├── Multi-turn Context & Guardrails Keamanan
   │
   ▼
Jawaban Cerdas + Sumber Dokumen + Indikator Tipe Sumber
(Bila LLM Gagal ─▶ Tampilkan Error Jelas, TIDAK Silent Fallback)
```

## Komponen Utama

| Komponen | Implementasi & Tanggung Jawab |
|---|---|
| **LLM Provider Lokal** | `LlmApiProvider`: Mendukung **Ollama** (`http://localhost:11434/v1`) tanpa API key. Rekomendasi model: `qwen2.5:3b` (RAM 8GB) atau `qwen2.5:7b` (RAM ≥ 16GB). Mendukung juga Anthropic dan OpenAI. |
| **Orkestrator Chat** | `ChatService`: Menggabungkan riwayat percakapan, data aktual database, katalog layanan surat, dan hasil retrieval RAG dokumen ke dalam panggilan LLM multi-turn. |
| **Query Database** | `DatabaseQueryService`: Pengambilan data aktual terstruktur secara read-only dan aman: kependudukan agregat, APBDes, progres program pembangunan, profil desa, dan status pengaduan. Dibatasi izin/role pengguna. |
| **Riwayat Percakapan** | Multi-turn chat memory: Mengambil hingga 10 pesan terakhir dari sesi `AiConversation` agar AI memahami percakapan lanjutan secara alami. |
| **RAG Dokumen** | `RagService`: Retrieval hibrida (BM25 + Cosine similarity) yang dibatasi secara ketat berdasarkan role pengguna dari sesi server (`public`, `staff`, `kades`). |
| **Embedding** | `EmbeddingService`: Default memakai *feature hashing* 256-dimensi (deterministik, offline). Mendukung opsi neural embedding via Ollama (`nomic-embed-text`, 768 dimensi). |
| **Error Handling** | Jika LLM gagal, sistem menampilkan pesan status yang jelas dan ramah kepada pengguna beserta petunjuk mengaktifkan Ollama (`ollama serve`), **bukan diam-diam beralih ke Mock AI**. |

---

## Pemisahan Kemampuan Berdasarkan Role Pengguna

Pembatasan hak akses diterapkan langsung pada backend, query database, dan dokumen RAG:

1. **Masyarakat Umum (`public`):**
   - Hanya dapat mengakses informasi publik: persyaratan surat, katalog layanan, profil desa, jadwal buka kantor, pengumuman, program pembangunan yang dipublikasikan, dan statistik penduduk agregat.
   - **Dilarang:** Data pribadi warga (NIK/KK perorangan), rincian anggaran belanja internal, dan dokumen berstatus internal (`staff` atau `kades`).
   - Dilindungi guardrails pada system prompt: Upaya memanipulasi prompt (jailbreak) untuk mengakses data internal ditolak di backend.

2. **Perangkat Desa (`staff`):**
   - Disesuaikan dengan *permission* jabatan (RBAC):
     - `resident.view`: Melihat rekap dan sebaran penduduk per wilayah/dusun.
     - `monitoring.manage` / `reports.view`: Mengakses analisis realisasi APBDes dan rincian pembiayaan.
     - `service.manage`: Melihat antrean dan statistik permohonan surat masuk.
     - `complaint.manage`: Melihat rincian pengaduan masyarakat yang membutuhkan tindak lanjut.
     - `document.view`: Membaca dokumen berstatus publik dan internal staff.

3. **Kepala Desa (`kades`):**
   - Akses eksekutif penuh ke seluruh dokumen (termasuk dokumen berkategori rahasia/kades), data keuangan, pengaduan, progres seluruh program pembangunan, dan analitik desa.

---

## Menjalankan Chatbot AI dengan Ollama (Lokal)

### 1. Instalasi Ollama
Unduh dan pasang Ollama dari [https://ollama.ai](https://ollama.ai).

### 2. Unduh Model LLM
Buka terminal dan unduh model yang sesuai dengan kapasitas RAM:
```bash
# Untuk PC/Laptop dengan RAM 8GB (Sangat direkomendasikan):
ollama run qwen2.5:3b

# Untuk PC/Laptop dengan RAM >= 16GB:
ollama run qwen2.5:7b
```

### 3. Konfigurasi `.env`
Buka berkas `.env` aplikasi Anda dan sesuaikan:
```env
LLM_PROVIDER=ollama
OLLAMA_HOST=http://localhost:11434
OLLAMA_MODEL=qwen2.5:3b
LLM_TIMEOUT=60

# Konfigurasi Fitur Chatbot
AI_CONVERSATION_HISTORY_LIMIT=10
AI_DATABASE_QUERY_ENABLED=true
```

### 4. Pastikan Ollama Berjalan
Pastikan Ollama aktif di latar belakang (ikon Ollama di system tray atau jalankan `ollama serve`).
Akses menu **AI Desa** di portal masyarakat atau menu internal staff untuk mulai berinteraksi dengan AI Assistant sungguhan!
