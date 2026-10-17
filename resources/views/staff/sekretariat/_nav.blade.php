{{-- Subnavigasi Sekretariat (tab). Tab tampil sesuai izin. --}}
@php
    $u = auth()->user();
    $tabs = [
        ['Surat Masuk', 'staff.sekretariat.masuk.index', 'inbox', 'mail.view', request()->routeIs('staff.sekretariat.masuk.*')],
        ['Surat Keluar', 'staff.sekretariat.keluar.index', 'send', 'mail.view', request()->routeIs('staff.sekretariat.keluar.*')],
        ['Disposisi', 'staff.kantor.disposisi.index', 'git-fork', 'dashboard.view', false],
        ['Kalender Kegiatan', 'staff.kantor.kalender.index', 'calendar-days', 'dashboard.view', false],
    ];
@endphp
<nav aria-label="Navigasi Sekretariat" class="mb-6 -mx-1 overflow-x-auto">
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
