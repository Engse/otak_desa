{{--
    AI Desa untuk staff (Modul 6): chat langsung + log riwayat interaksi
    lintas channel (warga & staff). Endpoint chat sama dengan warga
    (route('public.ai.chat')) namun dikirim dengan channel=staff supaya
    tersimpan ke ai_conversations.channel yang berbeda.
    $recentConversations - koleksi AiConversation (with('user')) terbaru, semua channel.
--}}
@extends('layouts.app', ['title' => 'AI Desa'])

@section('content')
<div class="grid lg:grid-cols-3 gap-5">

    {{-- Chat --}}
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 flex flex-col h-[70vh]"
         x-data="staffAiChat()" x-init="init()">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="font-semibold text-gray-700 dark:text-gray-200 flex items-center gap-2">
                <i data-lucide="sparkles" class="w-4 h-4 text-blue-500"></i> Tanya AI Desa
            </h3>
        </div>

        <div class="flex-1 overflow-y-auto p-5 space-y-4" x-ref="scrollArea">
            <div class="flex gap-3">
                <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center flex-shrink-0"><i data-lucide="bot" class="w-4 h-4"></i></div>
                <div class="bg-gray-50 dark:bg-gray-700 rounded-2xl rounded-tl-sm px-4 py-3 text-sm text-gray-700 dark:text-gray-200 max-w-[85%]">
                    Halo! Saya Asisten AI Desa berbasis LLM untuk internal pemerintahan desa. Anda dapat menanyakan dokumen resmi, rekap data penduduk, progres program, pengaduan masyarakat, APBDes, maupun analisis administrasi.
                </div>
            </div>
            <template x-for="(msg, index) in messages" :key="index">
                <div class="flex gap-3" :class="msg.role === 'user' ? 'flex-row-reverse' : ''">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                         :class="msg.role === 'user' ? 'bg-teal-600 text-white' : (msg.error ? 'bg-red-600 text-white' : 'bg-blue-600 text-white')">
                        <i :data-lucide="msg.role === 'user' ? 'user' : (msg.error ? 'alert-triangle' : 'bot')" class="w-4 h-4"></i>
                    </div>
                    <div class="rounded-2xl px-4 py-3 text-sm max-w-[85%]"
                         :class="msg.role === 'user' ? 'bg-blue-600 text-white rounded-tr-sm' : (msg.error ? 'bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 rounded-tl-sm' : 'bg-gray-50 dark:bg-gray-700 text-gray-700 dark:text-gray-200 rounded-tl-sm')">
                        <template x-if="['rag', 'database', 'service', 'llm_general'].includes(msg.source_type) && msg.role === 'assistant' && !msg.error">
                            <div class="mb-1.5">
                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                      :class="{
                                          'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300': msg.source_type === 'rag',
                                          'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300': msg.source_type === 'database',
                                          'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300': msg.source_type === 'service',
                                          'bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-300': msg.source_type === 'llm_general'
                                      }">
                                    <template x-if="msg.source_type === 'rag'"><span>📄 Dokumen Desa</span></template>
                                    <template x-if="msg.source_type === 'database'"><span>📊 Data Aktual Database</span></template>
                                    <template x-if="msg.source_type === 'service'"><span>🏛️ Layanan Surat</span></template>
                                    <template x-if="msg.source_type === 'llm_general'"><span>🤖 AI Desa</span></template>
                                </span>
                            </div>
                        </template>
                        <p x-text="msg.text" class="whitespace-pre-line"></p>
                        <template x-if="msg.sources && msg.sources.length">
                            <div class="mt-3 pt-3 border-t border-gray-200 dark:border-gray-600 space-y-1">
                                <p class="text-[11px] font-semibold text-gray-400 uppercase">Sumber</p>
                                <template x-for="source in msg.sources" :key="source.title">
                                    <a :href="source.url" class="block text-xs text-blue-600 dark:text-blue-400 hover:underline">
                                        <span class="inline-flex items-center gap-1.5"><i data-lucide="file-text" class="w-3.5 h-3.5"></i> <span x-text="source.title"></span></span>
                                        <span class="block text-[11px] text-gray-400 ml-5" x-text="[source.category, source.year ? 'tahun ' + source.year : null, source.page ? 'hlm. ' + source.page : null].filter(Boolean).join(' · ')"></span>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
            <div class="flex gap-3" x-show="loading" x-cloak>
                <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center flex-shrink-0"><i data-lucide="bot" class="w-4 h-4"></i></div>
                <div class="bg-gray-50 dark:bg-gray-700 rounded-2xl rounded-tl-sm px-4 py-3">
                    <span class="flex gap-1">
                        <span class="w-1.5 h-1.5 bg-gray-300 rounded-full animate-bounce" style="animation-delay:0ms"></span>
                        <span class="w-1.5 h-1.5 bg-gray-300 rounded-full animate-bounce" style="animation-delay:150ms"></span>
                        <span class="w-1.5 h-1.5 bg-gray-300 rounded-full animate-bounce" style="animation-delay:300ms"></span>
                    </span>
                </div>
            </div>
        </div>

        <form @submit.prevent="send" class="flex items-center gap-3 p-4 border-t border-gray-100 dark:border-gray-700">
            <input type="text" x-model="input" placeholder="Ketik pertanyaan..." :disabled="loading"
                   class="flex-1 rounded-full border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 px-4 py-2.5 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <button type="submit" :disabled="loading || !input.trim()" class="w-10 h-10 rounded-full bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white flex items-center justify-center flex-shrink-0">
                <i data-lucide="send" class="w-4 h-4"></i>
            </button>
        </form>
    </div>

    {{-- Log riwayat --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="font-semibold text-gray-700 dark:text-gray-200">Riwayat Percakapan</h3>
        </div>
        <div class="divide-y divide-gray-50 dark:divide-gray-700 max-h-[60vh] overflow-y-auto">
            @forelse($recentConversations ?? [] as $conversation)
                <div class="px-5 py-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-200 truncate">{{ $conversation->title ?? 'Percakapan #' . $conversation->id }}</p>
                        <span class="text-[10px] font-semibold uppercase px-2 py-0.5 rounded-full flex-shrink-0 {{ $conversation->channel === 'public' ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30' : 'bg-blue-50 text-blue-600 dark:bg-blue-900/30' }}">
                            {{ $conversation->channel === 'public' ? 'Warga' : 'Staff' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">{{ $conversation->user->name ?? 'Anonim' }} &middot; {{ $conversation->last_activity_at?->diffForHumans() ?? $conversation->started_at->diffForHumans() }}</p>
                </div>
            @empty
                <x-ui.empty-state icon="history" title="Belum ada riwayat percakapan" />
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
    function staffAiChat() {
        return {
            messages: [], input: '', loading: false,
            init() { this.$watch('messages', () => this.scrollToBottom()); },
            scrollToBottom() { this.$nextTick(() => { this.$refs.scrollArea.scrollTop = this.$refs.scrollArea.scrollHeight; lucide.createIcons(); }); },
            async send() {
                const question = this.input.trim();
                if (!question || this.loading) return;
                this.messages.push({ role: 'user', text: question });
                this.input = ''; this.loading = true;
                try {
                    const response = await fetch("{{ route('public.ai.chat') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                        body: JSON.stringify({ message: question, channel: 'staff' }),
                    });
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
                        text: e.message || 'AI Desa sedang tidak dapat dihubungi.',
                        error: true
                    });
                } finally { this.loading = false; }
            },
        };
    }
</script>
@endpush
@endsection
