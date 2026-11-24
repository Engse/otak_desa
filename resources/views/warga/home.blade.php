@extends('layouts.warga', ['title' => 'Beranda', 'band' => false, 'seo' => [
    'title' => 'Portal Resmi Desa Penambangan',
    'description' => 'Portal informasi, layanan publik, dokumen, dan transparansi Pemerintah Desa Penambangan, Kecamatan Balongbendo, Kabupaten Sidoarjo. Ajukan surat, sampaikan pengaduan, dan tanya AI Desa.',
    'jsonld' => ['@context' => 'https://schema.org', '@type' => 'GovernmentOrganization', 'name' => config('portal.name'), 'url' => url('/'), 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Balongbendo', 'addressRegion' => 'Jawa Timur', 'addressCountry' => 'ID']],
]])

@php
    $money = function ($n) {
        return $n >= 1_000_000_000
            ? 'Rp '.rtrim(rtrim(number_format($n / 1_000_000_000, 2, ',', '.'), '0'), ',').' M'
            : 'Rp '.number_format($n / 1_000_000, 0, ',', '.').' jt';
    };
    $featured = $latestNews->first();
    $otherNews = $latestNews->slice(1);
    $ring = 2 * pi() * 52;
@endphp

@section('content')

{{-- ============ HERO ============ --}}
<section class="aurora -mt-px">
    <div class="blob w-[28rem] h-[28rem] -top-40 -left-24" style="background: rgba(34,211,238,.55)"></div>
    <div class="blob w-[26rem] h-[26rem] top-10 -right-24" style="background: rgba(124,92,255,.5); animation-delay: -5s"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-16 pb-28 lg:pt-24 lg:pb-36 grid lg:grid-cols-12 gap-12 items-center relative">
        <div class="lg:col-span-7">
            <span class="chip glass-dark text-accent-400 reveal"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Otak Digital Desa · Smart Village</span>
            <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-extrabold leading-[1.05] mt-6 reveal" data-delay="1">
                Selamat datang di <span class="gradient-text">Desa Penambangan</span>
            </h1>
            <p class="mt-6 text-lg text-gov-200 max-w-2xl leading-relaxed reveal" data-delay="2">
                Satu pintu untuk informasi desa, layanan surat online, pengaduan warga, dokumen publik, dan transparansi pembangunan — dibantu AI yang menjawab dengan sumber yang jelas.
            </p>
            <div class="flex flex-wrap gap-3 mt-8 reveal" data-delay="3">
                <a href="{{ route('public.layanan.ajukan') }}" class="btn btn-glow"><i data-lucide="file-plus-2" class="w-4 h-4"></i> Ajukan Surat</a>
                <a href="{{ route('public.pengaduan.create') }}" class="btn btn-ghost"><i data-lucide="megaphone" class="w-4 h-4"></i> Sampaikan Pengaduan</a>
                <a href="{{ route('public.ai-desa.chat') }}" @click.prevent="$dispatch('open-ai-popup')" class="btn btn-ghost"><i data-lucide="sparkles" class="w-4 h-4"></i> Tanya AI Desa</a>
            </div>
        </div>

        <div class="lg:col-span-5 reveal" data-delay="2">
            <div class="stat-glass p-6 sm:p-7">
                <p class="kicker">Denyut desa saat ini</p>
                <div class="grid grid-cols-2 gap-4 mt-5">
                    @foreach([
                        ['Penduduk', $overview['population'], 'users', ''],
                        ['Kepala Keluarga', $overview['families'], 'home', ''],
                        ['Layanan Selesai', $overview['letters_done'], 'badge-check', ''],
                        ['Pengaduan Tuntas', $overview['complaints_done'], 'message-circle-heart', ''],
                    ] as [$label, $value, $icon, $suffix])
                        <div class="rounded-2xl bg-white/5 border border-white/10 p-4">
                            <i data-lucide="{{ $icon }}" class="w-5 h-5 text-accent-400"></i>
                            <p class="font-display text-3xl font-extrabold mt-2 text-white"><span data-count="{{ $value }}">{{ number_format($value, 0, ',', '.') }}</span></p>
                            <p class="text-xs text-gov-200 mt-0.5">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-gov-300 mt-4">Data ringkas & agregat (demo). Tidak memuat data pribadi warga.</p>
            </div>
        </div>
    </div>
</section>

{{-- ============ QUICK ACTION (melayang di atas hero) ============ --}}
<section class="relative -mt-16 z-10" aria-label="Akses cepat">
    <div class="max-w-6xl mx-auto px-4 sm:px-6">
        <div class="glass rounded-3xl shadow-2xl p-3 sm:p-4 grid grid-cols-2 md:grid-cols-5 gap-2 sm:gap-3">
            @foreach([
                ['Ajukan Surat', 'file-plus-2', route('public.layanan.ajukan')],
                ['Pengaduan', 'megaphone', route('public.pengaduan.create')],
                ['Cek Status', 'search-check', route('public.layanan.status')],
                ['Dokumen Desa', 'folder-open', route('public.knowledge.index')],
                ['AI Desa', 'sparkles', route('public.ai-desa.chat')],
            ] as $i => [$label, $icon, $url])
                <a href="{{ $url }}" @if($label === 'AI Desa') @click.prevent="$dispatch('open-ai-popup')" @endif class="group rounded-2xl p-4 flex flex-col items-center text-center hover:bg-white transition card-lift {{ $i === 4 ? 'col-span-2 md:col-span-1' : '' }}">
                    <span class="icon-chip group-hover:scale-110 transition"><i data-lucide="{{ $icon }}" class="w-5 h-5"></i></span>
                    <span class="mt-3 text-sm font-semibold text-gov-800">{{ $label }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ PENGUMUMAN (ticker) ============ --}}
