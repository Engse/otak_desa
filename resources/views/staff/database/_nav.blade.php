{{-- Subnavigasi modul Database Desa (tab). Tab tampil sesuai izin pengguna. --}}
@php
    $u = auth()->user();
    $tabs = [
        ['Ringkasan', 'staff.database.index', 'layout-dashboard', 'resident.view', request()->routeIs('staff.database.index')],
        ['Data Penduduk', 'staff.database.penduduk.index', 'users', 'resident.view', request()->routeIs('staff.database.penduduk.*')],
        ['Data Keluarga', 'staff.database.keluarga.index', 'home', 'resident.view', request()->routeIs('staff.database.keluarga.*')],
        ['Kualitas Data', 'staff.database.kualitas', 'clipboard-check', 'resident.view', request()->routeIs('staff.database.kualitas') && !request()->routeIs('staff.database.kualitas.export')],
        ['Klasifikasi Warga', 'staff.database.klasifikasi', 'bar-chart-3', 'resident.view', request()->routeIs('staff.database.klasifikasi')],
        ['Riwayat Perubahan', 'staff.database.riwayat', 'history', 'resident.view', request()->routeIs('staff.database.riwayat')],
        ['Import Data', 'staff.database.import.form', 'upload', 'resident.import', request()->routeIs('staff.database.import.*')],
    ];
@endphp
<nav aria-label="Navigasi Database Desa" class="mb-6 -mx-1 overflow-x-auto">
    <ul class="flex gap-1 px-1 min-w-max">
        @foreach($tabs as [$label, $routeName, $icon, $permission, $active])
            @if($u && $u->hasPermission($permission))
                <li>
                    <a href="{{ route($routeName) }}" @if($active) aria-current="page" @endif
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-sky-500
                              {{ $active ? 'bg-sky-600 text-white shadow' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-white/10' }}">
                        <i data-lucide="{{ $icon }}" class="w-4 h-4" aria-hidden="true"></i> {{ $label }}
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</nav>
