{{--
    Floating AI Chat Widget — muncul di semua halaman portal warga (kecuali halaman AI Desa itu sendiri).
    Fitur:
    - Mini chat bubble yang bisa dibuka/tutup
    - Kirim pertanyaan langsung dari widget tanpa pindah halaman
    - Tombol "Buka chat penuh" untuk ke halaman /ai-desa
    - Animasi smooth open/close
    - Menyimpan state di sessionStorage agar tidak hilang saat scroll
--}}
<div
    x-data="floatingAiWidget()"
    x-init="init()"
    class="fixed bottom-6 right-6 z-50 flex flex-col items-end gap-3"
    role="region"
    aria-label="Widget AI Desa"
>
    {{-- ── Chat Popover ─────────────────────────────── --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-gov-100 overflow-hidden flex flex-col"
        style="max-height: 480px;"
        role="dialog"
        aria-label="Chat dengan AI Desa"
    >
        {{-- Widget Header --}}
        <div class="aurora px-4 py-3 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl glass-dark flex items-center justify-center">
                    <i data-lucide="sparkles" class="w-4 h-4 text-accent-400"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-white leading-tight">AI Desa</p>
                    <div class="flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shadow-sm shadow-emerald-400/50"></span>
                        <span class="text-[11px] text-gov-300">Online</span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button
                    type="button"
                    @click="expandToFullChat()"
                    class="text-gov-300 hover:text-white transition px-2 py-1 rounded-lg hover:bg-white/10 text-xs flex items-center gap-1"
                    title="Buka chat penuh">
                    <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Perluas</span>
                </button>
                <button @click="open = false" class="text-gov-300 hover:text-white transition p-1.5 rounded-lg hover:bg-white/10" aria-label="Tutup">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- Messages --}}
        <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50" x-ref="widgetScroll" style="min-height: 180px;">
            {{-- Welcome --}}
            <div x-show="widgetMessages.length === 0 && !widgetLoading">
                <div class="flex gap-2">
                    <div class="w-7 h-7 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center flex-shrink-0">
                        <i data-lucide="bot" class="w-3.5 h-3.5"></i>
                    </div>
                    <div class="bg-white border border-gov-100 rounded-2xl rounded-tl-sm px-3 py-2.5 text-xs text-slate-600 shadow-sm max-w-[85%]">
                        <p class="font-medium text-gov-800 mb-1">Halo! Saya AI Desa 👋</p>
                        <p>Ada yang bisa saya bantu? Tanyakan tentang layanan, dokumen, atau program desa.</p>
                    </div>
                </div>
                {{-- Quick chips --}}
                <div class="mt-3 flex flex-wrap gap-1.5 pl-9">
                    <template x-for="(s, i) in quickSuggestions" :key="i">
                        <button @click="widgetSend(s)" class="text-[11px] border border-gov-200 rounded-full px-2.5 py-1 text-gov-600 bg-white hover:bg-gov-50 hover:border-gov-400 transition">
                            <span x-text="s"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Messages --}}
            <template x-for="(msg, i) in widgetMessages" :key="i">
                <div class="flex gap-2" :class="msg.role === 'user' ? 'flex-row-reverse' : ''">
                    <div class="w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0 text-white"
                         :class="msg.role === 'user' ? 'bg-gov-700' : 'bg-gradient-to-br from-gov-600 to-accent-500'">
                        <i :data-lucide="msg.role === 'user' ? 'user' : 'bot'" class="w-3.5 h-3.5"></i>
                    </div>
                    <div class="text-xs max-w-[80%] rounded-2xl px-3 py-2.5 shadow-sm"
                         :class="msg.role === 'user'
                             ? 'bg-gov-700 text-white rounded-tr-sm'
                             : 'bg-white border border-gov-100 text-slate-700 rounded-tl-sm'">
                        <p x-text="msg.text" class="leading-relaxed"></p>
                        {{-- Source link jika ada --}}
                        <template x-if="msg.sources && msg.sources.length && msg.sources[0].url">
                            <a :href="msg.sources[0].url" class="flex items-center gap-1 mt-1.5 text-[10px] text-gov-400 hover:text-gov-600 transition" target="_blank">
                                <i data-lucide="file-text" class="w-3 h-3"></i>
                                <span x-text="msg.sources[0].title" class="line-clamp-1"></span>
                            </a>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Typing --}}
            <div class="flex gap-2" x-show="widgetLoading" x-cloak>
                <div class="w-7 h-7 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center">
                    <i data-lucide="bot" class="w-3.5 h-3.5"></i>
                </div>
                <div class="bg-white border border-gov-100 rounded-2xl rounded-tl-sm px-3 py-2.5 shadow-sm">
                    <div class="flex gap-1 items-center h-3">
                        <span class="w-1.5 h-1.5 bg-gov-300 rounded-full animate-bounce"></span>
                        <span class="w-1.5 h-1.5 bg-gov-300 rounded-full animate-bounce" style="animation-delay:150ms"></span>
                        <span class="w-1.5 h-1.5 bg-gov-300 rounded-full animate-bounce" style="animation-delay:300ms"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Input --}}
        <div class="px-3 py-2.5 border-t border-gov-100 bg-white">
            <form @submit.prevent="widgetSend(widgetInput)" class="flex items-center gap-2">
                <input
                    x-model="widgetInput"
                    type="text"
                    maxlength="300"
                    placeholder="Tanya sesuatu…"
                    class="flex-1 text-xs rounded-full border border-slate-200 px-3 py-2 focus:border-gov-500 focus:ring-2 focus:ring-gov-500/15 outline-none transition bg-slate-50"
                    :disabled="widgetLoading"
                    id="widget-ai-input"
                >
                <button type="submit"
                        class="w-8 h-8 rounded-full bg-gov-700 text-white flex items-center justify-center flex-shrink-0 disabled:opacity-40 hover:bg-gov-600 transition"
                        :disabled="widgetLoading || !widgetInput.trim()"
                        aria-label="Kirim">
                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                </button>
            </form>
            <p class="text-[10px] text-gov-400 mt-1 px-1">
                <button type="button" @click="expandToFullChat()" class="hover:text-gov-600 underline underline-offset-2">Buka chat penuh</button>
                untuk riwayat &amp; sumber lengkap
            </p>
        </div>
    </div>

    {{-- ── FAB Button ───────────────────────────────── --}}
    <button
        @click="toggleOpen()"
        :aria-expanded="open"
        aria-label="Tanya AI Desa"
        class="btn btn-glow flex items-center gap-2 shadow-xl transition-all"
        :class="open ? 'bg-gov-800' : ''"
    >
        <i :data-lucide="open ? 'x' : 'sparkles'" class="w-4 h-4 transition-transform" :class="open && 'rotate-90'"></i>
        <span x-show="!open" class="hidden sm:inline font-semibold">Tanya AI Desa</span>
        <span x-show="open" class="hidden sm:inline font-semibold">Tutup</span>

        {{-- Unread badge (saat widget ditutup dan ada percakapan) --}}
        <span x-show="!open && unreadCount > 0"
              class="absolute -top-1 -right-1 w-5 h-5 bg-rose-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center"
              x-text="unreadCount > 9 ? '9+' : unreadCount"
              aria-label="Pesan belum dibaca">
        </span>
    </button>
