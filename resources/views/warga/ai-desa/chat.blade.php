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

@extends('layouts.warga', ['title' => 'AI Desa', 'breadcrumbs' => [['Layanan', null]], 'seo' => ['title' => 'AI Desa — Asisten Cerdas Desa Penambangan', 'description' => 'Asisten AI resmi Desa Penambangan berbasis LLM, menjawab informasi profil desa, layanan surat, dokumen publik, statistik, PPID, SAKIP, dan Zona Integritas.']])

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-12" x-data="publicAiChat()">
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 card flex flex-col h-[74vh] overflow-hidden">
            <div class="aurora px-6 py-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="w-11 h-11 rounded-2xl glass-dark flex items-center justify-center">
                        <i data-lucide="sparkles" class="w-5 h-5 text-accent-400"></i>
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="font-display font-bold">AI Asisten Desa</p>
                            @if($isKades)
                                <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30">Kepala Desa</span>
                            @elseif($isStaff)
                                <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full bg-blue-500/20 text-blue-300 border border-blue-500/30">Perangkat Desa</span>
                            @else
                                <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Masyarakat</span>
                            @endif
                        </div>
                        <p class="text-xs text-gov-200">Asisten cerdas berbasis LLM &bull; RAG Dokumen &bull; Data Aktual Desa</p>
                    </div>
                </div>

                {{-- Action controls: Reset & Minimize back to popup --}}
                <div class="flex items-center gap-2">
                    <button type="button"
                            @click="resetChat()"
                            title="Hapus riwayat & mulai baru"
                            class="w-9 h-9 rounded-xl flex items-center justify-center text-gov-200 hover:text-white hover:bg-white/10 transition active:scale-95"
                            aria-label="Bersihkan chat">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </button>
                    <button type="button"
                            @click="minimizeToPopup()"
                            title="Perkecil kembali ke mode pop-up di beranda"
                            class="h-9 px-3 rounded-xl flex items-center gap-1.5 text-xs font-semibold bg-accent-500/20 text-accent-300 border border-accent-400/30 hover:bg-accent-500/30 hover:text-white transition active:scale-95">
                        <i data-lucide="minimize-2" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Perkecil ke Pop-up</span>
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-5 space-y-4 bg-gov-50/40" x-ref="scroll" aria-live="polite">
                {{-- Sambutan awal --}}
                <div class="flex gap-3">
                    <span class="w-9 h-9 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center flex-shrink-0 shadow-sm">
                        <i data-lucide="bot" class="w-4 h-4"></i>
                    </span>
                    <div class="bg-white border border-gov-100 rounded-2xl rounded-tl-sm px-4 py-3 text-sm text-slate-700 max-w-[88%] shadow-xs leading-relaxed">
                        {{ $greeting }}
                    </div>
                </div>

                {{-- Loop pesan --}}
                <template x-for="(msg, index) in messages" :key="index">
                    <div class="flex gap-3" :class="msg.role === 'user' ? 'flex-row-reverse' : ''">
                        <span class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 text-white shadow-sm"
                              :class="msg.role === 'user' ? 'bg-slate-700' : (msg.error ? 'bg-red-600' : 'bg-gradient-to-br from-gov-600 to-accent-500')">
                            <i :data-lucide="msg.role === 'user' ? 'user' : (msg.error ? 'alert-triangle' : 'bot')" class="w-4 h-4"></i>
                        </span>
                        <div class="rounded-2xl px-4 py-3 text-sm max-w-[88%] shadow-xs leading-relaxed"
                             :class="msg.role === 'user' ? 'bg-gov-700 text-white rounded-tr-sm' : (msg.error ? 'bg-red-50 border border-red-200 text-red-800 rounded-tl-sm' : 'bg-white border border-gov-100 text-slate-700 rounded-tl-sm')">
                            
                            {{-- Badge Tipe Sumber --}}
                            <template x-if="['rag', 'database', 'service', 'llm_general'].includes(msg.source_type) && msg.role === 'assistant' && !msg.error">
                                <div class="mb-2">
                                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                          :class="{
                                              'bg-blue-50 text-blue-700 border border-blue-200': msg.source_type === 'rag',
                                              'bg-emerald-50 text-emerald-700 border border-emerald-200': msg.source_type === 'database',
                                              'bg-amber-50 text-amber-700 border border-amber-200': msg.source_type === 'service',
                                              'bg-purple-50 text-purple-700 border border-purple-200': msg.source_type === 'llm_general'
                                          }">
                                        <template x-if="msg.source_type === 'rag'"><span>📄 Dokumen Desa</span></template>
                                        <template x-if="msg.source_type === 'database'"><span>📊 Data Aktual Database</span></template>
                                        <template x-if="msg.source_type === 'service'"><span>🏛️ Katalog Layanan</span></template>
                                        <template x-if="msg.source_type === 'llm_general'"><span>🤖 AI Desa</span></template>
                                    </span>
                                </div>
                            </template>

                            <p x-text="msg.text" class="whitespace-pre-line"></p>

                            {{-- Sumber Dokumen RAG --}}
                            <template x-if="msg.sources && msg.sources.length">
                                <div class="mt-3 pt-3 border-t border-gov-100 space-y-2">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rujukan Dokumen</p>
                                    <template x-for="source in msg.sources" :key="source.title">
                                        <a :href="source.url || '#'" class="block rounded-xl bg-gov-50 hover:bg-gov-100 p-2.5 transition">
                                            <span class="flex items-center gap-1.5 text-xs font-semibold text-gov-700">
                                                <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                                <span x-text="source.title"></span>
                                            </span>
                                            <span class="block text-[11px] text-slate-500 mt-0.5" x-text="[source.category, source.year ? 'tahun ' + source.year : null, source.page ? 'halaman ' + source.page : null].filter(Boolean).join(' · ')"></span>
                                            <span class="block text-[11px] text-slate-400 mt-1 italic line-clamp-2" x-show="source.excerpt" x-text="source.excerpt"></span>
                                        </a>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Loading state --}}
                <div class="flex gap-3" x-show="loading" x-cloak>
                    <span class="w-9 h-9 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center shadow-sm">
                        <i data-lucide="bot" class="w-4 h-4"></i>
                    </span>
                    <div class="bg-white border border-gov-100 rounded-2xl rounded-tl-sm px-4 py-3 shadow-xs">
                        <span class="flex gap-1">
                            <span class="w-2 h-2 bg-gov-300 rounded-full animate-bounce"></span>
                            <span class="w-2 h-2 bg-gov-300 rounded-full animate-bounce" style="animation-delay:150ms"></span>
                            <span class="w-2 h-2 bg-gov-300 rounded-full animate-bounce" style="animation-delay:300ms"></span>
                        </span>
                    </div>
                </div>
            </div>

            <form @submit.prevent="send()" class="p-4 border-t border-gov-100 bg-white flex gap-3">
                <label for="ai-input" class="sr-only">Pertanyaan Anda</label>
                <input id="ai-input" x-model="input" type="text" maxlength="1000" placeholder="Ketik pertanyaan atau tanyakan dokumen/data desa..."
                       class="flex-1 rounded-full border border-slate-200 px-5 py-3 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none" :disabled="loading">
                <button type="submit" class="btn btn-primary !px-5" :disabled="loading || !input.trim()" aria-label="Kirim">
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </form>
        </div>

        <aside class="space-y-5">
            <div class="card p-5">
                <p class="font-display font-bold text-gov-800">Contoh Pertanyaan</p>
                <p class="text-xs text-slate-500 mt-0.5">Disarankan sesuai peran Anda:</p>
                <div class="mt-3 space-y-2">
                    @foreach($suggested as $example)
                        <button type="button" @click="input = {{ \Illuminate\Support\Js::from($example) }}; send()"
                                class="w-full text-left text-xs rounded-xl border border-gov-100 px-3 py-2.5 hover:border-gov-500 hover:bg-gov-50 transition leading-snug text-slate-700">
                            {{ $example }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="card p-5 text-xs text-slate-500 leading-relaxed space-y-2">
                <p class="font-semibold text-gov-800 text-sm">Kemampuan AI Assistant</p>
                <ul class="space-y-1.5 list-disc list-inside">
                    <li><strong>Konteks Khusus Desa:</strong> Fokus pada layanan, profil, dan informasi resmi Desa Penambangan.</li>
                    <li><strong>RAG Dokumen:</strong> Merujuk pada dokumen publik desa disertai sumber resmi.</li>
                    <li><strong>Data Aktual:</strong> Mengambil angka kependudukan &amp; program langsung dari database.</li>
                    <li><strong>Multi-turn:</strong> Memahami riwayat percakapan lanjutan.</li>
                </ul>
                <div class="pt-2 border-t border-gov-100 text-[11px] text-slate-400">
                    Hak akses dibatasi otomatis di server demi menjaga privasi data desa.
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

            init() {
                // 1. Muat percakapan tersimpan dari localStorage agar melanjutkan chat dari popup
                this.loadLocal();

                // 2. Jika localStorage kosong, sinkronkan dari riwayat server
                if (this.messages.length === 0) {
                    this.fetchServerHistory();
                }

                // 3. Tangani query 'q' jika ada
                const q = new URLSearchParams(window.location.search).get('q');
                if (q) {
                    this.input = q;
                    this.send();
                }

                this.scroll();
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

            minimizeToPopup() {
                this.saveLocal();
                const referrer = document.referrer;
                if (referrer && !referrer.includes('/ai-desa')) {
                    const url = new URL(referrer);
                    url.searchParams.set('open_ai', '1');
                    window.location.href = url.toString();
                } else {
                    window.location.href = "{{ route('public.home') }}?open_ai=1";
                }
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
                if (!text || this.loading) { return; }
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
                        throw new Error('Terlalu banyak pertanyaan dalam waktu singkat. Silakan tunggu sebentar.');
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
                        text: e.message || 'Maaf, terjadi kendala koneksi ke server. Silakan coba lagi.',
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
                    if (this.$refs.scroll) {
                        this.$refs.scroll.scrollTop = this.$refs.scroll.scrollHeight;
                    }
                });
            },
        };
    }
</script>
@endpush
