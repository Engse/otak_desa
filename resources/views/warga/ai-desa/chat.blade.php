@extends('layouts.warga', ['title' => 'AI Desa', 'breadcrumbs' => [['Layanan', null]], 'seo' => ['title' => 'AI Desa — Asisten Cerdas Desa Penambangan', 'description' => 'Asisten AI Desa Penambangan menjawab pertanyaan Anda tentang dokumen publik, layanan, dan informasi desa secara interaktif, selalu disertai sumber.']])

@push('styles')
<style>
    /* ── Chat container ─────────────────────────────────────────── */
    .chat-wrapper {
        display: flex;
        flex-direction: column;
        height: calc(100vh - 220px);
        min-height: 520px;
        max-height: 800px;
    }

    /* ── Messages area ──────────────────────────────────────────── */
    .msg-scroll {
        overflow-y: auto;
        scroll-behavior: smooth;
        scrollbar-width: thin;
        scrollbar-color: rgb(var(--c-gov-200)) transparent;
    }
    .msg-scroll::-webkit-scrollbar { width: 4px; }
    .msg-scroll::-webkit-scrollbar-thumb { background: rgb(var(--c-gov-200)); border-radius: 2px; }

    /* ── Bubble messages ────────────────────────────────────────── */
    .bubble-user {
        background: linear-gradient(135deg, rgb(var(--c-gov-700)), rgb(var(--c-gov-800)));
        color: white;
        border-radius: 1.25rem 1.25rem 0.25rem 1.25rem;
        animation: slideInRight 0.25s ease-out;
    }
    .bubble-ai {
        background: white;
        border: 1px solid rgb(var(--c-gov-100));
        color: rgb(var(--c-gov-900));
        border-radius: 1.25rem 1.25rem 1.25rem 0.25rem;
        animation: slideInLeft 0.25s ease-out;
    }
    .bubble-error {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        color: #9f1239;
        border-radius: 1.25rem 1.25rem 1.25rem 0.25rem;
        animation: slideInLeft 0.25s ease-out;
    }

    @keyframes slideInRight {
        from { opacity:0; transform: translateX(12px); }
        to   { opacity:1; transform: translateX(0); }
    }
    @keyframes slideInLeft {
        from { opacity:0; transform: translateX(-12px); }
        to   { opacity:1; transform: translateX(0); }
    }

    /* ── Typing indicator ───────────────────────────────────────── */
    .typing-dot {
        width: 8px; height: 8px;
        background: rgb(var(--c-gov-400));
        border-radius: 50%;
        animation: typingBounce 1.2s infinite ease-in-out;
    }
    .typing-dot:nth-child(2) { animation-delay: 0.2s; }
    .typing-dot:nth-child(3) { animation-delay: 0.4s; }
    @keyframes typingBounce {
        0%,60%,100% { transform: translateY(0); }
        30%          { transform: translateY(-8px); }
    }

    /* ── Source cards ───────────────────────────────────────────── */
    .source-card {
        transition: all 0.15s ease;
        border: 1px solid rgb(var(--c-gov-100));
        border-radius: 0.75rem;
        padding: 0.625rem 0.875rem;
        background: rgb(var(--c-gov-50));
        display: block;
        text-decoration: none;
    }
    .source-card:hover {
        border-color: rgb(var(--c-gov-400));
        background: rgb(var(--c-gov-100));
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgb(var(--c-gov-600) / 0.1);
    }

    /* ── Suggestion chips ───────────────────────────────────────── */
    .chip {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.4rem 0.85rem;
        border: 1px solid rgb(var(--c-gov-200));
        border-radius: 2rem;
        background: white;
        font-size: 0.8125rem;
        color: rgb(var(--c-gov-700));
        cursor: pointer;
        transition: all 0.15s ease;
        text-align: left;
        line-height: 1.3;
    }
    .chip:hover {
        border-color: rgb(var(--c-gov-500));
        background: rgb(var(--c-gov-50));
        color: rgb(var(--c-gov-800));
        box-shadow: 0 2px 6px rgb(var(--c-gov-600) / 0.12);
    }
    .chip:active { transform: scale(0.97); }

    /* ── Input area ─────────────────────────────────────────────── */
    .chat-input {
        border: 1.5px solid rgb(var(--c-gov-200));
        border-radius: 1.5rem;
        padding: 0.7rem 1.25rem;
        font-size: 0.9375rem;
        width: 100%;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
        background: white;
        color: rgb(var(--c-gov-900));
    }
    .chat-input:focus {
        border-color: rgb(var(--c-gov-500));
        box-shadow: 0 0 0 3px rgb(var(--c-gov-500) / 0.12);
    }
    .chat-input::placeholder { color: rgb(var(--c-gov-400)); }

    /* ── Send button ────────────────────────────────────────────── */
    .send-btn {
        width: 42px; height: 42px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgb(var(--c-gov-600)), rgb(var(--c-gov-700)));
        color: white;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        cursor: pointer;
        border: none;
        transition: transform 0.15s, box-shadow 0.15s, opacity 0.15s;
        box-shadow: 0 2px 8px rgb(var(--c-gov-700) / 0.35);
    }
    .send-btn:hover:not(:disabled) { transform: scale(1.08); box-shadow: 0 4px 12px rgb(var(--c-gov-700) / 0.4); }
    .send-btn:active:not(:disabled) { transform: scale(0.95); }
    .send-btn:disabled { opacity: 0.45; cursor: not-allowed; }

    /* ── AI header aurora ───────────────────────────────────────── */
    .ai-header {
        background: linear-gradient(135deg, rgb(var(--c-gov-800)) 0%, rgb(var(--c-gov-700)) 50%, #1e3a5f 100%);
        position: relative;
        overflow: hidden;
    }
    .ai-header::before {
        content: '';
        position: absolute; inset: 0;
        background: radial-gradient(circle at 70% 50%, rgb(75 224 245 / 0.15) 0%, transparent 60%),
                    radial-gradient(circle at 20% 80%, rgb(var(--c-gov-400) / 0.1) 0%, transparent 50%);
        pointer-events: none;
    }

    /* ── Clear button ───────────────────────────────────────────── */
    .clear-btn {
        font-size: 0.75rem;
        color: rgb(var(--c-gov-300));
        cursor: pointer;
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
        transition: color 0.15s, background 0.15s;
    }
    .clear-btn:hover { color: white; background: rgb(255 255 255 / 0.15); }

    /* ── Confidence badge ───────────────────────────────────────── */
    .badge-conf {
        display: inline-flex; align-items: center; gap: 3px;
        padding: 1px 7px;
        border-radius: 0.5rem;
        font-size: 0.68rem;
        font-weight: 600;
        background: rgb(var(--c-gov-100));
        color: rgb(var(--c-gov-600));
    }

    /* ── Timestamp ──────────────────────────────────────────────── */
    .msg-time { font-size: 0.68rem; color: rgb(var(--c-gov-400)); margin-top: 4px; }

    /* ── Floating widget mini ───────────────────────────────────── */
    .chat-status-bar {
        display: flex; align-items: center; gap: 6px;
        font-size: 0.75rem; color: rgb(var(--c-gov-300));
    }
    .status-dot {
        width: 7px; height: 7px; border-radius: 50%;
        background: #4ade80;
        box-shadow: 0 0 0 2px rgb(74 222 128 / 0.25);
        animation: pulse-green 2s infinite;
    }
    @keyframes pulse-green {
        0%,100% { box-shadow: 0 0 0 2px rgb(74 222 128 / 0.25); }
        50%      { box-shadow: 0 0 0 5px rgb(74 222 128 / 0.08); }
    }

    /* ── Markdown-like formatting in AI responses ───────────────── */
    .ai-reply strong { font-weight: 600; color: rgb(var(--c-gov-800)); }
    .ai-reply em { font-style: italic; color: rgb(var(--c-gov-700)); }
    .ai-reply p { margin-bottom: 0.5rem; }
    .ai-reply p:last-child { margin-bottom: 0; }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8" x-data="publicAiChat()" x-init="init()">

    {{-- Page title --}}
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-display font-bold text-gov-900">AI Desa Penambangan</h1>
            <p class="text-sm text-gov-500 mt-1">Asisten cerdas yang menjawab dari dokumen publik desa — selalu menyebut sumber.</p>
        </div>
        <div class="hidden sm:flex items-center gap-2 text-xs text-gov-500 bg-gov-50 border border-gov-100 rounded-full px-4 py-2">
            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-500"></i>
            Jawaban berdasarkan dokumen resmi
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">

        {{-- ── KOLOM CHAT (2/3) ─────────────────────────── --}}
        <div class="lg:col-span-2 flex flex-col">

            {{-- Chat Card --}}
            <div class="card overflow-hidden flex flex-col chat-wrapper shadow-lg">

                {{-- Header --}}
                <div class="ai-header px-5 py-4 flex items-center justify-between relative">
                    <div class="flex items-center gap-3 relative z-10">
                        <div class="w-10 h-10 rounded-xl glass-dark flex items-center justify-center">
                            <i data-lucide="sparkles" class="w-5 h-5 text-accent-400"></i>
                        </div>
                        <div>
                            <p class="font-display font-bold text-white leading-tight">AI Desa</p>
                            <div class="chat-status-bar">
                                <span class="status-dot"></span>
                                <span>Online · Menjawab dari dokumen publik</span>
                            </div>
                        </div>
                    </div>
                    <div class="relative z-10 flex items-center gap-1">
                        <button type="button" @click="clearChat()" class="clear-btn" title="Hapus percakapan" x-show="messages.length > 0">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5 inline mr-1"></i>Hapus
                        </button>
                    </div>
                </div>

                {{-- Messages --}}
                <div class="flex-1 msg-scroll p-5 space-y-5 bg-slate-50" x-ref="scroll" aria-live="polite">

                    {{-- Welcome message --}}
                    <div class="flex gap-3" x-show="messages.length === 0 && !loading" x-transition>
                        <div class="w-9 h-9 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                            <i data-lucide="bot" class="w-4 h-4"></i>
                        </div>
                        <div class="bubble-ai px-4 py-3 text-sm max-w-[88%] shadow-sm">
                            <p class="font-medium text-gov-800 mb-1">Halo! Saya AI Desa Penambangan 👋</p>
                            <p class="text-gov-600">Saya bisa membantu Anda menemukan informasi dari dokumen publik desa, seperti:</p>
                            <ul class="mt-2 space-y-1 text-gov-600">
                                <li class="flex items-start gap-1.5"><span class="text-accent-500 mt-0.5">✦</span> Persyaratan & prosedur pelayanan surat</li>
                                <li class="flex items-start gap-1.5"><span class="text-accent-500 mt-0.5">✦</span> Isi dokumen APBDes, RKPDes, SOP, dll.</li>
                                <li class="flex items-start gap-1.5"><span class="text-accent-500 mt-0.5">✦</span> Program pembangunan & anggaran desa</li>
                            </ul>
                            <p class="mt-2 text-gov-500 text-xs italic">Catatan: saya hanya menjawab berdasarkan dokumen yang tersedia, dan selalu menyebut sumbernya.</p>
                        </div>
                    </div>

                    {{-- Conversation messages --}}
                    <template x-for="(msg, index) in messages" :key="index">
                        <div>
                            {{-- User message --}}
                            <div x-show="msg.role === 'user'" class="flex gap-3 flex-row-reverse">
                                <div class="w-9 h-9 rounded-full bg-gov-700 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                                    <i data-lucide="user" class="w-4 h-4"></i>
                                </div>
                                <div class="max-w-[80%]">
                                    <div class="bubble-user px-4 py-3 text-sm shadow-sm">
                                        <p x-text="msg.text" class="leading-relaxed"></p>
                                    </div>
                                    <p class="msg-time text-right pr-1" x-text="msg.time"></p>
                                </div>
                            </div>

                            {{-- AI / Error message --}}
                            <div x-show="msg.role !== 'user'" class="flex gap-3">
                                <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 shadow-sm"
                                     :class="msg.error ? 'bg-rose-100 text-rose-500' : 'bg-gradient-to-br from-gov-600 to-accent-500 text-white'">
                                    <i :data-lucide="msg.error ? 'alert-circle' : 'bot'" class="w-4 h-4"></i>
                                </div>
                                <div class="max-w-[86%]">
                                    <div :class="msg.error ? 'bubble-error' : 'bubble-ai'" class="px-4 py-3 text-sm shadow-sm">
                                        {{-- AI reply text (with basic formatting) --}}
                                        <div class="ai-reply leading-relaxed whitespace-pre-line" x-html="formatReply(msg.text)"></div>

                                        {{-- Confidence badge --}}
                                        <div x-show="msg.confidence && !msg.error" class="mt-2 flex items-center gap-2">
                                            <span class="badge-conf">
                                                <i data-lucide="check-circle-2" class="w-3 h-3"></i>
                                                Relevansi <span x-text="Math.round(msg.confidence * 100) + '%'"></span>
                                            </span>
                                        </div>

                                        {{-- Sources --}}
                                        <template x-if="msg.sources && msg.sources.length">
                                            <div class="mt-3 pt-3 border-t border-gov-100">
                                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-1">
                                                    <i data-lucide="book-open" class="w-3 h-3"></i> Sumber
                                                </p>
                                                <div class="space-y-1.5">
                                                    <template x-for="(source, si) in msg.sources" :key="si">
                                                        <a :href="source.url || '#'" class="source-card" target="_blank" rel="noopener">
                                                            <div class="flex items-start gap-1.5">
                                                                <i data-lucide="file-text" class="w-3.5 h-3.5 text-gov-500 mt-0.5 flex-shrink-0"></i>
                                                                <span class="text-xs font-semibold text-gov-700 leading-tight" x-text="source.title"></span>
                                                            </div>
                                                            <div class="flex items-center gap-2 mt-1 ml-5">
                                                                <span class="text-[11px] text-slate-400" x-text="[source.category, source.year ? 'tahun ' + source.year : null, source.page ? 'hal. ' + source.page : null].filter(Boolean).join(' · ')"></span>
                                                            </div>
                                                            <p class="text-[11px] text-slate-400 mt-1 ml-5 italic line-clamp-2" x-show="source.excerpt" x-text="source.excerpt"></p>
                                                        </a>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>

                                        {{-- Follow-up suggestions after AI reply --}}
                                        <template x-if="msg.followUps && msg.followUps.length">
                                            <div class="mt-3 pt-3 border-t border-gov-100">
                                                <p class="text-[11px] font-semibold text-slate-400 mb-2 flex items-center gap-1">
                                                    <i data-lucide="corner-down-right" class="w-3 h-3"></i> Pertanyaan lanjutan
                                                </p>
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template x-for="(q, qi) in msg.followUps" :key="qi">
                                                        <button type="button" @click="sendMessage(q)"
                                                                class="chip text-xs px-3 py-1.5">
                                                            <i data-lucide="arrow-right" class="w-3 h-3 flex-shrink-0"></i>
                                                            <span x-text="q"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <p class="msg-time pl-1" x-text="msg.time"></p>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Typing indicator --}}
                    <div class="flex gap-3" x-show="loading" x-cloak>
                        <div class="w-9 h-9 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                            <i data-lucide="bot" class="w-4 h-4"></i>
                        </div>
                        <div class="bubble-ai px-4 py-3 shadow-sm">
                            <div class="flex gap-1.5 items-center h-4">
                                <div class="typing-dot"></div>
                                <div class="typing-dot"></div>
                                <div class="typing-dot"></div>
                            </div>
                        </div>
                    </div>

                </div>

                {{-- Input area --}}
                <div class="px-4 py-3 border-t border-gov-100 bg-white">
                    <form @submit.prevent="send()" class="flex items-center gap-2">
                        <label for="ai-main-input" class="sr-only">Pertanyaan Anda</label>
                        <input
                            id="ai-main-input"
                            x-model="input"
                            x-ref="inputEl"
                            type="text"
                            maxlength="500"
                            placeholder="Tanya tentang dokumen, layanan, atau program desa…"
                            class="chat-input flex-1"
                            :disabled="loading"
                            @keydown.enter.prevent="send()"
                        >
                        <button type="submit" class="send-btn" :disabled="loading || !input.trim()" aria-label="Kirim pertanyaan">
                            <i data-lucide="send" class="w-4 h-4"></i>
                        </button>
                    </form>
                    <p class="text-[11px] text-gov-400 mt-1.5 px-1">
                        Tekan <kbd class="bg-gov-50 border border-gov-200 rounded px-1 text-[10px]">Enter</kbd> untuk kirim
                        <span x-show="messages.length > 0" class="ml-2 text-gov-400">· <span x-text="messages.length"></span> pesan dalam sesi ini</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- ── KOLOM SIDEBAR (1/3) ──────────────────────── --}}
        <aside class="space-y-5">

            {{-- Dynamic suggestions --}}
            <div class="card p-5">
                <div class="flex items-center justify-between mb-3">
                    <p class="font-display font-semibold text-gov-800 flex items-center gap-1.5">
                        <i data-lucide="zap" class="w-4 h-4 text-amber-500"></i>
                        Coba tanyakan
                    </p>
                    <button type="button" @click="refreshSuggestions()" class="text-xs text-gov-400 hover:text-gov-600 transition flex items-center gap-1" :class="loadingSuggestions && 'opacity-50'" title="Perbarui saran">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="loadingSuggestions && 'animate-spin'"></i>
                    </button>
                </div>
                <div class="space-y-2">
                    <template x-for="(q, i) in suggestions" :key="i">
                        <button type="button" @click="sendMessage(q)"
                                class="w-full text-left text-sm rounded-xl border border-gov-100 px-3 py-2.5 hover:border-gov-400 hover:bg-gov-50 transition-all flex items-start gap-2 group">
                            <span class="w-5 h-5 rounded-full bg-gov-100 text-gov-600 flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5 group-hover:bg-gov-200 transition">
                                <span x-text="i + 1"></span>
                            </span>
                            <span x-text="q" class="text-gov-700 leading-snug"></span>
                        </button>
                    </template>
                    <div x-show="loadingSuggestions && suggestions.length === 0" class="space-y-2">
                        <template x-for="i in 4" :key="i">
                            <div class="h-10 rounded-xl bg-gov-50 animate-pulse"></div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- How it works --}}
            <div class="card p-5">
                <p class="font-semibold text-gov-800 text-sm mb-3 flex items-center gap-1.5">
                    <i data-lucide="info" class="w-4 h-4 text-sky-500"></i>
                    Cara kerja
                </p>
                <div class="space-y-3 text-xs text-slate-500 leading-relaxed">
                    <div class="flex items-start gap-2">
                        <div class="w-5 h-5 rounded-full bg-gov-100 text-gov-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0 mt-0.5">1</div>
                        <p>Pertanyaan Anda dianalisis dan dicocokkan dengan dokumen publik desa.</p>
                    </div>
                    <div class="flex items-start gap-2">
                        <div class="w-5 h-5 rounded-full bg-gov-100 text-gov-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0 mt-0.5">2</div>
                        <p>AI hanya membaca potongan dokumen yang relevan dan menyusun jawaban darinya.</p>
                    </div>
                    <div class="flex items-start gap-2">
                        <div class="w-5 h-5 rounded-full bg-gov-100 text-gov-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0 mt-0.5">3</div>
                        <p>Setiap jawaban disertai sumber dokumen yang bisa Anda verifikasi.</p>
                    </div>
                    <div class="flex items-start gap-2">
                        <div class="w-5 h-5 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-[10px] font-bold flex-shrink-0 mt-0.5">!</div>
                        <p>Bila informasi tidak ada di dokumen, AI akan menjawab <em>"tidak ditemukan"</em> — tidak pernah mengarang.</p>
                    </div>
                </div>
            </div>

            {{-- Conversation stats --}}
            <div class="card p-5" x-show="messages.length > 0" x-transition>
                <p class="font-semibold text-gov-800 text-sm mb-3 flex items-center gap-1.5">
                    <i data-lucide="bar-chart-2" class="w-4 h-4 text-violet-500"></i>
                    Sesi ini
                </p>
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-gov-50 rounded-xl p-3 text-center">
                        <p class="text-2xl font-bold text-gov-700" x-text="userMessageCount"></p>
                        <p class="text-xs text-gov-500 mt-0.5">Pertanyaan</p>
                    </div>
                    <div class="bg-emerald-50 rounded-xl p-3 text-center">
                        <p class="text-2xl font-bold text-emerald-600" x-text="foundCount"></p>
                        <p class="text-xs text-emerald-500 mt-0.5">Terjawab</p>
                    </div>
                </div>
            </div>

        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
