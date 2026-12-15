{{--
    Header dua tingkat: (1) identitas + aksi cepat, (2) bilah navigasi dropdown
    dari config/portal_nav.php. Menggunakan state Alpine dari <body>:
    loginOpen, loginTab ('warga' | 'staff'), searchOpen, mobileOpen.
    Tombol akun: tamu = Daftar + Masuk (modal: tab Warga / Perangkat Desa);
    warga login = menu Akun Saya; staff/Kades login = tombol Dashboard.
--}}
@props(['nav' => null])
@php $nav = $nav ?? \App\Support\Nav::items(); @endphp

<header class="site-header sticky top-0 z-40 bg-white/95 backdrop-blur">
    <div class="header-top">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('public.home') }}" class="flex items-center gap-3 min-w-0" aria-label="Beranda {{ config('portal.name') }}">
                <span class="relative w-12 h-12 rounded-2xl flex-shrink-0 flex items-center justify-center text-white shadow-lg" style="background: linear-gradient(135deg, var(--secondary), var(--primary) 60%, var(--accent));">
                    <i data-lucide="landmark" class="w-6 h-6"></i>
                    <span class="absolute -right-1 -top-1 w-3 h-3 rounded-full bg-accent-500 pulse-dot text-accent-500"></span>
                </span>
                <span class="min-w-0">
                    <span class="block font-display font-extrabold tracking-wide text-gov-800 leading-tight text-[13px] sm:text-base">{{ config('portal.name') }}</span>
                    <span class="block text-[10px] sm:text-[11px] tracking-[0.16em] uppercase text-gov-600 truncate">Kec. Balongbendo · Kab. Sidoarjo · Jawa Timur</span>
                </span>
            </a>

            <div class="flex items-center gap-2">
                <button type="button" @click="searchOpen = true" class="w-11 h-11 rounded-full border border-gov-100 bg-white hover:border-gov-500 hover:text-gov-600 flex items-center justify-center transition" aria-label="Buka pencarian">
                    <i data-lucide="search" class="w-5 h-5"></i>
                </button>
                <a href="{{ route('public.layanan.ajukan') }}" class="btn btn-primary hidden md:inline-flex">
                    <i data-lucide="file-plus-2" class="w-4 h-4"></i> Ajukan Surat
                </a>
                @auth
                    @if(auth()->user()->isStaff())
                        <a href="{{ route(auth()->user()->isKades() ? 'kades.dashboard' : 'staff.dashboard') }}" class="btn btn-outline hidden sm:inline-flex">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Dashboard
                        </a>
                    @else
                        <div class="relative hidden sm:block" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="menu = false">
                            <button type="button" @click="menu = !menu" :aria-expanded="menu" class="btn btn-outline">
                                <i data-lucide="user-round" class="w-4 h-4"></i> {{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}
                            </button>
                            <div x-show="menu" x-cloak x-transition class="absolute right-0 mt-2 w-52 glass rounded-2xl shadow-2xl p-2 z-50 text-sm">
                                <a href="{{ route('warga.dashboard') }}" class="block rounded-xl px-3 py-2 hover:bg-gov-50 font-semibold text-gov-800">Akun Saya</a>
                                <a href="{{ route('warga.profil') }}" class="block rounded-xl px-3 py-2 hover:bg-gov-50 text-slate-700">Profil &amp; Email</a>
                                <form action="{{ route('warga.logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left rounded-xl px-3 py-2 hover:bg-rose-50 text-rose-600">Keluar</button>
                                </form>
                            </div>
                        </div>
                    @endif
                @else
                    <a href="{{ route('warga.register') }}" class="btn btn-outline hidden lg:inline-flex">
                        <i data-lucide="user-plus" class="w-4 h-4"></i> Daftar
                    </a>
                    <button type="button" @click="loginTab = 'warga'; loginOpen = true" class="btn btn-outline hidden sm:inline-flex">
                        <i data-lucide="log-in" class="w-4 h-4"></i> Masuk
                    </button>
                @endauth
                <button type="button" @click="mobileOpen = !mobileOpen" class="lg:hidden w-11 h-11 rounded-full bg-gov-800 text-white flex items-center justify-center" :aria-expanded="mobileOpen" aria-label="Buka menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Bilah navigasi desktop --}}
    <div class="nav-bar hidden lg:block">
        <nav aria-label="Navigasi utama" class="max-w-7xl mx-auto px-2 xl:px-4">
            <ul class="flex items-center justify-center flex-nowrap whitespace-nowrap gap-0 xl:gap-0.5">
                @foreach($nav as $index => $item)
                    @php
                        $active = \App\Support\Nav::isActive($item);
                        $children = $item['children'] ?? [];
                        $alignRight = $index >= count($nav) - 3;
                    @endphp
                    <li class="nav-item relative shrink-0 {{ $active ? 'is-active' : '' }}">
                        @if($children)
                            <button type="button" aria-haspopup="true" class="whitespace-nowrap">
                                {{ $item['label'] }} <i data-lucide="chevron-down" class="w-3 h-3 opacity-70 shrink-0"></i>
                            </button>
                            <div class="dropdown absolute top-full z-50 {{ $alignRight ? 'right-0' : 'left-0' }}">
                                <div class="dropdown-panel mt-1">
                                    @foreach($children as $child)
                                        @if(!empty($child['children']))
                                            <div class="mt-1.5 pt-2 border-t border-gov-100" x-data="{ open: true }">
                                                <button type="button"
                                                        @click="open = !open"
                                                        :aria-expanded="open"
                                                        class="w-full flex items-center justify-between px-3 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider transition {{ \App\Support\Nav::isActive($child) ? 'text-gov-700 bg-gov-50/80' : 'text-gov-600 hover:bg-gov-50' }}">
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <i data-lucide="bar-chart-3" class="w-3.5 h-3.5 text-gov-500"></i>
                                                        {{ $child['label'] }}
                                                    </span>
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-medium normal-case tracking-normal text-slate-400">
                                                        Tahun
                                                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-180' : ''"></i>
                                                    </span>
                                                </button>
                                                <div x-show="open" x-transition class="dropdown-year-grid grid {{ count($child['children']) <= 4 ? 'grid-cols-4' : 'grid-cols-3' }} gap-1.5 px-2 pt-2 pb-1">
                                                    @foreach($child['children'] as $sub)
                                                        <a href="{{ \App\Support\Nav::url($sub) }}"
                                                           class="{{ \App\Support\Nav::isActive($sub) ? 'is-active' : '' }}"
                                                           aria-label="{{ $child['label'] }} {{ $sub['label'] }}">
                                                            {{ $sub['label'] }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @else
                                            <a href="{{ \App\Support\Nav::url($child) }}" class="{{ \App\Support\Nav::isActive($child) ? 'is-active' : '' }}">
                                                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-gov-400 shrink-0"></i>{{ $child['label'] }}
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <a href="{{ \App\Support\Nav::url($item) }}" class="whitespace-nowrap" @if($active) aria-current="page" @endif>
                                @if(!empty($item['icon']))<i data-lucide="{{ $item['icon'] }}" class="w-3.5 h-3.5 shrink-0"></i>@endif{{ $item['label'] }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>

    {{-- Menu mobile (akordeon) --}}
    <div x-show="mobileOpen" x-cloak x-transition class="lg:hidden bg-gov-900 text-white max-h-[75vh] overflow-y-auto">
        <div class="px-4 py-3 space-y-1">
            @foreach($nav as $item)
                @php
                    $children = $item['children'] ?? [];
                    $itemActive = \App\Support\Nav::isActive($item);
                @endphp
                @if($children)
                    <div x-data="{ open: {{ $itemActive ? 'true' : 'false' }} }" class="rounded-xl">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-3 text-sm font-semibold tracking-wide {{ $itemActive ? 'text-accent-400' : '' }}" :aria-expanded="open">
                            {{ $item['label'] }}
                            <i data-lucide="chevron-down" class="w-4 h-4 transition-transform" :class="open ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="open" x-cloak class="pl-3 pb-2 border-l border-white/10 ml-3 space-y-0.5">
                            @foreach($children as $child)
                                @if(!empty($child['children']))
                                    @php $childActive = \App\Support\Nav::isActive($child); @endphp
                                    <div x-data="{ subOpen: {{ $childActive ? 'true' : 'false' }} }" class="pt-1">
                                        <button type="button" @click="subOpen = !subOpen" class="w-full flex items-center justify-between px-3 py-2 text-sm font-semibold {{ $childActive ? 'text-accent-400' : 'text-gov-100 hover:text-white' }}" :aria-expanded="subOpen">
                                            <span>{{ $child['label'] }}</span>
                                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform" :class="subOpen ? 'rotate-180' : ''"></i>
                                        </button>
                                        <div x-show="subOpen" x-cloak class="grid {{ count($child['children']) <= 4 ? 'grid-cols-4' : 'grid-cols-3' }} gap-1.5 px-3 py-2">
                                            @foreach($child['children'] as $sub)
                                                <a href="{{ \App\Support\Nav::url($sub) }}"
                                                   class="text-center rounded-lg px-2 py-1.5 text-xs font-semibold transition {{ \App\Support\Nav::isActive($sub) ? 'bg-accent-500 text-gov-900' : 'bg-white/10 text-gov-100 hover:bg-white/20 hover:text-white' }}"
                                                   aria-label="{{ $child['label'] }} {{ $sub['label'] }}">
                                                    {{ $sub['label'] }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ \App\Support\Nav::url($child) }}" class="block px-3 py-2 rounded-lg text-sm {{ \App\Support\Nav::isActive($child) ? 'bg-white/10 text-white font-semibold' : 'text-gov-200 hover:text-white' }}">{{ $child['label'] }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @else
                    <a href="{{ \App\Support\Nav::url($item) }}" class="block px-3 py-3 rounded-lg text-sm font-semibold tracking-wide {{ $itemActive ? 'text-accent-400' : '' }}" @if($itemActive) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endif
            @endforeach
            <div class="grid grid-cols-2 gap-2 pt-3">
                <a href="{{ route('public.layanan.ajukan') }}" class="btn btn-glow text-sm">Ajukan Surat</a>
                @auth
                    @if(auth()->user()->isStaff())
                        <a href="{{ route(auth()->user()->isKades() ? 'kades.dashboard' : 'staff.dashboard') }}" class="btn btn-ghost text-sm">Dashboard</a>
                    @else
                        <a href="{{ route('warga.dashboard') }}" class="btn btn-ghost text-sm">Akun Saya</a>
                        <form action="{{ route('warga.logout') }}" method="POST" class="col-span-2">@csrf
                            <button type="submit" class="btn btn-ghost text-sm w-full">Keluar</button>
                        </form>
                    @endif
                @else
                    <button type="button" @click="loginTab = 'warga'; loginOpen = true; mobileOpen = false" class="btn btn-ghost text-sm">Masuk</button>
                    <a href="{{ route('warga.register') }}" class="btn btn-ghost text-sm">Daftar</a>
                    <button type="button" @click="loginTab = 'staff'; loginOpen = true; mobileOpen = false" class="btn btn-ghost text-sm">Login Staff</button>
                @endauth
            </div>
        </div>
    </div>

    {{-- Overlay pencarian --}}
    <div x-show="searchOpen" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-start justify-center pt-24 px-4" role="dialog" aria-label="Pencarian">
        <div class="absolute inset-0 bg-gov-900/70 backdrop-blur-sm" @click="searchOpen = false"></div>
        <form action="{{ route('public.search') }}" method="GET" class="relative w-full max-w-2xl glass rounded-3xl p-5 shadow-2xl">
            <label for="q-global" class="kicker">Cari di portal desa</label>
            <div class="mt-2 flex items-center gap-3 rounded-2xl bg-white border border-gov-100 px-4 py-3 focus-within:border-gov-500">
                <i data-lucide="search" class="w-5 h-5 text-gov-500"></i>
                <input id="q-global" name="q" type="search" placeholder="Berita, dokumen, layanan, program…" class="w-full outline-none text-base bg-transparent" x-init="$watch('searchOpen', v => v && $nextTick(() => $el.focus()))" required minlength="2">
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-4 text-sm">
                    <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="keyword" checked> Kata kunci</label>
                    <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="ai"> <span class="inline-flex items-center gap-1"><i data-lucide="sparkles" class="w-3.5 h-3.5 text-gov-500"></i> Pencarian AI (semantik)</span></label>
                </div>
                <button type="submit" class="btn btn-primary">Cari</button>
            </div>
        </form>
    </div>
</header>
