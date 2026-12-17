{{--
    Panel "Analisis dengan AI" (Monitoring AI). Mengirim topik/pertanyaan ke
    route('staff.data-science.analyze'); hasil SELALU berlabel
    "Insight AI / bahan pertimbangan" - bukan keputusan administratif.
    Props: $url (string)
--}}
@props(['url'])

<div class="panel p-6" x-data="aiAnalysis({{ \Illuminate\Support\Js::from($url) }}, {{ \Illuminate\Support\Js::from(csrf_token()) }})">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-display font-semibold text-base flex items-center gap-2">Analisis dengan AI</p>
            <p class="text-xs font-medium text-slate-500">AI merangkum data terstruktur desa sebagai bahan pertimbangan.</p>
        </div>
        <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 text-slate-700" x-show="result" x-cloak x-text="result && result.is_mock ? 'mode mock (tanpa API key)' : (result ? result.provider : '')"></span>
    </div>

    <div class="flex flex-wrap gap-2 mt-4">
        <template x-for="topic in topics" :key="topic.key">
            <button type="button" @click="run({ topic: topic.key })" :disabled="loading" class="px-3.5 py-1.5 rounded-lg text-sm font-medium border border-slate-200 dark:border-white/10 hover:border-sky-400 hover:bg-sky-50 dark:hover:bg-white/5 transition" x-text="topic.label"></button>
        </template>
    </div>

    <form @submit.prevent="run({ question })" class="mt-3 flex gap-2">
        <label for="ai-analysis-q" class="sr-only">Pertanyaan analisis</label>
        <input id="ai-analysis-q" x-model="question" maxlength="300" placeholder="Contoh: Analisis progress pembangunan bulan ini." class="flex-1 rounded-lg border border-slate-200 dark:border-white/10 dark:bg-slate-900/50 px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500">
        <button type="submit" :disabled="loading || !question.trim()" class="btn-s btn-s-ai"><i data-lucide="sparkles" class="w-4 h-4"></i> <span x-text="loading ? 'Menganalisis…' : 'Analisis'"></span></button>
    </form>
    <p class="text-sm text-red-500 mt-3" x-show="error" x-cloak x-text="error"></p>

    <template x-if="result">
        <div class="mt-5 rounded-xl border border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/5 p-5 space-y-4">
            <p class="text-xs font-medium tracking-wider text-sky-700 dark:text-sky-300 uppercase" x-text="result.label"></p>
            <div><p class="text-xs font-medium uppercase text-slate-400">Ringkasan</p><p class="text-sm font-semibold mt-1" x-text="result.summary"></p></div>
            <div x-show="result.findings && result.findings.length"><p class="text-xs font-medium uppercase text-slate-400">Temuan</p><ul class="list-disc pl-5 mt-1 text-sm space-y-1"><template x-for="item in result.findings"><li x-text="item"></li></template></ul></div>
            <div><p class="text-xs font-medium uppercase text-slate-400">Tren</p><p class="text-sm mt-1" x-text="result.trend"></p></div>
            <div x-show="result.risks && result.risks.length"><p class="text-xs font-medium uppercase text-amber-600">Potensi masalah</p><ul class="list-disc pl-5 mt-1 text-sm space-y-1"><template x-for="item in result.risks"><li x-text="item"></li></template></ul></div>
            <div x-show="result.recommendations && result.recommendations.length"><p class="text-xs font-medium uppercase text-emerald-600">Saran (bahan pertimbangan)</p><ul class="list-disc pl-5 mt-1 text-sm space-y-1"><template x-for="item in result.recommendations"><li x-text="item"></li></template></ul></div>
            <p class="text-xs font-medium text-slate-400">Dibuat <span x-text="result.generated_at"></span> · topik: <span x-text="result.topic"></span></p>
        </div>
    </template>
</div>

@once
    @push('scripts')
        <script>
            function aiAnalysis(url, csrf) {
                return {
                    url, csrf, loading: false, error: '', result: null, question: '',
                    topics: [{ key: 'pembangunan', label: 'Progress pembangunan' }, { key: 'anggaran', label: 'Realisasi anggaran' }, { key: 'pelayanan', label: 'Pelayanan' }, { key: 'pengaduan', label: 'Pengaduan' }, { key: 'umum', label: 'Ringkasan umum' }],
                    async run(payload) {
                        this.loading = true; this.error = '';
                        try {
                            const response = await fetch(this.url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf }, body: JSON.stringify(payload) });
                            const data = await response.json();
                            if (!response.ok) { throw new Error(data.message || 'Analisis gagal.'); }
                            this.result = data.analysis;
                        } catch (e) { this.error = e.message; }
                        this.loading = false;
                    },
                };
            }
        </script>
    @endpush
@endonce
