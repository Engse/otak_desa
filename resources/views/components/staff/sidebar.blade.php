{{--
    Sidebar staff/Kades. Menu yang tampil mengikuti IZIN (RBAC) user login:
    tidak punya izin => menunya tidak muncul (dan rutenya tetap dijaga middleware).
    Butuh $sidebarOpen dari x-data <body> (layouts/app.blade.php).
--}}
@php
    $u = auth()->user();
    $can = fn(string ...$permissions) => $u && $u->hasAnyPermission($permissions);
    $unread = $u ? $u->unreadNotifications()->count() : 0;
    $reviewCount = $can('news.publish', 'news.review') ? \App\Models\News::where('status', 'review')->count() : 0;
    $mailCount = $can('mail.view')
        ? \App\Models\IncomingLetter::whereIn('status', ['new', 'pending_disposition'])->count()
        : 0;
    $verifyCount = $can('resident.view')
        ? \App\Models\Resident::where('is_active', true)->where('data_status', 'needs_verification')->count()
        : 0;
@endphp

<aside :class="sidebarOpen ? 'w-72' : 'w-0 lg:w-[4.5rem] overflow-hidden'"
    class="sidebar-futur flex-shrink-0 transition-all duration-300 flex flex-col z-30 h-screen fixed inset-y-0 left-0 lg:sticky lg:top-0 shadow-2xl">

    <div class="sidebar-brand h-16 flex items-center gap-3 px-4 flex-shrink-0">
        <span class="w-10 h-10 rounded-xl flex items-center justify-center text-white flex-shrink-0 shadow-lg"
            style="background: linear-gradient(135deg, #1d6fd6, #22d3ee)">
            <i data-lucide="brain-circuit" class="w-5 h-5"></i>
        </span>
        <div x-show="sidebarOpen" x-cloak class="min-w-0">
            <p class="font-display font-extrabold text-white tracking-wide leading-tight">OTAK DESA</p>
            <p class="text-[10px] text-sky-200/80 -mt-0.5 truncate">Penambangan · Balongbendo · Sidoarjo</p>
        </div>
    </div>

    <div class="mx-3 mt-4 mb-2 p-3 rounded-2xl glass-dark flex items-center gap-3 flex-shrink-0"
        style="background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.1)">
        @if ($u && $u->photo_url)
            <img src="{{ $u->photo_url }}" alt="{{ $u->name }}"
                class="w-10 h-10 rounded-full object-cover flex-shrink-0 border border-white/20 shadow-md"
                onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
            <div class="w-10 h-10 rounded-full items-center justify-center text-white font-bold flex-shrink-0 hidden"
                style="background: linear-gradient(135deg, #7c5cff, #22d3ee); display: none">
                {{ strtoupper(substr($u->name ?? 'AD', 0, 2)) }}
            </div>
        @else
            <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold flex-shrink-0"
                style="background: linear-gradient(135deg, #7c5cff, #22d3ee)">
                {{ strtoupper(substr($u->name ?? 'AD', 0, 2)) }}
            </div>
        @endif
        <div class="text-white text-sm min-w-0" x-show="sidebarOpen" x-cloak>
            <p class="font-semibold truncate">{{ $u->name ?? 'Administrator' }}</p>
            <p class="text-xs text-emerald-300 flex items-center mt-0.5 truncate">
                <span class="w-2 h-2 rounded-full bg-emerald-400 mr-1.5 animate-pulse flex-shrink-0"></span>
                {{ $u?->staffRole?->name ?? ($u?->isKades() ? 'Kepala Desa' : 'Perangkat Desa') }}
            </p>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto scroll-thin py-2 text-sm font-medium" style="color: #b7cbe0"
        aria-label="Menu staff">
        @if ($u?->isKades())
            <p class="nav-caption px-4 pt-3 pb-1 uppercase font-bold" x-show="sidebarOpen" x-cloak>Kepala Desa</p>
            <x-staff.nav-link :href="route('kades.dashboard')" icon="gauge" :active="request()->routeIs('kades.*')">Ringkasan Eksekutif</x-staff.nav-link>
        @endif

        <p class="nav-caption px-4 pt-4 pb-1 uppercase font-bold" x-show="sidebarOpen" x-cloak>Menu Utama</p>

        @if ($can('dashboard.view'))
            <x-staff.nav-link :href="route('staff.dashboard')" icon="layout-dashboard" :active="request()->routeIs('staff.dashboard')">Dashboard</x-staff.nav-link>
        @endif

        @if ($can('resident.view'))
            <x-staff.nav-group icon="database" label="Database Desa" :active="request()->routeIs('staff.database.*')">
                <x-staff.nav-link :href="route('staff.database.index')" sub :active="request()->routeIs('staff.database.index')">Ringkasan Database</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.database.penduduk.index')" sub :active="request()->routeIs('staff.database.penduduk.*') &&
                    !request()->routeIs('staff.database.penduduk.create')" :badge="$verifyCount ?: null">Data
                    Penduduk</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.database.keluarga.index')" sub :active="request()->routeIs('staff.database.keluarga.*')">Data Keluarga</x-staff.nav-link>
                @if ($can('resident.create'))
                    <x-staff.nav-link :href="route('staff.database.penduduk.create')" sub :active="request()->routeIs('staff.database.penduduk.create')">+ Tambah Penduduk</x-staff.nav-link>
                @endif
                <x-staff.nav-link :href="route('staff.database.kualitas')" sub :active="request()->routeIs('staff.database.kualitas') &&
                    !request()->routeIs('staff.database.kualitas.export')">Kualitas Data</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.database.klasifikasi')" sub :active="request()->routeIs('staff.database.klasifikasi')">Klasifikasi Warga</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.database.riwayat')" sub :active="request()->routeIs('staff.database.riwayat')">Riwayat Perubahan</x-staff.nav-link>
                @if ($can('resident.import'))
                    <x-staff.nav-link :href="route('staff.database.import.form')" sub :active="request()->routeIs('staff.database.import.*')">Import Data</x-staff.nav-link>
                @endif
            </x-staff.nav-group>

            <x-staff.nav-group icon="heart-pulse" label="Kesehatan Desa" :active="request()->routeIs('staff.kesehatan.*')">
                <x-staff.nav-link :href="route('staff.kesehatan.posyandu.index')" sub :active="request()->routeIs('staff.kesehatan.posyandu.*')">Pelayanan Posyandu</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.kesehatan.tumbuh-kembang.index')" sub :active="request()->routeIs('staff.kesehatan.tumbuh-kembang.*')">Tumbuh Kembang Anak</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.kesehatan.lansia.index')" sub :active="request()->routeIs('staff.kesehatan.lansia.*')">Kesehatan Lansia</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.kesehatan.rekam-medis.index')" sub :active="request()->routeIs('staff.kesehatan.rekam-medis.*')">Rekam Medis Dasar</x-staff.nav-link>
            </x-staff.nav-group>
        @endif

        @if ($can('news.create', 'news.edit', 'news.publish', 'news.review'))
            <x-staff.nav-group icon="newspaper" label="Berita & Media" :active="request()->routeIs('staff.berita.*') || request()->routeIs('staff.media.*')">
                <x-staff.nav-link :href="route('staff.berita.index')" sub :active="request()->routeIs('staff.berita.index')" :badge="$reviewCount ?: null">Semua
                    Berita</x-staff.nav-link>
                @if ($can('news.create'))
                    <x-staff.nav-link :href="route('staff.berita.create')" sub :active="request()->routeIs('staff.berita.create')">+ Buat Berita</x-staff.nav-link>
                @endif
                <x-staff.nav-link :href="route('staff.media.index')" sub :active="request()->routeIs('staff.media.*')">Media Library</x-staff.nav-link>
            </x-staff.nav-group>
        @endif

        @if ($can('document.view'))
            <x-staff.nav-link :href="route('staff.knowledge.index')" icon="brain-circuit" :active="request()->routeIs('staff.knowledge.*')">Knowledge
                Desa</x-staff.nav-link>
        @endif

        @if ($can('ai.use'))
            <x-staff.nav-link :href="route('staff.ai-desa.index')" icon="sparkles" :active="request()->routeIs('staff.ai-desa.*')">AI Desa</x-staff.nav-link>
        @endif

        @if ($can('service.manage'))
            <x-staff.nav-link :href="route('staff.pelayanan.index')" icon="users" :active="request()->routeIs('staff.pelayanan.*')">Pelayanan
                Masyarakat</x-staff.nav-link>
        @endif

        @if ($can('resident.view'))
            <x-staff.nav-link :href="route('staff.arsip.index')" icon="folder-open" :active="request()->routeIs('staff.arsip.*')">Arsip
                Masyarakat</x-staff.nav-link>
        @endif

        @if ($can('mail.view'))
            <x-staff.nav-group icon="mails" label="Sekretariat" :active="request()->routeIs('staff.sekretariat.*')">
                <x-staff.nav-link :href="route('staff.sekretariat.masuk.index')" sub :active="request()->routeIs('staff.sekretariat.masuk.*') &&
                    !request()->routeIs('staff.sekretariat.masuk.create')" :badge="$mailCount ?: null">Surat
                    Masuk</x-staff.nav-link>
                @if ($can('mail.manage'))
                    <x-staff.nav-link :href="route('staff.sekretariat.masuk.create')" sub :active="request()->routeIs('staff.sekretariat.masuk.create')">+ Catat Surat Masuk</x-staff.nav-link>
                @endif
                <x-staff.nav-link :href="route('staff.sekretariat.keluar.index')" sub :active="request()->routeIs('staff.sekretariat.keluar.*')">Surat Keluar</x-staff.nav-link>
            </x-staff.nav-group>
        @endif
        @if ($can('dashboard.view'))
            <x-staff.nav-group icon="briefcase" label="Manajemen Kantor" :active="request()->routeIs('staff.kantor.*')">
                @if ($can('service.manage'))
                    <x-staff.nav-link :href="route('staff.kantor.antrean.index')" sub :active="request()->routeIs('staff.kantor.antrean.*')">Antrean</x-staff.nav-link>
                @endif
                @if ($can('complaint.manage'))
                    <x-staff.nav-link :href="route('staff.kantor.pengaduan.index')" sub :active="request()->routeIs('staff.kantor.pengaduan.*')">Pengaduan</x-staff.nav-link>
                @endif
                <x-staff.nav-link :href="route('staff.kantor.disposisi.index')" sub :active="request()->routeIs('staff.kantor.disposisi.*')">Disposisi Tugas</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.kantor.kalender.index')" sub :active="request()->routeIs('staff.kantor.kalender.*')">Kalender Kegiatan</x-staff.nav-link>
            </x-staff.nav-group>
        @endif

        @if ($can('monitoring.manage', 'reports.view'))
            <x-staff.nav-group icon="bar-chart-3" label="Monitoring" :active="request()->routeIs('staff.monitoring.*') || request()->routeIs('staff.data-science.*')">
                <x-staff.nav-link :href="route('staff.monitoring.index')" sub :active="request()->routeIs('staff.monitoring.index')">Ringkasan</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.monitoring.anggaran')" sub :active="request()->routeIs('staff.monitoring.anggaran')">Anggaran</x-staff.nav-link>
                <x-staff.nav-link :href="route('staff.monitoring.pembangunan')" sub :active="request()->routeIs('staff.monitoring.pembangunan')">Pembangunan</x-staff.nav-link>
                @if ($can('reports.view'))
                    <x-staff.nav-link :href="route('staff.data-science.index')" sub :active="request()->routeIs('staff.data-science.*')">Data Science</x-staff.nav-link>
                @endif
            </x-staff.nav-group>
        @endif

        {{-- Grup Menu: Smart Village --}}
        @if ($can('agriculture.view', 'commodity.manage', 'environment.view'))
            <p class="nav-caption px-4 pt-4 pb-1 uppercase font-bold" x-show="sidebarOpen" x-cloak>Smart Village</p>

            @if ($can('agriculture.view'))
                <x-staff.nav-group icon="sprout" label="Pertanian & Pangan" :active="request()->routeIs('staff.pertanian.*')">
                    <x-staff.nav-link :href="route('staff.pertanian.index')" sub :active="request()->routeIs('staff.pertanian.index', 'staff.pertanian.show')">Lahan & Poktan</x-staff.nav-link>
                    <x-staff.nav-link :href="route('staff.pertanian.prediksi')" sub :active="request()->routeIs('staff.pertanian.prediksi')">Prediksi Hasil Panen</x-staff.nav-link>
                </x-staff.nav-group>
            @endif

            @if ($can('commodity.manage'))
                <x-staff.nav-link :href="route('staff.komoditas.index')" icon="tag" :active="request()->routeIs('staff.komoditas.*')">Harga
                    Komoditas</x-staff.nav-link>
            @endif

            @if ($can('environment.view'))
                <x-staff.nav-link :href="route('staff.lingkungan.index')" icon="recycle" :active="request()->routeIs('staff.lingkungan.*')">Sampah &
                    Lingkungan</x-staff.nav-link>
            @endif
        @endif

        @if ($can('users.manage', 'roles.manage'))
            <x-staff.nav-group icon="user-cog" label="Pengguna & Akses" :active="request()->routeIs('staff.pengguna.*', 'staff.peran.*')">
                @if ($can('users.manage'))
                    <x-staff.nav-link :href="route('staff.pengguna.index')" sub :active="request()->routeIs('staff.pengguna.*')">Daftar Pengguna</x-staff.nav-link>
                @endif
                @if ($can('roles.manage'))
                    <x-staff.nav-link :href="route('staff.peran.index')" sub :active="request()->routeIs('staff.peran.*')">Peran & Izin</x-staff.nav-link>
                @endif
            </x-staff.nav-group>
        @endif
        @if ($can('audit.view'))
            <p class="nav-caption px-4 pt-4 pb-1 uppercase font-bold" x-show="sidebarOpen" x-cloak>Sistem</p>
            <x-staff.nav-link :href="route('staff.audit.index')" icon="shield-check" :active="request()->routeIs('staff.audit.*')">Audit Log</x-staff.nav-link>
        @endif

        <p class="nav-caption px-4 pt-4 pb-1 uppercase font-bold" x-show="sidebarOpen" x-cloak>Akun</p>
        <x-staff.nav-link :href="route('staff.akun.profil')" icon="user-cog" :active="request()->routeIs('staff.akun.profil*')">Profil Saya</x-staff.nav-link>
        <x-staff.nav-link :href="route('staff.notifikasi.index')" icon="bell" :active="request()->routeIs('staff.notifikasi.*')"
            :badge="$unread ?: null">Notifikasi</x-staff.nav-link>
        <x-staff.nav-link :href="route('staff.akun.password')" icon="key-round" :active="request()->routeIs('staff.akun.password') || request()->routeIs('staff.akun.update*')">Ubah Password/PIN</x-staff.nav-link>
        <a href="{{ route('public.home') }}" target="_blank" rel="noopener"
            class="flex items-center px-4 py-2.5 hover-desa-dark rounded-r-xl mr-2">
            <i data-lucide="external-link" class="w-[18px] h-[18px] mr-3 flex-shrink-0"></i>
            <span x-show="sidebarOpen" x-cloak>Buka Portal Warga</span>
        </a>
        <form method="POST" action="{{ route('staff.logout') }}" class="pb-6">
            @csrf
            <button type="submit"
                class="w-full flex items-center px-4 py-2.5 hover-desa-dark rounded-r-xl mr-2 text-left">
                <i data-lucide="log-out" class="w-[18px] h-[18px] mr-3 flex-shrink-0"></i>
                <span x-show="sidebarOpen" x-cloak>Keluar</span>
            </button>
        </form>
    </nav>
</aside>
<div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 bg-black/40 z-20 lg:hidden"></div>