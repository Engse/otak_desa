{{--
    Layout PORTAL WARGA - "Aurora Glass": header dua tingkat, hero aurora,
    navigasi dropdown dari config/portal_nav.php, widget aksesibilitas, tombol
    AI Desa. Pemakaian:

        @extends('layouts.warga', ['title' => 'Judul', 'breadcrumbs' => [['Berita', route('public.berita.index')]], 'seo' => [...]])
        @section('content') ... @endsection

    Opsi: 'band' => false (tanpa pita judul, dipakai beranda).
--}}
@php
    $seo = $seo ?? [];
    $pageTitle = $seo['title'] ?? ($title ?? 'Portal Desa');
    $seoTitle = $pageTitle.' — '.config('portal.village');
    $seoDescription = $seo['description'] ?? 'Portal resmi informasi, layanan publik, dokumen, dan transparansi Pemerintah Desa Penambangan, Kecamatan Balongbendo, Kabupaten Sidoarjo, Jawa Timur.';
    $canonical = $seo['canonical'] ?? url()->current();
    $ogImage = $seo['image'] ?? null;
    $showBand = $band ?? true;
    $crumbs = $breadcrumbs ?? [];
    $nav = \App\Support\Nav::items();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="{{ $seo['robots'] ?? 'index,follow' }}">
    <link rel="canonical" href="{{ $canonical }}">

    <meta property="og:site_name" content="{{ config('portal.name') }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $canonical }}">
    @if($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    @if($ogImage)<meta name="twitter:image" content="{{ $ogImage }}">@endif
    @if(!empty($seo['jsonld']))
        <script type="application/ld+json">{!! json_encode($seo['jsonld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        display: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        body: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        gov: {
                            50: 'rgb(var(--c-gov-50) / <alpha-value>)', 100: 'rgb(var(--c-gov-100) / <alpha-value>)',
                            200: 'rgb(var(--c-gov-200) / <alpha-value>)', 300: 'rgb(var(--c-gov-300) / <alpha-value>)',
                            400: 'rgb(var(--c-gov-400) / <alpha-value>)', 500: 'rgb(var(--c-gov-500) / <alpha-value>)',
                            600: 'rgb(var(--c-gov-600) / <alpha-value>)', 700: 'rgb(var(--c-gov-700) / <alpha-value>)',
                            800: 'rgb(var(--c-gov-800) / <alpha-value>)', 900: 'rgb(var(--c-gov-900) / <alpha-value>)',
                        },
                        gold: { 400: '#f6c85f', 500: '#f0b429', 600: '#c98f0a' },
                        accent: { 400: '#38bdf8', 500: '#0284c7', 600: '#0369a1' },
                    },
                },
            },
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>[x-cloak]{display:none !important}</style>
    @stack('styles')
