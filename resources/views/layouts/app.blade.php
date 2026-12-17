{{--
    Layout utama area STAFF/KADES - "Command Center". Sidebar & topbar ada di
    components/staff/*. Setiap halaman staff:

        @extends('layouts.app', ['title' => 'Judul Halaman'])
        @section('content') ... @endsection

    Variabel opsional dari controller:
      $notifications - koleksi TaskNotification belum selesai (lonceng topbar).
    Stack: 'styles' (di <head>), 'scripts' (sebelum </body>).
--}}
<!DOCTYPE html>
<html lang="id" x-data="{ darkMode: localStorage.getItem('theme') === 'dark' }"
      x-init="$watch('darkMode', val => localStorage.setItem('theme', val ? 'dark' : 'light'))"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title ?? 'Dashboard' }} — Otak Desa Penambangan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { display: ['"Plus Jakarta Sans"', 'sans-serif'], sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                    colors: {
                        desa: { dark: '#0a2540', darker: '#061528', gray: '#9db6cf', blue: '#1d6fd6' },
                        accent: { 400: '#4be0f5', 500: '#22d3ee', 600: '#0fb4cf' },
                    },
                },
            },
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    <style>[x-cloak] { display: none !important; }</style>
    @stack('styles')
</head>
<body class="staff-body font-sans antialiased text-slate-800 dark:text-slate-100 transition-colors duration-200" x-data="{ sidebarOpen: window.innerWidth >= 1024 }">
    <div class="min-h-screen flex staff-shell">

        @if(auth()->check() && auth()->user()->isStaff())
            <x-staff.sidebar />
        @endif

        <div class="flex-1 flex flex-col min-w-0">
            @if(auth()->check() && auth()->user()->isStaff())
                <x-staff.topbar :title="$title ?? 'Dashboard'" :notifications="$notifications ?? null" />
            @endif

            <main class="staff-main flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
                <div class="space-y-4 mb-4 empty:hidden">
                    @if(session('success'))<x-ui.alert type="success">{{ session('success') }}</x-ui.alert>@endif
                    @if(session('error'))<x-ui.alert type="error">{{ session('error') }}</x-ui.alert>@endif
                    @if(session('info'))<x-ui.alert type="info">{{ session('info') }}</x-ui.alert>@endif
                    @if(isset($errors) && $errors->any() && ! isset($hideErrorSummary))
                        <x-ui.alert type="error">
                            <p class="font-semibold mb-1">Mohon periksa isian berikut:</p>
                            <ul class="list-disc pl-5 text-sm space-y-0.5">
                                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </x-ui.alert>
                    @endif
                </div>

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        lucide.createIcons();
        document.addEventListener('alpine:initialized', () => {
            Alpine.effect(() => { setTimeout(() => { lucide.createIcons(); }, 50); });
        });
    </script>
    @stack('scripts')
</body>
</html>
