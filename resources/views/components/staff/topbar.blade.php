{{--
    Topbar kaca: toggle sidebar, breadcrumb, pintasan buat berita, dark mode,
    lonceng notifikasi (database + tugas), dan menu akun.
    Props: title, $notifications (opsional, koleksi TaskNotification belum selesai)
--}}
@props(['title' => 'Dashboard', 'notifications' => null])

@php
    $u = auth()->user();
    $dbNotifications = $u ? $u->unreadNotifications()->latest()->limit(6)->get() : collect();
    $bellCount = $dbNotifications->count() + ($notifications ? $notifications->count() : 0);
@endphp

<header class="topbar-glass h-16 flex items-center justify-between px-4 sm:px-6 z-20 sticky top-0">
    <div class="flex items-center min-w-0 gap-3">
        <button @click="sidebarOpen = !sidebarOpen" class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10 transition" aria-label="Tampilkan/sembunyikan menu">
            <i data-lucide="panel-left" class="w-5 h-5"></i>
        </button>
        <div class="hidden sm:flex items-center gap-2 text-sm min-w-0">
            <span class="text-slate-400">Otak Desa</span>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-slate-300"></i>
            <h1 class="font-display font-bold text-slate-800 dark:text-white truncate">{{ $title }}</h1>
        </div>
    </div>

    {{-- Pencarian global: hasil dibatasi izin pengguna di server (StaffSearchService). Debounce 300 ms. --}}
    <div class="relative flex-1 max-w-lg mx-3 hidden sm:block"
         x-data="{
            q: '', loading: false, open: false, groups: [], searched: false, error: false, timer: null, ctrl: null,
            min: {{ \App\Services\StaffSearchService::MIN_LENGTH }},
            run() {
                clearTimeout(this.timer);
                if (this.q.trim().length < this.min) { this.groups = []; this.searched = false; this.loading = false; this.error = false; return; }
                this.loading = true;
                this.timer = setTimeout(() => this.fetchResults(), 300);
            },
            async fetchResults() {
                if (this.ctrl) this.ctrl.abort();
                this.ctrl = new AbortController();
                try {
                    const res = await fetch('{{ route('staff.search') }}?q=' + encodeURIComponent(this.q.trim()), { headers: { 'Accept': 'application/json' }, signal: this.ctrl.signal, credentials: 'same-origin' });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    this.groups = data.groups; this.error = false; this.searched = true;
                } catch (e) {
                    if (e.name !== 'AbortError') { this.groups = []; this.error = true; this.searched = true; }
                } finally { this.loading = false; }
            }
         }"
         @click.outside="open = false" @keydown.escape.window="open = false">
        <label for="global-search" class="sr-only">Cari di seluruh aplikasi</label>
        <div class="relative">
            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
            <input id="global-search" type="search" x-model="q" @input="open = true; run()" @focus="open = true" autocomplete="off"
                   placeholder="Cari penduduk, dokumen, surat, pengaduan…" role="combobox" aria-controls="global-search-results"
                   :aria-expanded="(open && (loading || searched)).toString()"
                   class="w-full rounded-xl border border-slate-200 dark:border-white/10 bg-white/70 dark:bg-slate-900/40 dark:text-slate-100 pl-9 pr-3 py-2 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
        </div>
        <div id="global-search-results" x-show="open && (loading || searched)" x-cloak x-transition role="listbox"
             class="absolute left-0 right-0 mt-2 panel shadow-2xl max-h-96 overflow-y-auto z-50">
            <p x-show="loading" class="px-4 py-3 text-sm text-slate-500" role="status">Mencari…</p>
            <p x-show="!loading && error" class="px-4 py-3 text-sm text-red-600" role="alert">Pencarian gagal. Coba lagi.</p>
            <p x-show="!loading && !error && searched && groups.length === 0" class="px-4 py-6 text-sm text-center text-slate-500">
                Tidak ada hasil untuk “<span x-text="q"></span>”.
            </p>
            <template x-for="g in groups" :key="g.key">
                <div class="py-1">
                    <p class="px-4 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wide text-slate-400" x-text="g.label"></p>
                    <template x-for="item in g.items" :key="item.url">
                        <a :href="item.url" role="option" class="block px-4 py-2 hover:bg-slate-50 dark:hover:bg-white/5 focus-visible:bg-slate-50 outline-none">
                            <span class="block text-sm font-semibold truncate" x-text="item.title"></span>
                            <span class="block text-xs text-slate-500 truncate" x-text="item.subtitle"></span>
                        </a>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <div class="flex items-center gap-1.5 sm:gap-2">
        @if($u && $u->hasPermission('news.create'))
            <a href="{{ route('staff.berita.create') }}" class="btn-s btn-s-primary hidden md:inline-flex">
                <i data-lucide="plus" class="w-4 h-4"></i> Buat Berita
            </a>
        @endif

        <button @click="darkMode = !darkMode" class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-400 hover:text-sky-500 hover:bg-slate-100 dark:hover:bg-white/10 transition" aria-label="Ganti tema">
            <i x-show="!darkMode" data-lucide="moon" class="w-5 h-5"></i>
            <i x-show="darkMode" data-lucide="sun" x-cloak class="w-5 h-5 text-yellow-400"></i>
        </button>

        <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" class="relative w-10 h-10 rounded-xl flex items-center justify-center text-slate-400 hover:text-sky-500 hover:bg-slate-100 dark:hover:bg-white/10 transition" aria-label="Notifikasi">
                <i data-lucide="bell" class="w-5 h-5"></i>
                @if($bellCount)
                    <span class="absolute top-1.5 right-1.5 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">{{ $bellCount }}</span>
                @endif
            </button>
            <div x-show="open" @click.outside="open = false" x-transition x-cloak class="absolute right-0 mt-2 w-80 panel overflow-hidden shadow-2xl">
                <div class="px-4 py-3 border-b border-slate-100 dark:border-white/10 flex items-center justify-between">
                    <span class="font-display font-bold text-sm">Notifikasi</span>
                    <a href="{{ route('staff.notifikasi.index') }}" class="text-xs text-sky-600 hover:underline">Lihat semua</a>
                </div>
                <div class="max-h-80 overflow-y-auto divide-y divide-slate-50 dark:divide-white/5">
                    @foreach($dbNotifications as $n)
                        <form method="POST" action="{{ route('staff.notifikasi.read', $n->id) }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-3 hover:bg-slate-50 dark:hover:bg-white/5">
                                <p class="text-sm font-semibold">{{ $n->data['title'] ?? 'Notifikasi' }}</p>
                                <p class="text-xs text-slate-500 mt-0.5 line-clamp-2">{{ $n->data['message'] ?? '' }}</p>
                                <p class="text-[10px] text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }}</p>
                            </button>
                        </form>
                    @endforeach
                    @foreach($notifications ?? [] as $task)
                        <div class="px-4 py-3">
                            <p class="text-sm font-semibold">{{ $task->title }}</p>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $task->message }}</p>
                        </div>
                    @endforeach
                    @if($bellCount === 0)
                        <p class="px-4 py-8 text-sm text-slate-400 text-center">Tidak ada notifikasi baru.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="relative" x-data="{ open: false }">
            <button @click="open = !open" class="flex items-center gap-2 pl-1 pr-2 h-10 rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition" aria-label="Menu akun">
                @if($u && $u->photo_url)
                    <img src="{{ $u->photo_url }}" alt="{{ $u->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-xs" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                    <span class="w-8 h-8 rounded-full items-center justify-center text-white text-xs font-bold hidden" style="background: linear-gradient(135deg, #7c5cff, #22d3ee); display: none">{{ strtoupper(substr($u->name ?? 'AD', 0, 2)) }}</span>
                @else
                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold" style="background: linear-gradient(135deg, #7c5cff, #22d3ee)">{{ strtoupper(substr($u->name ?? 'AD', 0, 2)) }}</span>
                @endif
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 hidden sm:block"></i>
            </button>
            <div x-show="open" @click.outside="open = false" x-transition x-cloak class="absolute right-0 mt-2 w-56 panel overflow-hidden shadow-2xl">
                <div class="px-4 py-3 border-b border-slate-100 dark:border-white/10">
                    <p class="text-sm font-semibold truncate">{{ $u->name ?? '' }}</p>
                    <p class="text-xs text-slate-500 truncate">{{ $u->email ?? '' }}</p>
                </div>
                <a href="{{ route('staff.akun.profil') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-slate-50 dark:hover:bg-white/5 text-slate-700 dark:text-slate-200">
                    <i data-lucide="user-check" class="w-4 h-4 text-sky-500"></i> Edit Profil
                </a>
                <a href="{{ route('staff.akun.password') }}" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-slate-50 dark:hover:bg-white/5 text-slate-700 dark:text-slate-200">
                    <i data-lucide="key" class="w-4 h-4 text-amber-500"></i> Ubah Password/PIN
                </a>
                <a href="{{ route('public.profil.struktur') }}" target="_blank" rel="noopener" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-slate-50 dark:hover:bg-white/5 text-slate-700 dark:text-slate-200">
                    <i data-lucide="network" class="w-4 h-4 text-emerald-500"></i> Lihat Struktur Desa
                </a>
                <a href="{{ route('public.home') }}" target="_blank" rel="noopener" class="flex items-center gap-2 px-4 py-2.5 text-sm hover:bg-slate-50 dark:hover:bg-white/5 text-slate-700 dark:text-slate-200">
                    <i data-lucide="external-link" class="w-4 h-4 text-slate-400"></i> Buka Portal Warga
                </a>
                <form method="POST" action="{{ route('staff.logout') }}">@csrf<button class="w-full flex items-center gap-2 px-4 py-2.5 text-sm text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10"><i data-lucide="log-out" class="w-4 h-4"></i> Keluar</button></form>
            </div>
        </div>
    </div>
</header>