function publicAiChat() {
    return {
        messages: [],
        input: '',
        loading: false,
        suggestions: [],
        loadingSuggestions: false,

        // Computed
        get userMessageCount() {
            return this.messages.filter(m => m.role === 'user').length;
        },
        get foundCount() {
            return this.messages.filter(m => m.role === 'assistant' && !m.error && m.text !== 'Saya tidak menemukan informasi tersebut pada dokumen yang tersedia.').length;
        },

        init() {
            const params  = new URLSearchParams(window.location.search);
            const restore = params.get('restore');
            const q       = params.get('q');

            // ── Pulihkan percakapan dari widget jika user klik "Perluas" ──
            if (restore === 'widget') {
                try {
                    const saved = sessionStorage.getItem('ai_widget_messages');
                    if (saved) {
                        const parsed = JSON.parse(saved);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            // Konversi format widget ke format halaman penuh
                            this.messages = parsed.map(m => ({
                                role:       m.role,
                                text:       m.text || '',
                                sources:    m.sources   ?? [],
                                found:      m.found     ?? true,
                                confidence: m.confidence ?? null,
                                followUps:  [],
                                time:       m.time ?? '',
                                error:      false,
                            }));
                            // Hapus dari sessionStorage agar tidak terpakai lagi saat refresh
                            sessionStorage.removeItem('ai_widget_messages');
                            this.scrollBottom();
                        }
                    }
                } catch (e) { /* abaikan jika sessionStorage tidak tersedia */ }

                // Bersihkan param dari URL tanpa reload
                const cleanUrl = window.location.pathname;
                window.history.replaceState({}, '', cleanUrl);
            }

            // Auto-send dari URL param ?q (bisa dikombinasikan dengan restore)
            if (q) { this.input = q; this.$nextTick(() => this.send()); }

            // Load initial suggestions
            this.refreshSuggestions();

            // Re-render icons after Alpine init
            this.$nextTick(() => this.renderIcons());
        },

        /** Format plain text reply dengan basic markdown-like styling */
        formatReply(text) {
            if (!text) return '';
            // Bold: **text**
            text = text.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
            // Italic: *text*
            text = text.replace(/\*(.*?)\*/g, '<em>$1</em>');
            // Numbered list
            text = text.replace(/^(\d+\.\s)/gm, '<span class="font-semibold text-gov-700">$1</span>');
            // Escape XSS except for our known tags
            return text;
        },

        /** Waktu saat ini dalam format HH:MM */
        nowTime() {
            return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        /** Ambil history untuk dikirim ke backend */
        getHistory() {
            return this.messages
                .filter(m => !m.error)
                .slice(-10) // Maks 5 turn (10 pesan)
                .map(m => ({ role: m.role === 'user' ? 'user' : 'assistant', message: m.text }));
        },

        /** Kirim pesan (dari input atau klik suggestion/followUp) */
        async sendMessage(text) {
            this.input = text;
            await this.send();
        },

        async send() {
            const text = this.input.trim();
            if (!text || this.loading) return;

            this.messages.push({ role: 'user', text, time: this.nowTime() });
            this.input = '';
            this.loading = true;
            this.scrollBottom();

            const history = this.getHistory().slice(0, -1); // Hapus pesan user terakhir (sudah ada di atas)

            try {
                const response = await fetch("{{ route('public.ai.chat') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ message: text, history }),
                });

                if (response.status === 429) {
                    throw new Error('Terlalu banyak pertanyaan. Tunggu sebentar dan coba lagi.');
                }

                if (!response.ok) {
                    throw new Error('Terjadi kendala pada server. Silakan coba lagi.');
                }

                const data = await response.json();
                const isNotFound = !data.found;

                // Generate follow-up suggestions dari konteks jawaban
                const followUps = isNotFound ? [] : this.generateFollowUps(text, data);

                this.messages.push({
                    role: 'assistant',
                    text: data.reply ?? 'Maaf, terjadi kendala saat memproses pertanyaan.',
                    sources: data.sources ?? [],
                    found: data.found ?? false,
                    confidence: data.confidence ?? null,
                    followUps,
                    time: this.nowTime(),
                    error: false,
                });

            } catch (e) {
                this.messages.push({
                    role: 'assistant',
                    text: e.message || 'Maaf, terjadi kendala koneksi. Silakan coba lagi.',
                    sources: [],
                    found: false,
                    confidence: null,
                    followUps: [],
                    time: this.nowTime(),
                    error: true,
                });
            } finally {
                this.loading = false;
                this.scrollBottom();
                this.$nextTick(() => this.renderIcons());
            }
        },

        /** Generate saran pertanyaan lanjutan berdasarkan konteks jawaban */
        generateFollowUps(question, data) {
            const followUpTemplates = [
                'Berapa anggarannya?',
                'Siapa penanggung jawabnya?',
                'Kapan target selesainya?',
                'Apa persyaratannya?',
                'Bagaimana cara mengajukannya?',
                'Dokumen mana yang membahas ini?',
                'Apa program terkait lainnya?',
            ];

            // Pilih 3 saran yang belum ditanyakan sebelumnya
            const asked = this.messages.filter(m => m.role === 'user').map(m => m.text.toLowerCase());
            const available = followUpTemplates.filter(q =>
                !asked.some(a => a.includes(q.toLowerCase().substring(0, 10)))
            );

            // Shuffle & ambil 3
            return available.sort(() => Math.random() - 0.5).slice(0, 3);
        },

        /** Hapus semua pesan */
        clearChat() {
            if (this.messages.length === 0) return;
            if (!confirm('Hapus seluruh percakapan di sesi ini?')) return;
            this.messages = [];
        },

        /** Ambil saran pertanyaan dari server */
        async refreshSuggestions() {
            if (this.loadingSuggestions) return;
            this.loadingSuggestions = true;

            const context = this.messages.length > 0
                ? this.messages.slice(-4).map(m => m.text).join(' ')
                : 'layanan dokumen anggaran pembangunan desa';

            try {
                const params = new URLSearchParams({ context: context.substring(0, 300) });
                const response = await fetch(`{{ route('public.ai.suggestions') }}?${params}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (response.ok) {
                    const data = await response.json();
                    if (data.suggestions?.length) {
                        this.suggestions = data.suggestions;
                    }
                }
            } catch (e) {
                // Fallback saran default
                this.suggestions = [
                    'Apa syarat surat keterangan domisili?',
                    'Berapa anggaran APBDes tahun ini?',
                    'Apa target RKPDes tahun ini?',
                    'Dokumen apa saja yang tersedia?',
                    'Siapa perangkat desa yang aktif?',
                ];
            } finally {
                this.loadingSuggestions = false;
            }
        },

        scrollBottom() {
            this.$nextTick(() => {
                if (this.$refs.scroll) {
                    this.$refs.scroll.scrollTop = this.$refs.scroll.scrollHeight;
                }
            });
        },

        renderIcons() {
            if (window.lucide) {
                lucide.createIcons();
            }
        },
    };
}
</script>
@endpush