</head>
<body class="bg-white text-gov-900 font-body" x-data="{ loginOpen: false, loginTab: 'warga', searchOpen: false, mobileOpen: false }" @keydown.escape.window="searchOpen = false; loginOpen = false; mobileOpen = false">
    <a href="#konten" class="skip-link">Lewati ke konten utama</a>

    <x-warga.navbar :nav="$nav" />

    <main id="konten">
        @if($showBand)
            <x-warga.page-band :title="$title ?? ''" :crumbs="$crumbs" />
        @endif

        @if(session('success') || session('error') || session('info'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-6 space-y-3" role="status" aria-live="polite">
                @if(session('success'))<x-ui.alert type="success">{{ session('success') }}</x-ui.alert>@endif
                @if(session('error'))<x-ui.alert type="error">{{ session('error') }}</x-ui.alert>@endif
                @if(session('info'))<x-ui.alert type="info">{{ session('info') }}</x-ui.alert>@endif
            </div>
        @endif

        @yield('content')
    </main>

    <x-warga.footer />

    {{-- Widget aksesibilitas (kiri bawah) --}}
    <div class="a11y-fab" x-data="{ open: false }">
        <div x-show="open" x-cloak x-transition class="glass rounded-xl shadow-lg p-3 mb-3 w-56" role="dialog" aria-label="Pengaturan aksesibilitas">
            <p class="text-xs font-semibold text-gov-800 mb-2 px-1">Aksesibilitas</p>
            <div class="grid grid-cols-2 gap-2 text-xs font-medium">
                <button type="button" onclick="desaA11y('bigger')" class="btn-outline rounded-lg px-3 py-2 border border-gov-100 bg-white hover:border-gov-500">A+ Perbesar</button>
                <button type="button" onclick="desaA11y('smaller')" class="btn-outline rounded-lg px-3 py-2 border border-gov-100 bg-white hover:border-gov-500">A- Perkecil</button>
                <button type="button" onclick="desaA11y('contrast')" class="col-span-2 rounded-lg px-3 py-2 border border-gov-100 bg-white hover:border-gov-500">Kontras tinggi</button>
                <button type="button" onclick="desaA11y('reset')" class="col-span-2 rounded-lg px-3 py-2 text-gov-600 hover:bg-gov-50">Atur ulang</button>
            </div>
        </div>
        <button type="button" @click="open = !open" :aria-expanded="open" aria-label="Buka pengaturan aksesibilitas"
                class="w-11 h-11 rounded-full bg-gov-800 text-white shadow-md flex items-center justify-center hover:bg-gov-700 transition border border-white/20">
            <i data-lucide="accessibility" class="w-5 h-5"></i>
        </button>
    </div>

    {{-- Widget Pop-up Tanya AI Desa (kanan bawah) --}}
    @unless(request()->routeIs('public.ai-desa.*'))
        <x-warga.ai-popup />
    @endunless

    {{-- Modal masuk: tab "Warga" (akun warga) dan tab "Perangkat Desa" (staff/Kades, jalur terpisah) --}}
    <x-ui.modal show="loginOpen" title="Masuk" maxWidth="sm">
        <div class="grid grid-cols-2 gap-1 rounded-lg bg-gov-50 p-1 mb-5 text-sm font-semibold" role="tablist">
            <button type="button" role="tab" @click="loginTab = 'warga'" :aria-selected="loginTab === 'warga'"
                    :class="loginTab === 'warga' ? 'bg-white shadow-sm text-gov-800' : 'text-slate-500'" class="rounded-lg py-2 transition">Warga</button>
            <button type="button" role="tab" @click="loginTab = 'staff'" :aria-selected="loginTab === 'staff'"
                    :class="loginTab === 'staff' ? 'bg-white shadow-sm text-gov-800' : 'text-slate-500'" class="rounded-lg py-2 transition">Perangkat Desa</button>
        </div>

        {{-- Warga --}}
        <div x-show="loginTab === 'warga'">
            <form action="{{ route('warga.login.submit') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="m-warga-email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                    <input id="m-warga-email" name="email" type="email" required autocomplete="username" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
                </div>
                <div>
                    <label for="m-warga-password" class="block text-sm font-semibold text-slate-700 mb-1.5">Kata sandi</label>
                    <input id="m-warga-password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
                </div>
                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600"><input type="checkbox" name="remember" value="1" class="rounded"> Ingat saya</label>
                    <a href="{{ route('warga.password.request') }}" class="font-semibold text-gov-600 hover:underline">Lupa kata sandi?</a>
                </div>
                <button type="submit" class="btn btn-primary w-full"><i data-lucide="log-in" class="w-4 h-4"></i> Masuk sebagai Warga</button>
            </form>
            <p class="text-sm text-slate-500 text-center mt-5">Belum punya akun? <a href="{{ route('warga.register') }}" class="font-semibold text-gov-600 hover:underline">Daftar di sini</a></p>
        </div>

        {{-- Perangkat desa / Kades --}}
        <div x-show="loginTab === 'staff'" x-cloak>
            <form action="{{ route('staff.login') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="m-staff-email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                    <input id="m-staff-email" name="email" type="email" required autocomplete="username" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
                </div>
                <div>
                    <label for="m-staff-password" class="block text-sm font-semibold text-slate-700 mb-1.5">Kata sandi atau PIN</label>
                    <input id="m-staff-password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm focus:ring-4 focus:ring-sky-400/25 focus:border-sky-500 outline-none">
                    <p class="text-xs text-gray-400 mt-1">Akun demo: lihat README (khusus pengembangan).</p>
                </div>
                <button type="submit" class="btn btn-primary w-full"><i data-lucide="shield-check" class="w-4 h-4"></i> Masuk Perangkat Desa</button>
            </form>
            <p class="text-xs text-slate-400 text-center mt-4">Khusus perangkat desa &amp; Kepala Desa. Akun warga tidak dapat masuk ke area ini.</p>
        </div>
    </x-ui.modal>

    <script src="{{ asset('js/portal.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () { if (window.lucide) { lucide.createIcons(); } });
        document.addEventListener('alpine:initialized', function () {
            Alpine.effect(function () { setTimeout(function () { if (window.lucide) { lucide.createIcons(); } }, 60); });
        });
    </script>
    @stack('scripts')
</body>
</html>