</div>

<script>
function floatingAiWidget() {
    return {
        open: false,
        widgetInput: '',
        widgetMessages: [],
        widgetLoading: false,
        unreadCount: 0,

        /** Key untuk menyimpan percakapan widget di sessionStorage */
        STORAGE_KEY: 'ai_widget_messages',

        quickSuggestions: [
            'Syarat surat domisili?',
            'Anggaran desa berapa?',
            'Program desa apa saja?',
        ],

        init() {
            // Pulihkan percakapan sebelumnya dari sessionStorage jika ada
            try {
                const saved = sessionStorage.getItem(this.STORAGE_KEY);
                if (saved) {
                    const parsed = JSON.parse(saved);
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        this.widgetMessages = parsed;
                    }
                }
            } catch (e) { /* abaikan jika sessionStorage tidak tersedia */ }

            this.$nextTick(() => {
                if (window.lucide) lucide.createIcons();
            });
        },

        /** Simpan percakapan widget ke sessionStorage agar bisa dilanjutkan di halaman penuh */
        saveMessages() {
            try {
                sessionStorage.setItem(this.STORAGE_KEY, JSON.stringify(this.widgetMessages));
            } catch (e) { /* abaikan */ }
        },

        /** Navigasi ke halaman chat penuh sambil membawa percakapan widget */
        expandToFullChat() {
            this.saveMessages();
            window.location.href = "{{ route('public.ai-desa.chat') }}?restore=widget";
        },

        toggleOpen() {
            this.open = !this.open;
            if (this.open) {
                this.unreadCount = 0;
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                    const input = document.getElementById('widget-ai-input');
                    if (input) input.focus();
                });
            }
        },

        async widgetSend(text) {
            text = (text || this.widgetInput || '').trim();
            if (!text || this.widgetLoading) return;

            this.widgetMessages.push({ role: 'user', text });
            this.widgetInput = '';
            this.widgetLoading = true;
            this.widgetScrollBottom();
            this.saveMessages(); // simpan setelah tambah pesan user

            // Build mini history
            const history = this.widgetMessages
                .slice(0, -1)
                .slice(-6)
                .map(m => ({ role: m.role === 'user' ? 'user' : 'assistant', message: m.text }));

            try {
                const response = await fetch("{{ route('public.ai.chat') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ message: text, history }),
                });

                if (response.status === 429) throw new Error('Terlalu banyak pertanyaan. Coba lagi nanti.');
                if (!response.ok) throw new Error('Terjadi kesalahan server.');

                const data = await response.json();

                this.widgetMessages.push({
                    role: 'assistant',
                    text: data.reply ?? 'Maaf, terjadi kendala.',
                    sources: data.sources ?? [],
                    found: data.found ?? false,
                });

                if (!this.open) {
                    this.unreadCount++;
                }

                this.saveMessages(); // simpan setelah menerima balasan AI

            } catch (e) {
                this.widgetMessages.push({
                    role: 'assistant',
                    text: e.message || 'Terjadi kendala. Coba lagi.',
                    sources: [],
                    found: false,
                });
                this.saveMessages();
            } finally {
                this.widgetLoading = false;
                this.widgetScrollBottom();
                this.$nextTick(() => {
                    if (window.lucide) lucide.createIcons();
                });
            }
        },

        widgetScrollBottom() {
            this.$nextTick(() => {
                if (this.$refs.widgetScroll) {
                    this.$refs.widgetScroll.scrollTop = this.$refs.widgetScroll.scrollHeight;
                }
            });
        },
    };
}
</script>