@if($announcements->isNotEmpty())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 mt-10" aria-label="Pengumuman">
        <div class="rounded-2xl border border-gov-100 bg-gov-50 flex items-center overflow-hidden">
            <span class="flex-shrink-0 px-4 py-3 bg-gov-800 text-white text-xs font-bold tracking-wider inline-flex items-center gap-2"><i data-lucide="megaphone" class="w-4 h-4"></i> PENGUMUMAN</span>
            <div class="overflow-hidden flex-1 py-3">
                <div class="ticker text-sm text-gov-800">
                    @for($loop_i = 0; $loop_i < 2; $loop_i++)
                        @foreach($announcements as $a)
                            <a href="{{ route('public.berita.show', $a->slug) }}" class="hover:text-gov-600 inline-flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-accent-500"></span>{{ $a->title }}</a>
                        @endforeach
                    @endfor
                </div>
            </div>
        </div>
    </section>
@endif

{{-- ============ SAMBUTAN & PROFIL ============ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-20 grid lg:grid-cols-12 gap-10 items-center">
    <div class="lg:col-span-5 reveal">
        <div class="relative">
            <div class="absolute -inset-3 rounded-[2rem] opacity-60 blur-xl" style="background: linear-gradient(135deg, var(--accent), var(--accent-2))"></div>
            <div class="relative aurora rounded-[1.75rem] overflow-hidden min-h-[22rem] flex flex-col justify-end">
                {{-- Foto Kepala Desa sebagai background --}}
                @php
                    $kadesPhoto = $kades->photo_url ?? null;
                @endphp
                @if($kadesPhoto)
                    <img src="{{ $kadesPhoto }}"
                         alt="{{ $kades->name ?? 'Kepala Desa' }}"
                         class="absolute inset-0 w-full h-full object-cover object-top"
                         onerror="this.style.display='none'">
                    {{-- Gradient overlay supaya teks tetap terbaca --}}
                    <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(10,15,40,0.92) 30%, rgba(10,15,40,0.3) 70%, transparent 100%)"></div>
                @else
                    {{-- Fallback: initials avatar --}}
                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="w-24 h-24 rounded-full bg-accent-500/20 border-2 border-accent-400/40 flex items-center justify-center">
                            <span class="text-3xl font-bold text-accent-300">
                                {{ strtoupper(substr($kades->name ?? 'K', 0, 1)) }}
                            </span>
                        </div>
                    </div>
                @endif
                {{-- Nama & jabatan di bawah --}}
                <div class="relative z-10 p-8">
                    <div class="flex items-center gap-2 mb-3">
                        <i data-lucide="quote" class="w-6 h-6 text-accent-400 opacity-80 flex-shrink-0"></i>
                    </div>
                    <p class="font-display text-xl font-bold leading-snug">{{ $kades->name ?? 'Kepala Desa Penambangan' }}</p>
                    <p class="text-sm text-gov-200 mt-1">{{ $kades->position ?? 'Kepala Desa' }}</p>
                </div>
            </div>
        </div>
    </div>
    <div class="lg:col-span-7 reveal" data-delay="1">
        <p class="kicker">Sambutan Kepala Desa</p>
        <h2 class="font-display text-3xl font-extrabold text-gov-800 mt-2">Desa yang terbuka, cepat melayani, dan dekat dengan warga.</h2>
        <span class="title-bar mt-4"></span>
        <p class="mt-5 text-slate-600 leading-relaxed">
            {{ $profile->welcome_message ?: 'Selamat datang di portal resmi Desa Penambangan. Melalui portal ini kami berupaya menghadirkan pelayanan yang mudah, informasi yang transparan, dan ruang bagi warga untuk menyampaikan aspirasi. Mari bersama membangun desa yang mandiri dan sejahtera.' }}
        </p>
        <div class="grid sm:grid-cols-3 gap-4 mt-8">
            <a href="{{ route('public.profil.visi-misi') }}" class="card card-lift p-5"><i data-lucide="target" class="w-5 h-5 text-gov-600"></i><p class="font-semibold text-gov-800 mt-2">Visi & Misi</p><p class="text-xs text-slate-500 mt-1">Arah pembangunan desa.</p></a>
            <a href="{{ route('public.profil.sejarah') }}" class="card card-lift p-5"><i data-lucide="landmark" class="w-5 h-5 text-gov-600"></i><p class="font-semibold text-gov-800 mt-2">Sejarah Desa</p><p class="text-xs text-slate-500 mt-1">Jejak perjalanan desa.</p></a>
            <a href="{{ route('public.profil.struktur') }}" class="card card-lift p-5"><i data-lucide="network" class="w-5 h-5 text-gov-600"></i><p class="font-semibold text-gov-800 mt-2">Struktur Pemerintahan</p><p class="text-xs text-slate-500 mt-1">Perangkat desa.</p></a>
        </div>
    </div>
</section>

{{-- ============ LAYANAN POPULER ============ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24">
    <x-warga.section-heading kicker="Layanan Populer" title="Urus surat tanpa antre panjang" subtitle="Pilih layanan, unggah persyaratan, dan pantau status dengan nomor permohonan.">
        <x-slot:action><a href="{{ route('public.layanan.index') }}" class="btn btn-outline">Semua layanan <i data-lucide="arrow-right" class="w-4 h-4"></i></a></x-slot:action>
    </x-warga.section-heading>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($letterTypes as $i => $type)
            <a href="{{ route('public.layanan.ajukan', ['jenis' => $type->code]) }}" class="card card-lift p-6 reveal group" data-delay="{{ ($i % 3) + 1 }}">
                <div class="flex items-start justify-between">
                    <span class="icon-chip"><i data-lucide="file-text" class="w-5 h-5"></i></span>
                    <span class="chip">{{ $type->processing_days }} hari kerja</span>
                </div>
                <h3 class="font-display font-bold text-gov-800 mt-4">{{ $type->name }}</h3>
                <p class="text-sm text-slate-500 mt-1 line-clamp-2">Syarat: {{ collect($type->requirements)->implode(', ') ?: '-' }}</p>
                <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-gov-600">Ajukan sekarang <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition"></i></span>
            </a>
        @endforeach
    </div>
</section>

{{-- ============ BERITA TERBARU ============ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24">
    <x-warga.section-heading kicker="Berita Terbaru" title="Kabar dari Desa Penambangan">
        <x-slot:action><a href="{{ route('public.berita.index') }}" class="btn btn-outline">Semua berita <i data-lucide="arrow-right" class="w-4 h-4"></i></a></x-slot:action>
    </x-warga.section-heading>
    @if($featured)
        <div class="reveal"><x-warga.news-card :news="$featured" :featured="true" /></div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-5">
            @foreach($otherNews as $i => $item)
                <div class="reveal" data-delay="{{ ($i % 4) + 1 }}"><x-warga.news-card :news="$item" /></div>
            @endforeach
        </div>
    @else
        <x-ui.empty-state title="Belum ada berita" description="Berita yang diterbitkan akan tampil di sini." />
    @endif
</section>

{{-- ============ AGENDA ============ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24 grid lg:grid-cols-2 gap-8">
    <div class="reveal">
        <x-warga.section-heading kicker="Agenda Kegiatan" title="Yang akan datang">
            <x-slot:action><a href="{{ route('public.agenda') }}" class="text-sm font-semibold text-gov-600 hover:underline">Kalender lengkap</a></x-slot:action>
        </x-warga.section-heading>
        <div class="space-y-3">
            @forelse($upcomingEvents as $event)
                <div class="card p-4 flex gap-4 items-center card-lift">
                    <div class="w-16 flex-shrink-0 text-center rounded-2xl text-white py-2" style="background: linear-gradient(160deg, var(--secondary), var(--primary))">
                        <p class="text-2xl font-display font-extrabold leading-none">{{ $event->start_at->format('d') }}</p>
                        <p class="text-[10px] tracking-widest uppercase mt-1">{{ $event->start_at->translatedFormat('M') }}</p>
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold text-gov-800 truncate">{{ $event->title }}</p>
                        <p class="text-xs text-slate-500 mt-0.5 flex items-center gap-3"><span class="inline-flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i>{{ $event->start_at->format('H:i') }} WIB</span><span class="inline-flex items-center gap-1 truncate"><i data-lucide="map-pin" class="w-3 h-3"></i>{{ $event->location }}</span></p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada agenda mendatang.</p>
            @endforelse
        </div>
    </div>

    <div class="reveal" data-delay="1">
        <x-warga.section-heading kicker="Transparansi APBDes" :title="'APBDes '.$budget['year']" />
        <div class="card p-6">
            <div class="flex items-center gap-6">
                <svg viewBox="0 0 120 120" class="w-32 h-32 flex-shrink-0 -rotate-90" role="img" aria-label="Realisasi belanja {{ $budget['percent'] }} persen">
                    <circle cx="60" cy="60" r="52" fill="none" stroke="#e6eef7" stroke-width="12"/>
                    <circle cx="60" cy="60" r="52" fill="none" stroke="url(#ringGrad)" stroke-width="12" stroke-linecap="round" stroke-dasharray="{{ $ring }}" stroke-dashoffset="{{ $ring * (1 - min(100, $budget['percent']) / 100) }}"/>
                    <defs><linearGradient id="ringGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1d6fd6"/><stop offset="1" stop-color="#22d3ee"/></linearGradient></defs>
                </svg>
                <div>
                    <p class="font-display text-4xl font-extrabold text-gov-800">{{ $budget['percent'] }}<span class="text-xl">%</span></p>
                    <p class="text-sm text-slate-500">realisasi belanja</p>
                </div>
            </div>
            <dl class="grid grid-cols-2 gap-3 mt-6 text-sm">
                <div class="rounded-xl bg-gov-50 p-3"><dt class="text-xs text-slate-500">Anggaran belanja</dt><dd class="font-bold text-gov-800">{{ $money($budget['planned']) }}</dd></div>
                <div class="rounded-xl bg-gov-50 p-3"><dt class="text-xs text-slate-500">Terealisasi</dt><dd class="font-bold text-gov-800">{{ $money($budget['realized']) }}</dd></div>
                <div class="rounded-xl bg-gov-50 p-3"><dt class="text-xs text-slate-500">Pendapatan</dt><dd class="font-bold text-gov-800">{{ $money($budget['income_budget']) }}</dd></div>
                <div class="rounded-xl bg-gov-50 p-3"><dt class="text-xs text-slate-500">Pembiayaan</dt><dd class="font-bold text-gov-800">{{ $money($budget['financing_budget']) }}</dd></div>
            </dl>
            <a href="{{ route('public.sakip', ['year' => $budget['year']]) }}" class="mt-5 inline-flex items-center gap-1 text-sm font-semibold text-gov-600">Rincian SAKIP {{ $budget['year'] }} <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
        </div>
    </div>
</section>

{{-- ============ PROGRAM PEMBANGUNAN ============ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24">
    <x-warga.section-heading kicker="Progress Pembangunan" title="Pantau pembangunan desa" subtitle="Progres fisik yang dilaporkan penanggung jawab program.">
        <x-slot:action><a href="{{ route('public.statistik', ['kind' => 'pembangunan']) }}" class="btn btn-outline">Statistik pembangunan <i data-lucide="arrow-right" class="w-4 h-4"></i></a></x-slot:action>
    </x-warga.section-heading>
    <div class="grid md:grid-cols-2 gap-5">
        @foreach($programs as $i => $program)
            @php $progress = (int) ($program->developmentProgresses->first()?->percentage ?? 0); @endphp
            <div class="card p-6 reveal" data-delay="{{ ($i % 2) + 1 }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-display font-bold text-gov-800">{{ $program->name }}</p>
                        <p class="text-xs text-slate-500 mt-1">{{ $money((float) $program->budget_planned) }} · {{ $program->funding_source ?: 'APBDes' }}</p>
                    </div>
                    <span class="chip {{ $program->status === 'delayed' ? '!bg-amber-100 !text-amber-700' : '' }}">{{ ['planned' => 'Rencana', 'ongoing' => 'Berjalan', 'completed' => 'Selesai', 'delayed' => 'Terhambat'][$program->status] ?? $program->status }}</span>
                </div>
                <div class="progress mt-5" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $progress }}%"></span></div>
                <p class="text-right text-xs font-semibold text-gov-700 mt-1.5">{{ $progress }}%</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ============ BANNER PENGADUAN ============ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24">
    <div class="aurora rounded-[2rem] p-8 sm:p-12 grid md:grid-cols-3 gap-8 items-center">
        <div class="md:col-span-2">
            <p class="kicker">Suara Warga</p>
            <h2 class="font-display text-3xl font-extrabold mt-2">Ada keluhan atau usulan? Sampaikan sekarang.</h2>
            <p class="mt-3 text-gov-200 max-w-xl">Setiap pengaduan mendapat nomor <strong>ADU-{{ now()->year }}-xxxx</strong> dan kode cek pribadi, bisa dikirim secara anonim, dan ditanggapi petugas.</p>
        </div>
        <div class="flex flex-col gap-3">
            <a href="{{ route('public.pengaduan.create') }}" class="btn btn-glow">Buat Pengaduan</a>
            <a href="{{ route('public.pengaduan.status') }}" class="btn btn-ghost">Cek Status Pengaduan</a>
        </div>
    </div>
</section>

{{-- ============ DOKUMEN TERBARU ============ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24">
    <x-warga.section-heading kicker="Dokumen Publik" title="Dokumen terbaru">
        <x-slot:action><a href="{{ route('public.knowledge.index') }}" class="btn btn-outline">Semua dokumen <i data-lucide="arrow-right" class="w-4 h-4"></i></a></x-slot:action>
    </x-warga.section-heading>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($latestDocuments as $document)
            <a href="{{ route('public.knowledge.show', $document->slug) }}" class="card card-lift p-5 flex gap-4 reveal">
                <span class="icon-chip flex-shrink-0"><i data-lucide="{{ $document->category->icon ?? 'file-text' }}" class="w-5 h-5"></i></span>
                <div class="min-w-0">
                    <span class="chip">{{ $document->category->name ?? 'Dokumen' }}</span>
                    <p class="font-semibold text-gov-800 mt-2 line-clamp-2">{{ $document->title }}</p>
                    <p class="text-xs text-slate-500 mt-1">{{ $document->period }}</p>
                </div>
            </a>
        @empty
            <p class="text-sm text-slate-500">Belum ada dokumen publik.</p>
        @endforelse
    </div>
</section>

{{-- ============ INOVASI ============ --}}
@if($innovations->isNotEmpty())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24">
        <x-warga.section-heading kicker="Inovasi Desa" title="Terobosan untuk pelayanan yang lebih baik">
            <x-slot:action><a href="{{ route('public.page.section', 'inovasi') }}" class="btn btn-outline">Daftar inovasi <i data-lucide="arrow-right" class="w-4 h-4"></i></a></x-slot:action>
        </x-warga.section-heading>
        <div class="grid md:grid-cols-3 gap-5">
            @foreach($innovations as $i => $innovation)
                <a href="{{ route('public.page', ['section' => 'inovasi', 'slug' => $innovation->slug]) }}" class="card card-lift p-6 reveal" data-delay="{{ $i + 1 }}">
                    <span class="icon-chip"><i data-lucide="lightbulb" class="w-5 h-5"></i></span>
                    <h3 class="font-display font-bold text-gov-800 mt-4">{{ $innovation->title }}</h3>
                    <p class="text-sm text-slate-500 mt-1 line-clamp-2">{{ $innovation->summary }}</p>
                </a>
            @endforeach
        </div>
    </section>
@endif

{{-- ============ GALERI ============ --}}
@if($gallery->isNotEmpty())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24">
        <x-warga.section-heading kicker="Galeri Kegiatan" title="Momen di desa kita">
            <x-slot:action><a href="{{ route('public.galeri') }}" class="btn btn-outline">Lihat galeri <i data-lucide="arrow-right" class="w-4 h-4"></i></a></x-slot:action>
        </x-warga.section-heading>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            @foreach($gallery as $i => $item)
                <a href="{{ route('public.galeri', ['kategori' => $item->category]) }}" class="group relative rounded-2xl overflow-hidden aspect-[4/3] reveal {{ $i === 0 ? 'col-span-2 row-span-2 aspect-auto md:aspect-[4/3]' : '' }}">
                    <img src="{{ $item->media->url }}" alt="{{ $item->media->alt_text ?: $item->title }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition duration-700">
                    <span class="absolute inset-x-0 bottom-0 p-3 text-xs font-semibold text-white bg-gradient-to-t from-black/70 to-transparent">{{ $item->title }}</span>
                </a>
            @endforeach
        </div>
    </section>
@endif

{{-- ============ VIDEO + PETA + KONTAK ============ --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-24 grid lg:grid-cols-2 gap-8">
    <div class="reveal">
        <x-warga.section-heading kicker="Video Desa" title="Mengenal Desa Penambangan" />
        <div class="card overflow-hidden aspect-video">
            @if(config('portal.video_embed_url'))
                <iframe src="{{ config('portal.video_embed_url') }}" title="Video profil Desa Penambangan" class="w-full h-full" loading="lazy" allowfullscreen></iframe>
            @else
                <div class="w-full h-full aurora flex flex-col items-center justify-center text-center p-8">
                    <span class="w-16 h-16 rounded-full glass-dark flex items-center justify-center"><i data-lucide="play" class="w-7 h-7"></i></span>
                    <p class="mt-4 font-display font-bold">Video profil desa segera hadir</p>
                    <p class="text-sm text-gov-200 mt-1">Set <code>PORTAL_VIDEO_EMBED_URL</code> di .env untuk menampilkan video.</p>
                </div>
            @endif
        </div>
    </div>
    <div class="reveal" data-delay="1">
        <x-warga.section-heading kicker="Lokasi & Kontak" title="Kunjungi kantor desa" />
        <div class="card overflow-hidden">
            <iframe class="map-frame w-full h-56" loading="lazy" title="Peta lokasi Desa Penambangan" referrerpolicy="no-referrer-when-downgrade"
                    src="https://maps.google.com/maps?q={{ urlencode(config('portal.map_query')) }}&output=embed"></iframe>
            <ul class="p-6 space-y-3 text-sm text-slate-600">
                <li class="flex gap-3"><i data-lucide="map-pin" class="w-4 h-4 mt-0.5 text-gov-600 flex-shrink-0"></i>{{ config('portal.address') }}</li>
                <li class="flex gap-3"><i data-lucide="phone" class="w-4 h-4 mt-0.5 text-gov-600 flex-shrink-0"></i>{{ config('portal.phone') }}</li>
                <li class="flex gap-3"><i data-lucide="mail" class="w-4 h-4 mt-0.5 text-gov-600 flex-shrink-0"></i>{{ config('portal.email') }}</li>
                <li class="flex gap-3"><i data-lucide="clock" class="w-4 h-4 mt-0.5 text-gov-600 flex-shrink-0"></i>{{ config('portal.service_hours') }}</li>
            </ul>
        </div>
    </div>
</section>

@endsection
