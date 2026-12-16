@php
    $user = auth()->user();
    $isKades = $user?->isKades();
    $isStaff = $user?->isStaff();

    if ($isKades) {
        $greeting = "Halo Bapak/Ibu Kepala Desa! Saya Asisten AI Desa Penambangan. Anda memiliki akses penuh untuk menanyakan dokumen desa, progres program, realisasi anggaran APBDes, statistik kependudukan, pengaduan masyarakat, maupun analisis data.";
        $suggested = [
            'Bagaimana realisasi anggaran APBDes tahun ini?',
            'Tampilkan rekap jumlah penduduk dan sebaran per dusun.',
            'Berapa permohonan surat yang sedang menunggu proses?',
            'Ada berapa pengaduan masyarakat yang belum ditangani?',
            'Bagaimana progres fisik seluruh program pembangunan desa?',
            'Apa visi dan misi Desa Penambangan?',
        ];
    } elseif ($isStaff) {
        $greeting = "Halo Bapak/Ibu Perangkat Desa (" . e($user->name) . ")! Saya Asisten AI Desa Penambangan. Anda dapat menanyakan administrasi pelayanan, rekap data penduduk, pengaduan warga, dokumen resmi desa, serta analisis pekerjaan sesuai kewenangan Anda.";
        $suggested = [
            'Apa syarat dan estimasi waktu surat keterangan domisili?',
            'Berapa jumlah permohonan surat yang masuk saat ini?',
            'Tampilkan rekap data kependudukan agregat desa.',
            'Ada berapa pengaduan warga yang butuh tindak lanjut?',
            'Apa saja program pembangunan yang sedang berjalan?',
            'Bagaimana tren pelayanan surat desa beberapa bulan terakhir?',
        ];
    } else {
        $greeting = "Halo! Saya Asisten AI Desa Penambangan berbasis LLM. Tanyakan persyaratan surat, informasi profil desa, jumlah penduduk, program pembangunan, PPID, SAKIP, Zona Integritas, maupun isi dokumen publik Desa Penambangan. Saya siap membantu!";
        $suggested = [
            'Apa syarat surat keterangan domisili?',
            'Berapa jumlah penduduk Desa Penambangan saat ini?',
            'Siapa nama Kepala Desa Penambangan?',
            'Apa saja program pembangunan desa tahun ini?',
            'Bagaimana prosedur pengaduan warga secara online?',
            'Kapan jam buka dan kontak pelayanan kantor desa?',
        ];
    }
@endphp

