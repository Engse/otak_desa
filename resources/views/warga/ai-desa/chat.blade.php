@extends('layouts.warga', ['title' => 'AI Desa', 'breadcrumbs' => [['Layanan', null]], 'seo' => ['title' => 'AI Desa — Tanya Dokumen & Layanan', 'description' => 'Asisten AI Desa Penambangan menjawab dari dokumen publik dan katalog layanan, selalu disertai sumber.']])

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-12" x-data="publicAiChat()">
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 card flex flex-col h-[72vh] overflow-hidden">
            <div class="aurora px-6 py-5 flex items-center gap-3">
                <span class="w-11 h-11 rounded-2xl glass-dark flex items-center justify-center"><i data-lucide="sparkles" class="w-5 h-5 text-accent-400"></i></span>
                <div><p class="font-display font-bold">AI Desa</p><p class="text-xs text-gov-200">Menjawab hanya dari dokumen publik &amp; katalog layanan — disertai sumber.</p></div>
            </div>

            <div class="flex-1 overflow-y-auto p-5 space-y-4 bg-gov-50/40" x-ref="scroll" aria-live="polite">
                <div class="flex gap-3">
                    <span class="w-9 h-9 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center flex-shrink-0"><i data-lucide="bot" class="w-4 h-4"></i></span>
                    <div class="bg-white border border-gov-100 rounded-2xl rounded-tl-sm px-4 py-3 text-sm text-slate-700 max-w-[88%]">Halo! Tanyakan persyaratan surat, atau isi dokumen publik desa (APBDes, RKPDes, SOP, dll.). Jika informasinya tidak ada di dokumen, saya akan mengatakannya apa adanya.</div>
                </div>

                <template x-for="(msg, index) in messages" :key="index">
                    <div class="flex gap-3" :class="msg.role === 'user' ? 'flex-row-reverse' : ''">
                        <span class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 text-white" :class="msg.role === 'user' ? 'bg-slate-700' : 'bg-gradient-to-br from-gov-600 to-accent-500'"><i :data-lucide="msg.role === 'user' ? 'user' : 'bot'" class="w-4 h-4"></i></span>
                        <div class="rounded-2xl px-4 py-3 text-sm max-w-[88%]" :class="msg.role === 'user' ? 'bg-gov-700 text-white rounded-tr-sm' : 'bg-white border border-gov-100 text-slate-700 rounded-tl-sm'">
                            <p x-text="msg.text" class="whitespace-pre-line"></p>
                            <template x-if="msg.sources && msg.sources.length">
                                <div class="mt-3 pt-3 border-t border-gov-100 space-y-2">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sumber</p>
                                    <template x-for="source in msg.sources" :key="source.title">
                                        <a :href="source.url || '#'" class="block rounded-xl bg-gov-50 hover:bg-gov-100 p-2.5 transition">
                                            <span class="flex items-center gap-1.5 text-xs font-semibold text-gov-700"><i data-lucide="file-text" class="w-3.5 h-3.5"></i><span x-text="source.title"></span></span>
                                            <span class="block text-[11px] text-slate-500 mt-0.5" x-text="[source.category, source.year ? 'tahun ' + source.year : null, source.page ? 'halaman ' + source.page : null].filter(Boolean).join(' · ')"></span>
                                            <span class="block text-[11px] text-slate-400 mt-1 italic line-clamp-2" x-show="source.excerpt" x-text="source.excerpt"></span>
                                        </a>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <div class="flex gap-3" x-show="loading" x-cloak>
                    <span class="w-9 h-9 rounded-full bg-gradient-to-br from-gov-600 to-accent-500 text-white flex items-center justify-center"><i data-lucide="bot" class="w-4 h-4"></i></span>
                    <div class="bg-white border border-gov-100 rounded-2xl rounded-tl-sm px-4 py-3"><span class="flex gap-1"><span class="w-2 h-2 bg-gov-300 rounded-full animate-bounce"></span><span class="w-2 h-2 bg-gov-300 rounded-full animate-bounce" style="animation-delay:150ms"></span><span class="w-2 h-2 bg-gov-300 rounded-full animate-bounce" style="animation-delay:300ms"></span></span></div>
                </div>
            </div>

            <form @submit.prevent="send()" class="p-4 border-t border-gov-100 bg-white flex gap-3">
                <label for="ai-input" class="sr-only">Pertanyaan Anda</label>
                <input id="ai-input" x-model="input" type="text" maxlength="500" placeholder="Contoh: Apa syarat surat domisili?" class="flex-1 rounded-full border border-slate-200 px-5 py-3 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none" :disabled="loading">
                <button type="submit" class="btn btn-primary !px-5" :disabled="loading || !input.trim()" aria-label="Kirim"><i data-lucide="send" class="w-4 h-4"></i></button>
            </form>
        </div>

        <aside class="space-y-5">
            <div class="card p-5">
                <p class="font-display font-bold text-gov-800">Coba tanyakan</p>
                <div class="mt-3 space-y-2">
                    @foreach(['Apa syarat surat keterangan domisili?', 'Berapa anggaran pembangunan jalan?', 'Apa target RKPDes tahun 2026?', 'Dokumen apa yang membahas pembangunan jalan Dusun A?', 'Siapa penanggung jawab pembangunan jalan Dusun A?'] as $example)
                        <button type="button" @click="input = {{ \Illuminate\Support\Js::from($example) }}; send()" class="w-full text-left text-sm rounded-xl border border-gov-100 px-3 py-2.5 hover:border-gov-500 hover:bg-gov-50 transition">{{ $example }}</button>
                    @endforeach
                </div>
            </div>
            <div class="card p-5 text-xs text-slate-500 leading-relaxed">
                <p class="font-semibold text-gov-800 text-sm mb-1">Cara kerja &amp; batasannya</p>
                AI hanya membaca dokumen berstatus publik, menyebut sumbernya, dan menjawab "tidak ditemukan" bila tidak ada. Dokumen internal tidak pernah diakses dari halaman ini.
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function publicAiChat() {
        return {
            messages: [], input: '', loading: false,
            init() {
                const q = new URLSearchParams(window.location.search).get('q');
                if (q) { this.input = q; this.send(); }
            },
            async send() {
                const text = this.input.trim();
                if (!text || this.loading) { return; }
                this.messages.push({ role: 'user', text });
                this.input = ''; this.loading = true; this.scroll();
                try {
                    const response = await fetch("{{ route('public.ai.chat') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify({ message: text }),
                    });
                    if (response.status === 429) { throw new Error('Terlalu banyak pertanyaan. Coba lagi sebentar lagi.'); }
                    const data = await response.json();
                    this.messages.push({ role: 'assistant', text: data.reply ?? 'Maaf, terjadi kendala saat memproses pertanyaan.', sources: data.sources ?? [] });
                } catch (e) {
                    this.messages.push({ role: 'assistant', text: e.message || 'Maaf, terjadi kendala koneksi. Silakan coba lagi.' });
                } finally { this.loading = false; this.scroll(); }
            },
            scroll() { this.$nextTick(() => { this.$refs.scroll.scrollTop = this.$refs.scroll.scrollHeight; }); },
        };
    }
</script>
@endpush