<div x-data="desaAiPopupWidget()"
     x-init="initWidget()"
     @open-ai-popup.window="openWidget()"
     class="relative">

    {{-- Tombol Mengambang (Trigger Pop-up) --}}
    <div x-show="!open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-90"
         x-transition:enter-end="opacity-100 scale-100"
         class="ai-fab z-40">
        <button type="button"
                @click="openWidget()"
                class="btn btn-glow flex items-center gap-2.5 shadow-2xl hover:scale-105 active:scale-95 transition-all duration-200 group"
                aria-label="Tanya AI Desa">
            <span class="relative flex items-center justify-center">
                <i data-lucide="sparkles" class="w-4 h-4 text-[#061528] group-hover:rotate-12 transition-transform duration-300"></i>
                <span x-show="messages.length > 0" x-cloak
                      class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-emerald-500 border-2 border-white ring-2 ring-emerald-300/50 animate-pulse"></span>
            </span>
            <span class="font-bold text-sm text-[#04213a]">Tanya AI Desa</span>
        </button>
    </div>

    {{-- Floating Pop-up Window --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition cubic-bezier(0.16, 1, 0.3, 1) duration-300"
         x-transition:enter-start="opacity-0 translate-y-8 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-6 scale-95"
         class="fixed bottom-3 right-3 sm:bottom-5 sm:right-5 w-[calc(100vw-1.5rem)] sm:w-[420px] md:w-[450px] h-[580px] max-h-[85vh] z-50 flex flex-col rounded-3xl shadow-2xl border border-white/20 bg-[#071326]/95 backdrop-blur-2xl overflow-hidden text-white"
         role="dialog"
         aria-modal="true"
         aria-labelledby="ai-popup-heading">

        {{-- Header Pop-up --}}
        <div class="aurora px-4 py-3.5 border-b border-white/10 flex items-center justify-between flex-shrink-0 select-none">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl glass-dark flex items-center justify-center flex-shrink-0 border border-white/20 shadow-inner">
                    <i data-lucide="sparkles" class="w-4 h-4 text-accent-400"></i>
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 id="ai-popup-heading" class="font-display font-bold text-sm text-white truncate">Tanya AI Desa</h2>
                        @if($isKades)
                            <span class="text-[9px] uppercase tracking-wider font-extrabold px-1.5 py-0.5 rounded-md bg-amber-500/20 text-amber-300 border border-amber-500/30">Kades</span>
                        @elseif($isStaff)
                            <span class="text-[9px] uppercase tracking-wider font-extrabold px-1.5 py-0.5 rounded-md bg-blue-500/20 text-blue-300 border border-blue-500/30">Perangkat</span>
                        @else
                            <span class="text-[9px] uppercase tracking-wider font-extrabold px-1.5 py-0.5 rounded-md bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Warga</span>
                        @endif
                    </div>
                    <p class="text-[11px] text-gov-200 flex items-center gap-1.5 truncate">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                        <span>Asisten Cerdas &bull; Data & Dokumen Desa</span>
                    </p>
                </div>
            </div>

            {{-- Action Buttons: Reset, Expand, Minimize --}}
            <div class="flex items-center gap-1">
                {{-- Reset chat --}}
                <button type="button"
                        @click="resetChat()"
                        title="Hapus riwayat & mulai percakapan baru"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-gov-300 hover:text-white hover:bg-white/10 transition active:scale-90"
                        aria-label="Bersihkan riwayat percakapan">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </button>

                {{-- Expand button --}}
                <button type="button"
                        @click="expandToFull()"
                        title="Ekspand / Buka Halaman Penuh"
                        class="h-8 px-2.5 rounded-lg flex items-center gap-1.5 text-xs font-semibold bg-accent-500/20 text-accent-300 border border-accent-400/30 hover:bg-accent-500/30 hover:text-white transition active:scale-95"
                        aria-label="Ekspand ke halaman tanya AI">
                    <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Ekspand</span>
                </button>

                {{-- Minimize button --}}
                <button type="button"
                        @click="closeWidget()"
                        title="Perkecil ke tombol"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-gov-300 hover:text-white hover:bg-white/10 transition active:scale-90"
                        aria-label="Tutup pop-up">
                    <i data-lucide="minus" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- Body Chat (Scrollable) --}}
        <div class="flex-1 overflow-y-auto p-4 space-y-3.5 bg-slate-900/60 scroll-smooth" x-ref="scrollContainer">
            {{-- Pesan sambutan awal bot --}}
            <div class="flex gap-2.5">
                <span class="w-8 h-8 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center flex-shrink-0 shadow-md">
                    <i data-lucide="bot" class="w-4 h-4"></i>
                </span>
                <div class="bg-white/10 backdrop-blur-md border border-white/10 rounded-2xl rounded-tl-sm px-3.5 py-2.5 text-xs text-slate-100 max-w-[88%] leading-relaxed shadow-sm">
                    {{ $greeting }}
                </div>
            </div>

            {{-- Saran pertanyaan jika belum ada chat --}}
            <template x-if="messages.length === 0">
                <div class="pt-2">
                    <p class="text-[11px] font-semibold text-accent-300 uppercase tracking-wider mb-2 px-1 flex items-center gap-1.5">
                        <i data-lucide="lightbulb" class="w-3.5 h-3.5"></i> Pertanyaan Cepat:
                    </p>
                    <div class="flex flex-col gap-1.5">
                        @foreach(array_slice($suggested, 0, 4) as $example)
                            <button type="button"
                                    @click="input = {{ \Illuminate\Support\Js::from($example) }}; send()"
                                    class="text-left text-xs rounded-xl bg-white/5 border border-white/10 hover:border-accent-400/50 hover:bg-white/10 px-3 py-2 text-gov-200 hover:text-white transition-all duration-150 leading-snug">
                                &bull; {{ $example }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </template>

            {{-- Daftar Riwayat Pesan --}}
            <template x-for="(msg, index) in messages" :key="index">
                <div class="flex gap-2.5" :class="msg.role === 'user' ? 'flex-row-reverse' : ''">
                    <span class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0 text-white shadow-md text-xs font-bold"
                          :class="msg.role === 'user' ? 'bg-gov-700 border border-white/20' : (msg.error ? 'bg-red-600' : 'bg-gradient-to-br from-gov-600 to-accent-500')">
                        <i :data-lucide="msg.role === 'user' ? 'user' : (msg.error ? 'alert-triangle' : 'bot')" class="w-4 h-4"></i>
                    </span>
                    <div class="rounded-2xl px-3.5 py-2.5 text-xs max-w-[88%] leading-relaxed shadow-sm"
                         :class="msg.role === 'user' ? 'bg-gradient-to-r from-gov-600 to-[#1d6fd6] text-white rounded-tr-sm font-medium' : (msg.error ? 'bg-red-950/70 border border-red-500/50 text-red-200 rounded-tl-sm' : 'bg-white/10 border border-white/10 text-slate-100 rounded-tl-sm')">

                        {{-- Badge tipe sumber --}}
                        <template x-if="['rag', 'database', 'service', 'llm_general'].includes(msg.source_type) && msg.role === 'assistant' && !msg.error">
                            <div class="mb-1.5">
                                <span class="inline-flex items-center gap-1 text-[9px] font-semibold px-2 py-0.5 rounded-full border"
                                      :class="{
                                          'bg-blue-500/20 text-blue-300 border-blue-400/30': msg.source_type === 'rag',
                                          'bg-emerald-500/20 text-emerald-300 border-emerald-400/30': msg.source_type === 'database',
                                          'bg-amber-500/20 text-amber-300 border-amber-400/30': msg.source_type === 'service',
                                          'bg-purple-500/20 text-purple-300 border-purple-400/30': msg.source_type === 'llm_general'
                                      }">
                                    <template x-if="msg.source_type === 'rag'"><span>📄 Dokumen Desa</span></template>
                                    <template x-if="msg.source_type === 'database'"><span>📊 Data Aktual Database</span></template>
                                    <template x-if="msg.source_type === 'service'"><span>🏛️ Katalog Layanan</span></template>
                                    <template x-if="msg.source_type === 'llm_general'"><span>🤖 AI Desa</span></template>
                                </span>
                            </div>
                        </template>

                        <p x-text="msg.text" class="whitespace-pre-line break-words"></p>

                        {{-- Rujukan Dokumen RAG --}}
                        <template x-if="msg.sources && msg.sources.length">
                            <div class="mt-2.5 pt-2 border-t border-white/10 space-y-1.5">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-accent-300">Rujukan Dokumen</p>
                                <template x-for="source in msg.sources" :key="source.title">
                                    <a :href="source.url || '#'" target="_blank"
                                       class="block rounded-lg bg-white/5 hover:bg-white/10 p-2 transition border border-white/5">
                                        <span class="flex items-center gap-1 text-[11px] font-semibold text-accent-300 hover:underline">
                                            <i data-lucide="file-text" class="w-3 h-3 flex-shrink-0"></i>
                                            <span x-text="source.title" class="truncate"></span>
                                        </span>
                                        <span class="block text-[10px] text-gov-300 mt-0.5" x-text="[source.category, source.year ? 'tahun ' + source.year : null, source.page ? 'hal. ' + source.page : null].filter(Boolean).join(' · ')"></span>
                                        <span class="block text-[10px] text-slate-300 mt-0.5 italic line-clamp-2" x-show="source.excerpt" x-text="source.excerpt"></span>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Indikator Mengetik --}}
            <div class="flex gap-2.5" x-show="loading" x-cloak>
                <span class="w-8 h-8 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center shadow-md">
                    <i data-lucide="bot" class="w-4 h-4"></i>
                </span>
                <div class="bg-white/10 border border-white/10 rounded-2xl rounded-tl-sm px-3.5 py-3 shadow-sm">
                    <span class="flex items-center gap-1">
                        <span class="w-1.5 h-1.5 bg-accent-400 rounded-full animate-bounce"></span>
                        <span class="w-1.5 h-1.5 bg-accent-400 rounded-full animate-bounce" style="animation-delay:150ms"></span>
                        <span class="w-1.5 h-1.5 bg-accent-400 rounded-full animate-bounce" style="animation-delay:300ms"></span>
                    </span>
                </div>
            </div>
        </div>

        {{-- Form Input Bawah --}}
        <div class="p-3 border-t border-white/10 bg-[#061528] flex-shrink-0">
            <form @submit.prevent="send()" class="flex items-center gap-2">
                <input x-model="input"
                       x-ref="chatInput"
                       type="text"
                       maxlength="1000"
                       placeholder="Ketik pertanyaan atau syarat layanan..."
                       class="flex-1 rounded-xl bg-white/10 border border-white/15 px-3.5 py-2.5 text-xs text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent-400 focus:border-transparent transition"
                       :disabled="loading">
                <button type="submit"
                        class="btn btn-glow !px-3.5 !py-2.5 rounded-xl flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="loading || !input.trim()"
                        aria-label="Kirim Pesan">
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </form>
            <div class="flex items-center justify-between mt-2 px-1 text-[10px] text-gov-300">
                <span>Tekan <kbd class="px-1 py-0.5 rounded bg-white/10 font-mono text-[9px]">Enter</kbd> untuk kirim</span>
                <button type="button" @click="expandToFull()" class="hover:text-accent-300 underline flex items-center gap-1">
                    Buka halaman penuh <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function desaAiPopupWidget() {
        return {
            open: false,
            messages: [],
            input: '',
            loading: false,

            initWidget() {
                // 1. Cek parameter URL 'open_ai=1' (misal saat perkecil dari halaman penuh)
                const urlParams = new URLSearchParams(window.location.search);
                if (urlParams.get('open_ai') === '1') {
                    this.open = true;
                    const cleanUrl = window.location.pathname + window.location.hash;
                    window.history.replaceState({}, document.title, cleanUrl);
                }

                // 2. Muat percakapan tersimpan dari localStorage
                this.loadLocal();

                // 3. Sinkronisasi dengan riwayat di database jika localStorage kosong
                if (this.messages.length === 0) {
                    this.fetchServerHistory();
                }

                if (this.open) {
                    this.scroll();
                    this.focusInput();
                }
            },

            loadLocal() {
                try {
                    const saved = localStorage.getItem('desa_ai_messages');
                    if (saved) {
                        const parsed = JSON.parse(saved);
                        if (Array.isArray(parsed)) {
                            this.messages = parsed;
                        }
                    }
                } catch (e) {
                    console.error('Gagal memuat percakapan lokal AI Desa:', e);
                }
            },

            saveLocal() {
                try {
                    localStorage.setItem('desa_ai_messages', JSON.stringify(this.messages));
                } catch (e) {}
            },

            async fetchServerHistory() {
                try {
                    const res = await fetch("{{ route('public.ai.history') }}", {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.messages && data.messages.length > 0) {
                            this.messages = data.messages;
                            this.saveLocal();
                            this.scroll();
                            if (window.lucide) {
                                this.$nextTick(() => window.lucide.createIcons());
                            }
                        }
                    }
                } catch (e) {}
            },

            openWidget() {
                this.open = true;
                this.loadLocal();
                this.scroll();
                this.focusInput();
                if (window.lucide) {
                    this.$nextTick(() => window.lucide.createIcons());
                }
            },

            closeWidget() {
                this.open = false;
            },

            expandToFull() {
                this.saveLocal();
                window.location.href = "{{ route('public.ai-desa.chat') }}";
            },

            async resetChat() {
                if (!confirm('Hapus riwayat percakapan dan mulai dari awal?')) return;
                this.messages = [];
                try {
                    localStorage.removeItem('desa_ai_messages');
                } catch (e) {}
                try {
                    await fetch("{{ route('public.ai.reset') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                } catch (e) {}
            },

            async send() {
                const text = this.input.trim();
                if (!text || this.loading) return;

                this.messages.push({ role: 'user', text });
                this.input = '';
                this.loading = true;
                this.saveLocal();
                this.scroll();

                try {
                    const response = await fetch("{{ route('public.ai.chat') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ message: text }),
                    });

                    if (response.status === 429) {
                        throw new Error('Terlalu banyak pertanyaan. Silakan tunggu sebentar.');
                    }

                    const data = await response.json();
                    this.messages.push({
                        role: 'assistant',
                        text: data.reply ?? 'Maaf, terjadi kendala saat memproses pertanyaan.',
                        sources: data.sources ?? [],
                        source_type: data.source_type ?? 'llm_general',
                        error: data.error ?? false
                    });
                } catch (e) {
                    this.messages.push({
                        role: 'assistant',
                        text: e.message || 'Koneksi ke server terganggu. Silakan coba lagi.',
                        error: true
                    });
                } finally {
                    this.loading = false;
                    this.saveLocal();
                    this.scroll();
                    if (window.lucide) {
                        this.$nextTick(() => window.lucide.createIcons());
                    }
                }
            },

            scroll() {
                this.$nextTick(() => {
                    const container = this.$refs.scrollContainer;
                    if (container) {
                        container.scrollTop = container.scrollHeight;
                    }
                });
            },

            focusInput() {
                this.$nextTick(() => {
                    if (this.$refs.chatInput) {
                        this.$refs.chatInput.focus();
                    }
                });
            }
        };
    }
</script>
